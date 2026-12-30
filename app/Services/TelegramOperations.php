<?php

namespace App\Services;

use App\Models\TelegramOperationDraft;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TelegramOperations
{
    public function __construct(
        private TelegramBot $bot,
        private TelegramOperationDetails $details,
    ) {}

    public function message(array $message): void
    {
        $text = $message['text'] ?? '';
        if (! is_string($text) || ! preg_match('/^\/(pos|utang|bayarutang|produk|pelanggan)(?:@[a-z0-9_]+)?(?:\s+(.*))?$/Dis', trim($text), $parts)) {
            return;
        }

        $operation = strtolower($parts[1]);
        $destination = $this->destination($operation);
        if ($operation === 'pelanggan' && $this->matches($message, $this->destination('pos'))) {
            $destination = $this->destination('pos');
        }
        $telegramId = data_get($message, 'from.id');
        $actor = $this->bot->actor($telegramId);
        $messageId = $message['message_id'] ?? null;
        if (! $this->matches($message, $destination) || ! $actor || ! is_int($messageId)) {
            return;
        }
        if (! $this->authorized($actor, $operation)) {
            $this->bot->call('sendMessage', $destination + ['text' => 'Akun Warbun kamu tidak punya izin untuk transaksi ini.']);

            return;
        }

        $input = trim($parts[2] ?? '');
        if (in_array($operation, ['produk', 'pelanggan'], true)) {
            $this->bot->call('sendMessage', $destination + ['text' => $this->details->lookup($operation, $input)]);

            return;
        }

        $source = ['chat_id' => $destination['chat_id'], 'message_id' => $messageId];
        $draft = TelegramOperationDraft::where($source)->first();
        if (! $draft) {
            try {
                [$payload, $preview] = $this->details->prepare($operation, $input);
            } catch (ValidationException $error) {
                $this->bot->call('sendMessage', $destination + ['text' => $error->validator->errors()->first()]);

                return;
            }

            $draft = TelegramOperationDraft::firstOrCreate($source, [
                'thread_id' => $destination['message_thread_id'] ?? null,
                'telegram_user_id' => $telegramId, 'user_id' => $actor->id,
                'operation' => $operation, 'payload' => $payload, 'preview' => $preview,
                'status' => 'pending', 'expires_at' => now()->addMinutes(10),
            ]);
        }

        if ($draft->status !== 'pending' || $draft->expires_at->isPast()) {
            return;
        }
        $this->bot->call('sendMessage', $destination + [
            'text' => $draft->preview."\n\nPeriksa ringkasan. Draft berlaku 10 menit.",
            'reply_markup' => ['inline_keyboard' => [[
                ['text' => 'Simpan transaksi', 'callback_data' => "txn:{$draft->id}:save"],
                ['text' => 'Batal', 'callback_data' => "txn:{$draft->id}:cancel"],
            ]]],
        ]);
    }

    public function callback(array $callback): ?array
    {
        $callbackId = $callback['id'] ?? null;
        $data = $callback['data'] ?? null;
        if (! is_string($callbackId) || ! is_string($data) || ! preg_match('/^txn:([a-f0-9-]{36}):(save|cancel)$/D', $data, $parts)) {
            return null;
        }

        $message = $callback['message'] ?? [];
        $messageId = data_get($message, 'message_id');
        $draft = TelegramOperationDraft::find($parts[1]);
        $telegramId = data_get($callback, 'from.id');
        $actor = $this->bot->actor($telegramId);
        if (! $draft || ! $actor || $actor->id !== $draft->user_id || $telegramId !== $draft->telegram_user_id
            || ! is_array($message) || ! is_int($messageId) || ! $this->matches($message, $this->destination($draft->operation))
            || (string) data_get($message, 'chat.id') !== $draft->chat_id
            || ($message['message_thread_id'] ?? null) !== $draft->thread_id
            || ! $this->authorized($actor, $draft->operation)) {
            return ['callback_query_id' => $callbackId, 'text' => 'Tombol transaksi ini hanya bisa dipakai oleh staf yang menyiapkan draft.'];
        }

        try {
            $draft = $this->finish($draft, $actor, $parts[2] === 'cancel');
        } catch (ValidationException $error) {
            return ['callback_query_id' => $callbackId, 'text' => Str::limit($error->validator->errors()->first(), 190)];
        } catch (ModelNotFoundException) {
            return ['callback_query_id' => $callbackId, 'text' => 'Data berubah. Buat draft transaksi baru.'];
        }

        $feedback = match ($draft->status) {
            'saved' => "Tersimpan · Ref #{$draft->result_id}",
            'cancelled' => 'Draft dibatalkan.',
            default => 'Draft kedaluwarsa. Buat draft transaksi baru.',
        };
        $keyboard = [];
        if ($draft->operation === 'pos' && $draft->status === 'saved'
            && ($url = $this->bot->publicUrl('pos.receipt', ['sale' => $draft->result_id]))) {
            $keyboard[] = [['text' => 'Buka struk', 'url' => $url]];
        }
        try {
            $this->bot->call('editMessageText', [
                'chat_id' => $draft->chat_id, 'message_id' => $messageId,
                'text' => $draft->preview."\n\n".$feedback, 'reply_markup' => ['inline_keyboard' => $keyboard],
            ]);
        } catch (RuntimeException) {
            Log::warning('Unable to refresh Telegram transaction draft.', ['draft_id' => $draft->id]);
        }

        return ['callback_query_id' => $callbackId, 'text' => $feedback];
    }

    private function finish(TelegramOperationDraft $draft, User $actor, bool $cancel): TelegramOperationDraft
    {
        return DB::transaction(function () use ($draft, $actor, $cancel): TelegramOperationDraft {
            $draft = TelegramOperationDraft::lockForUpdate()->findOrFail($draft->id);
            if ($draft->status !== 'pending' || $draft->expires_at->isPast()) {
                return $draft;
            }
            if ($cancel) {
                $draft->update(['status' => 'cancelled']);

                return $draft;
            }

            $guard = Auth::guard('web');
            $prior = $guard->user();
            try {
                $guard->setUser($actor);
                $result = $this->details->save($draft);
                $draft->update(['status' => 'saved', 'result_id' => $result]);
            } finally {
                if ($prior) {
                    $guard->setUser($prior);
                } else {
                    $guard->forgetUser();
                }
            }

            return $draft;
        }, 3);
    }

    private function authorized(User $actor, string $operation): bool
    {
        return match ($operation) {
            'pos', 'produk' => $actor->can('pos.access') && $actor->can('sales.create'),
            'pelanggan' => $actor->can('customers.view'),
            'utang' => $actor->can('debt.create'),
            'bayarutang' => $actor->can('debt.pay'),
            default => false,
        };
    }

    private function destination(string $operation): ?array
    {
        return $this->bot->operationDestination(in_array($operation, ['pos', 'produk'], true) ? 'pos' : 'debt');
    }

    private function matches(array $message, ?array $destination): bool
    {
        return $destination && (string) data_get($message, 'chat.id') === $destination['chat_id']
            && ($message['message_thread_id'] ?? null) === ($destination['message_thread_id'] ?? null);
    }
}
