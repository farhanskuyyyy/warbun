<?php

namespace App\Http\Controllers;

use App\Models\CashierShift;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Services\ReportingService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $weekStart = $today->copy()->subDays(6);
        $showTrend = auth()->user()->can('reports.sales');
        $salesByDate = app(ReportingService::class)->sales($showTrend ? $weekStart : $today, $today->copy()->endOfDay())['dailySales']->keyBy('date');
        $dailySales = collect($showTrend ? range(0, 6) : [])->map(function (int $offset) use ($weekStart, $salesByDate) {
            $date = $weekStart->copy()->addDays($offset);
            $total = $salesByDate->get($date->toDateString())->total ?? '0.00';
            $negative = str_starts_with($total, '-');
            $magnitude = Money::cents(ltrim($total, '-'));

            return ['date' => $date, 'total' => $total, 'magnitude' => $magnitude, 'negative' => $negative];
        });
        $chartScale = max(1, $dailySales->max('magnitude'));
        $chartHasNegativeDays = $dailySales->contains('negative', true);

        $stats = [
            'sales_today' => $salesByDate->get($today->toDateString())->total ?? '0.00',
            'transactions_today' => Sale::whereDate('created_at', $today)->whereIn('status', ['completed', 'refunded'])->count(),
            'orders_today' => Order::whereDate('created_at', $today)->count(),
            'outstanding_debt' => Customer::sum('outstanding_balance'),
            'overdue_debt' => DebtTransaction::where('due_date', '<', $today)->sum('remaining_amount'),
            'due_today' => DebtTransaction::whereDate('due_date', $today)->sum('remaining_amount'),
            'active_shifts' => CashierShift::whereNotNull('active_user_id')->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'failed_payments' => Payment::where('status', 'failed')->count(),
            'debt_created_today' => DebtTransaction::whereDate('created_at', $today)->where('type', 'new_debt')->sum('debit_amount'),
            'debt_collected_today' => DebtTransaction::whereDate('created_at', $today)->where('type', 'payment')->sum('credit_amount'),
        ];

        $inventory_alerts = [
            'low_stock' => Product::where('current_stock', '<=', DB::raw('minimum_stock'))->where('is_active', true)->count(),
            'out_of_stock' => Product::where('current_stock', '<=', 0)->where('is_active', true)->count(),
        ];

        $recent_sales = Sale::with('user')->latest()->take(5)->get();

        return view('dashboard', compact('today', 'weekStart', 'dailySales', 'chartScale', 'chartHasNegativeDays', 'stats', 'inventory_alerts', 'recent_sales'));
    }
}
