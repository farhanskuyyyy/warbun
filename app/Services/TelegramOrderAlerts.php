<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Money;

class TelegramOrderAlerts
{
    public function __construct(private TelegramBot $bot) {}

    public function configured(): bool
    {
        return $this->destination() !== null;
    }

    public function webhookConfigured(): bool
    {
        return config('telegram.callback_mode') === 'webhook' && $this->canHandleUpdates()
            && $this->bot->publicUrl('telegram.webhook') !== null
            && preg_match('/^[A-Za-z0-9_-]{32,256}$/D', (string) config('telegram.webhook_secret')) === 1;
    }

    public function pollingConfigured(): bool
    {
        return config('telegram.callback_mode') === 'poll' && $this->canHandleUpdates();
    }

    public function staffId(string $telegramId): ?int
    {
        return $this->bot->staffMap()[$telegramId] ?? null;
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
        $destination = $this->destination();
        if ($destination === null) {
            return;
        }
        $payload = $destination + $this->orderMessage($order);
        if ($payload['reply_markup']['inline_keyboard'] === []) {
            unset($payload['reply_markup']);
        }
        $this->bot->call('sendMessage', $payload);
    }

    public function updateOrder(Order $order, int $messageId): void
    {
        $this->bot->call('editMessageText', [
            'chat_id' => (string) config('telegram.chat_id'),
            'message_id' => $messageId,
        ] + $this->orderMessage($order));
    }

    public function registerWebhook(): void
    {
        $this->bot->call('setWebhook', [
            'url' => $this->bot->publicUrl('telegram.webhook'),
            'secret_token' => config('telegram.webhook_secret'),
            'allowed_updates' => ['message', 'callback_query'],
        ]);
    }

    public function nextUpdate(int $offset, int $seconds): ?array
    {
        $updates = $this->bot->call('getUpdates', [
            'offset' => $offset, 'limit' => 1, 'timeout' => $seconds, 'allowed_updates' => ['message', 'callback_query'],
        ], $seconds + 4);

        return $updates[0] ?? null;
    }

    public function answerCallback(array $answer): void
    {
        $this->bot->call('answerCallbackQuery', $answer);
    }

    private function canHandleUpdates(): bool
    {
        return $this->bot->staffMap() !== []
            && ($this->configured() || $this->bot->operationDestination('debt') || $this->bot->operationDestination('pos'));
    }

    private function destination(): ?array
    {
        return $this->bot->destination(config('telegram.chat_id'), config('telegram.thread_id'));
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
        if ($url = $this->bot->publicUrl('orders.show', ['order' => $order])) {
            $keyboard[] = [['text' => 'Buka pesanan', 'url' => $url]];
        }

        return [
            'text' => "Pesanan online #{$order->id}\n{$fulfillment} · {$total}\nStatus pesanan: {$status}\nPembayaran: {$payment}",
            'reply_markup' => ['inline_keyboard' => $keyboard],
        ];
    }
}
