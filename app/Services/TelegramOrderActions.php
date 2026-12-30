<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TelegramOrderActions
{
    public function __construct(
        private TelegramOrderAlerts $telegram,
        private OrderService $orders,
    ) {}

    public function handle(array $callback): ?array
    {
        $callbackId = $callback['id'] ?? null;
        if (! is_string($callbackId) || $callbackId === '') {
            return null;
        }

        $telegramId = data_get($callback, 'from.id');
        $message = $callback['message'] ?? null;
        $messageId = data_get($message, 'message_id');
        if (! is_int($telegramId) || ! is_array($message) || ! is_int($messageId) || ! $this->telegram->isDestination($message)) {
            return $this->answer($callbackId, 'Tombol ini hanya berlaku di topik pesanan Warbun.');
        }

        $actorId = $this->telegram->staffId((string) $telegramId);
        $actor = $actorId ? User::find($actorId) : null;
        if (! $actor?->is_active || ! $actor->can('orders.view') || ! $actor->can('orders.update')) {
            return $this->answer($callbackId, 'Akun Telegram ini belum punya akses untuk mengubah pesanan.');
        }

        $data = $callback['data'] ?? null;
        if (! is_string($data) || ! preg_match('/^order:([1-9][0-9]{0,17}):(confirmed|preparing|ready)$/D', $data, $action)) {
            return $this->answer($callbackId, 'Aksi pesanan tidak tersedia.');
        }

        $order = Order::find((int) $action[1]);
        if (! $order) {
            return $this->answer($callbackId, 'Pesanan sudah tidak tersedia.');
        }

        try {
            $order = $this->orders->transition($order, $action[2], $actor);
            $feedback = 'Status pesanan diperbarui.';
        } catch (HttpExceptionInterface $error) {
            if ($error->getStatusCode() !== 403) {
                throw $error;
            }

            return $this->answer($callbackId, 'Akun Warbun kamu tidak punya izin untuk aksi ini.');
        } catch (ValidationException) {
            $order->refresh();
            $feedback = 'Status sudah berubah. Gunakan tombol yang terbaru.';
        }

        try {
            $this->telegram->updateOrder($order, $messageId);
        } catch (RuntimeException) {
            Log::warning('Unable to refresh Telegram order message.', ['order_id' => $order->id]);
            $feedback .= ' Buka pesanan di Warbun untuk melihat statusnya.';
        }

        return $this->answer($callbackId, $feedback);
    }

    private function answer(string $callbackId, string $text): array
    {
        return ['callback_query_id' => $callbackId, 'text' => $text];
    }
}
