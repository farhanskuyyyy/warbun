<?php

namespace App\Http\Controllers;

use App\Models\CashierShift;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Services\DebtService;
use App\Services\PaymentService;
use App\Support\CmsTable;
use App\Support\Money;
use Illuminate\Http\Request;

class DebtController extends Controller
{
    public function index(Request $request)
    {
        $query = DebtTransaction::with('customer', 'user');

        if ($request->status === 'overdue') {
            $query->whereDate('due_date', '<', today())->where('remaining_amount', '>', 0);
        } elseif ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $transactions = CmsTable::paginate(
            $query->latest(),
            20,
            ['reference_number', 'customer.name', 'type', 'debit_amount', 'credit_amount', 'balance_after', 'due_date', 'status', 'created_at'],
            ['reference_number', 'customer.name', 'type', 'status'],
        );

        // Dashboard stats
        $totalOutstanding = Customer::sum('outstanding_balance');
        $totalOverdue = DebtTransaction::where('due_date', '<', today())->sum('remaining_amount');
        $customersWithDebt = Customer::where('outstanding_balance', '>', 0)->count();
        $payableCustomers = Customer::where('outstanding_balance', '>', 0)->orderBy('name')->get(['id', 'name', 'outstanding_balance']);
        $canTakeCash = auth()->user()->can('debt.pay') && CashierShift::where('active_user_id', auth()->id())->exists();

        return CmsTable::view('debt.index', compact('transactions', 'totalOutstanding', 'totalOverdue', 'customersWithDebt', 'payableCustomers', 'canTakeCash'));
    }

    public function create()
    {
        $customers = Customer::with('debtAccount')->where('is_active', true)->where('can_use_debt', true)->orderBy('name')->get();

        return view('debt.create', compact('customers'));
    }

    public function store(Request $request)
    {
        $v = $request->validate(['customer_id' => 'required|integer|exists:customers,id', 'amount' => 'required|decimal:0,2|min:0.01', 'due_date' => 'required|date|after_or_equal:today', 'description' => 'required|string|max:255', 'credit_override' => 'sometimes|boolean']);
        app(DebtService::class)->debit($v['customer_id'], Money::cents($v['amount']), $v['description'], null, $v['due_date'], (bool) ($v['credit_override'] ?? false));

        return redirect()->route('debt.index')->with('success', __('Debt transaction created'));
    }

    public function payment(Request $request)
    {
        $v = $request->validate(['request_key' => 'required|string|max:80', 'customer_id' => 'required|integer|exists:customers,id', 'amount' => 'required|decimal:0,2|min:0.01', 'payment_method' => 'required|in:cash,transfer,ewallet,qr,other', 'notes' => 'nullable|string|max:2000']);
        $v['method'] = $v['payment_method'];
        app(PaymentService::class)->receive($v);

        return back()->with('success', __('Payment recorded successfully'));
    }

    public function dashboard()
    {
        return $this->index(request());
    }
}
