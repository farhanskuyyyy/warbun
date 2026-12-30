<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class TelegramBot
{
    public function operationDestination(string $topic): ?array
    {
        $chat = config("telegram.{$topic}_chat_id");
        $thread = config("telegram.{$topic}_thread_id");
        if (blank($chat) && blank($thread)) {
            return null;
        }

        $chat = filled($chat) ? $chat : config('telegram.chat_id');
        if ((string) $chat === (string) config('telegram.chat_id')
            && (int) $thread === (int) config('telegram.thread_id')) {
            return null;
        }

        return $this->destination($chat, $thread);
    }

    public function staffMap(): array
    {
        $staff = [];
        foreach (explode(',', (string) config('telegram.staff')) as $mapping) {
            if (preg_match('/^([1-9][0-9]*):([1-9][0-9]*)$/D', trim($mapping), $ids)) {
                $staff[$ids[1]] = (int) $ids[2];
            }
        }

        return $staff;
    }

    public function actor(mixed $telegramId): ?User
    {
        $id = is_int($telegramId) ? ($this->staffMap()[$telegramId] ?? null) : null;

        return $id ? User::where('is_active', true)->find($id) : null;
    }

    public function destination(mixed $chat, mixed $thread): ?array
    {
        if (! preg_match('/^[0-9]+:[A-Za-z0-9_-]+$/D', (string) config('telegram.bot_token'))
            || ! preg_match('/^-?[1-9][0-9]*$/D', (string) $chat)
            || (filled($thread) && ! preg_match('/^[1-9][0-9]*$/D', (string) $thread))) {
            return null;
        }

        $destination = ['chat_id' => (string) $chat];
        if (filled($thread)) {
            $destination['message_thread_id'] = (int) $thread;
        }

        return $destination;
    }

    public function publicUrl(string $route, array $parameters = []): ?string
    {
        $base = rtrim((string) config('app.url'), '/');
        if (parse_url($base, PHP_URL_SCHEME) !== 'https' || ! parse_url($base, PHP_URL_HOST)) {
            return null;
        }

        return $base.route($route, $parameters, absolute: false);
    }

    public function queueAlert(ShouldQueue $job, string $type, int $recordId): void
    {
        DB::afterCommit(function () use ($job, $type, $recordId): void {
            try {
                Bus::dispatch($job);
            } catch (Throwable) {
                Log::warning('Unable to dispatch Telegram alert.', ['type' => $type, 'record_id' => $recordId]);
            }
        });
    }

    public function call(string $method, array $payload, int $timeout = 4): mixed
    {
        $token = config('telegram.bot_token');
        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout($timeout)->withoutRedirecting()
                ->post("https://api.telegram.org/bot{$token}/{$method}", $payload);
        } catch (ConnectionException) {
            throw new TelegramTemporaryFailure("Telegram {$method} connection failed.");
        }
        if ($method === 'editMessageText' && $response->status() === 400
            && str_contains((string) $response->json('description'), 'message is not modified')) {
            return null;
        }
        if (! $response->successful() || $response->json('ok') !== true) {
            $status = $response->status();
            $message = "Telegram {$method} failed (HTTP {$status}).";
            if ($status === 429 || $status >= 500) {
                throw new TelegramTemporaryFailure($message, max(1, (int) $response->json('parameters.retry_after', 3)));
            }
            throw new RuntimeException($message);
        }

        return $response->json('result');
    }
}
