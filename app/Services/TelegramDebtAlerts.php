<?php

namespace App\Services;

use App\Jobs\SendTelegramDebtAlert;
use App\Models\DebtTransaction;
use App\Support\Money;

class TelegramDebtAlerts
{
    public function __construct(private TelegramBot $bot) {}

    public function queue(DebtTransaction $entry): void
    {
        if ($this->bot->operationDestination('debt') !== null) {
            $this->bot->queueAlert(new SendTelegramDebtAlert($entry->id), 'debt', $entry->id);
        }
    }

    public function send(DebtTransaction $entry): void
    {
        $destination = $this->bot->operationDestination('debt');
        if ($destination === null) {
            return;
        }

        $newDebt = $entry->type === 'new_debt';
        $title = $newDebt ? 'Utang baru tercatat' : 'Pembayaran utang tercatat';
        $amount = Money::format($newDebt ? $entry->debit_amount : $entry->credit_amount);
        $payload = $destination + ['text' => "{$title}\nRef #{$entry->id} · {$amount}"];
        if ($newDebt && $entry->due_date) {
            $payload['text'] .= "\nJatuh tempo ".$entry->due_date->locale('id')->translatedFormat('d M Y');
        }
        if ($url = $this->bot->publicUrl('debt.index', ['table_search' => $entry->reference_number])) {
            $payload['reply_markup'] = ['inline_keyboard' => [[['text' => 'Buka pencatatan utang', 'url' => $url]]]];
        }

        $this->bot->call('sendMessage', $payload);
    }
}
