<?php

namespace App\Services;

class TelegramUpdates
{
    public function __construct(
        private TelegramOrderActions $orders,
        private TelegramOperations $operations,
    ) {}

    public function handle(array $update): ?array
    {
        $callback = $update['callback_query'] ?? null;
        if (is_array($callback)) {
            $data = $callback['data'] ?? null;

            return is_string($data) && str_starts_with($data, 'txn:')
                ? $this->operations->callback($callback) : $this->orders->handle($callback);
        }

        if (is_array($update['message'] ?? null)) {
            $this->operations->message($update['message']);
        }

        return null;
    }
}
