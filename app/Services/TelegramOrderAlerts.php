<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramOrderAlerts
{
    public function configured(): bool
    {
        $thread = config('telegram.thread_id');

        return preg_match('/^[0-9]+:[A-Za-z0-9_-]+$/D', (string) config('telegram.bot_token')) === 1
            && preg_match('/^-?[1-9][0-9]*$/D', (string) config('telegram.chat_id')) === 1
            && (blank($thread) || preg_match('/^[1-9][0-9]*$/D', (string) $thread) === 1);
    }

    public function webhookConfigured(): bool
    {
        return config('telegram.callback_mode') === 'webhook' && $this->configured() && $this->staffMap() !== []
            && $this->publicUrl('telegram.webhook') !== null
            && preg_match('/^[A-Za-z0-9_-]{32,256}$/D', (string) config('telegram.webhook_secret')) === 1;
    }

    public function pollingConfigured(): bool
    {
        return config('telegram.callback_mode') === 'poll' && $this->configured() && $this->staffMap() !== [];
    }

    public function staffId(string $telegramId): ?int
    {
        return $this->staffMap()[$telegramId] ?? null;
    }

    public function isDestination(array $message): bool
    {
        $chat = data_get($message, 'chat.id');
        $thread = $message['message_thread_id'] ?? 0;

        return is_int($chat) && (string) $chat === (string) config('telegram.chat_id')
            && $thread === (int) config('telegram.thread_id');
    }

    public function sendOrder(Order $order): void
    {
        $payload = ['chat_id' => (string) config('telegram.chat_id')] + $this->orderMessage($order);
        if (filled(config('telegram.thread_id'))) {
            $payload['message_thread_id'] = (int) config('telegram.thread_id');
        }
        if ($payload['reply_markup']['inline_keyboard'] === []) {
            unset($payload['reply_markup']);
        }
        $this->call('sendMessage', $payload);
    }

    public function updateOrder(Order $order, int $messageId): void
    {
        $this->call('editMessageText', [
            'chat_id' => (string) config('telegram.chat_id'),
            'message_id' => $messageId,
        ] + $this->orderMessage($order));
    }

    public function registerWebhook(): void
    {
        $this->call('setWebhook', [
            'url' => $this->publicUrl('telegram.webhook'),
            'secret_token' => config('telegram.webhook_secret'),
            'allowed_updates' => ['callback_query'],
        ]);
    }

    public function nextUpdate(int $offset, int $seconds): ?array
    {
        $updates = $this->call('getUpdates', [
            'offset' => $offset, 'limit' => 1, 'timeout' => $seconds, 'allowed_updates' => ['callback_query'],
        ], $seconds + 4);

        return $updates[0] ?? null;
    }

    public function answerCallback(array $answer): void
    {
        $this->call('answerCallbackQuery', $answer);
    }

    private function staffMap(): array
    {
        $staff = [];
        foreach (explode(',', (string) config('telegram.staff')) as $mapping) {
            if (preg_match('/^([1-9][0-9]*):([1-9][0-9]*)$/D', trim($mapping), $ids)) {
                $staff[$ids[1]] = (int) $ids[2];
            }
        }

        return $staff;
    }

    private function publicUrl(string $route, array $parameters = []): ?string
    {
        $base = rtrim((string) config('app.url'), '/');
        if (parse_url($base, PHP_URL_SCHEME) !== 'https' || ! parse_url($base, PHP_URL_HOST)) {
            return null;
        }

        return $base.route($route, $parameters, absolute: false);
    }

    private function orderMessage(Order $order): array
    {
        $status = trans('status.'.$order->status, locale: 'id');
        $payment = trans('status.'.$order->payment_status, locale: 'id');
        $fulfillment = $order->fulfillment_type === 'delivery' ? 'Diantar' : 'Ambil di toko';
        $total = Money::format($order->total);
        $keyboard = [];
        $next = match ($order->status) {
            'pending' => ['Konfirmasi', 'confirmed'],
            'confirmed' => ['Mulai siapkan', 'preparing'],
            'preparing' => ['Tandai siap', 'ready'],
            default => null,
        };
        if ($next && ($this->pollingConfigured() || $this->webhookConfigured())) {
            $keyboard[] = [['text' => $next[0], 'callback_data' => "order:{$order->id}:{$next[1]}"]];
        }
        if ($url = $this->publicUrl('orders.show', ['order' => $order])) {
            $keyboard[] = [['text' => 'Buka pesanan', 'url' => $url]];
        }

        return [
            'text' => "Pesanan online #{$order->id}\n{$fulfillment} · {$total}\nStatus pesanan: {$status}\nPembayaran: {$payment}",
            'reply_markup' => ['inline_keyboard' => $keyboard],
        ];
    }

    private function call(string $method, array $payload, int $timeout = 4): mixed
    {
        $token = config('telegram.bot_token');
        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout($timeout)->withoutRedirecting()
                ->post("https://api.telegram.org/bot{$token}/{$method}", $payload);
        } catch (ConnectionException) {
            throw new RuntimeException("Telegram {$method} connection failed.");
        }
        if ($method === 'editMessageText' && $response->status() === 400
            && str_contains((string) $response->json('description'), 'message is not modified')) {
            return null;
        }
        if (! $response->successful() || $response->json('ok') !== true) {
            throw new RuntimeException("Telegram {$method} failed (HTTP {$response->status()}).");
        }

        return $response->json('result');
    }
}
