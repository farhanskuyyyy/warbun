<?php

namespace App\Jobs;

use App\Models\DebtTransaction;
use App\Services\TelegramDebtAlerts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTelegramDebtAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $entryId) {}

    public function handle(TelegramDebtAlerts $alerts): void
    {
        $entry = DebtTransaction::whereIn('type', ['new_debt', 'payment'])->find($this->entryId);
        if ($entry) {
            $alerts->send($entry);
        }
    }
}
