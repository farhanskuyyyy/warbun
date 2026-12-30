<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CashierShift;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftService
{
    public function open(string $amount): CashierShift
    {
        return DB::transaction(function () use ($amount) {
            User::lockForUpdate()->findOrFail(auth()->id());
            if (CashierShift::where('active_user_id', auth()->id())->exists()) {
                throw ValidationException::withMessages(['opening_cash' => __('Shift already active.')]);
            }
            $shift = CashierShift::create(['user_id' => auth()->id(), 'active_user_id' => auth()->id(), 'opened_at' => now(), 'opening_cash' => Money::decimal(Money::cents($amount)), 'status' => 'active']);
            AuditLog::log('shift.opened', $shift, null, $shift->toArray());

            return $shift;
        }, 3);
    }

    public function previewClose(int $shiftId, string $amount): array
    {
        return DB::transaction(function () use ($shiftId, $amount) {
            User::lockForUpdate()->findOrFail(auth()->id());

            return $this->cashSummary($this->lockActiveShift($shiftId), $amount);
        }, 3);
    }

    public function close(string $amount, ?string $notes = null, ?array $review = null): CashierShift
    {
        return DB::transaction(function () use ($amount, $notes, $review) {
            User::lockForUpdate()->findOrFail(auth()->id());
            $shift = $this->lockActiveShift($review['shift_id'] ?? null);
            $summary = $this->cashSummary($shift, $amount);
            if ($review !== null && $review !== $summary) {
                throw ValidationException::withMessages(['shift_review' => __('The cash count or shift totals changed. Review the cash summary again.')]);
            }
            $shift->update([
                'active_user_id' => null,
                'closed_at' => now(),
                'closing_cash' => Money::decimal($summary['actual']),
                'expected_cash' => Money::decimal($summary['expected']),
                'cash_variance' => Money::decimal($summary['variance']),
                'status' => 'closed',
                'notes' => $notes ?? $shift->notes,
            ]);
            AuditLog::log('shift.closed', $shift, null, $shift->toArray());

            return $shift;
        }, 3);
    }

    private function lockActiveShift(?int $shiftId): CashierShift
    {
        $shift = CashierShift::where('user_id', auth()->id())->where('status', 'active')
            ->when($shiftId !== null, fn ($query) => $query->whereKey($shiftId))->lockForUpdate()->first();

        return $shift ?? throw ValidationException::withMessages(['shift_review' => __('This shift is no longer available to close. Reload POS to check the active shift.')]);
    }

    private function cashSummary(CashierShift $shift, string $amount): array
    {
        $opening = Money::cents($shift->opening_cash);
        $cash = Payment::where('cashier_shift_id', $shift->id)->where('method', 'cash')->whereIn('status', ['paid', 'refunded'])
            ->pluck('amount')->sum(fn ($value) => Money::cents($value));
        $refund = DB::table('refunds')->where('cashier_shift_id', $shift->id)->pluck('cash_amount')->sum(fn ($value) => Money::cents($value));
        $expected = $opening + $cash - $refund;
        $actual = Money::cents($amount);

        return ['shift_id' => $shift->id, 'opening' => $opening, 'cash' => $cash, 'refund' => $refund, 'expected' => $expected,
            'actual' => $actual, 'variance' => $actual - $expected];
    }
}
