<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\TelegramOrderAlerts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTelegramOrderAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $orderId) {}

    public function handle(TelegramOrderAlerts $telegram): void
    {
        if ($telegram->configured() && ($order = Order::find($this->orderId))) {
            $telegram->sendOrder($order);
        }
    }
}
