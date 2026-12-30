<?php

namespace App\Support;

use App\Models\User;

final class WorkspaceTasks
{
    public static function for(User $user): array
    {
        $tasks = [
            ['pos.index', 'Sell items', 'Search or scan items and take payment.', 'cash-register', 'pos.access', []],
            ['debt.collect', 'Record a debt payment', 'Find a customer and record an instalment or full payment.', 'file-invoice-dollar', 'debt.pay', []],
            ['orders.monitor', 'Check orders', 'See which orders need to be prepared or handed over.', 'clipboard-list', 'orders.view', []],
            ['inventory.index', 'Check low stock', 'See which items need to be restocked.', 'boxes-stacked', 'inventory.view', ['stock_status' => 'restock']],
        ];

        return array_filter($tasks, fn (array $task) => $user->can($task[4]));
    }
}
