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
        $collect = $request->input('debt_form') === 'collect';
        $v = $request->validate([
            'request_key' => 'required|string|max:80', 'customer_id' => 'required|integer|exists:customers,id',
            'amount' => 'required|decimal:0,2|min:0.01|max:999999999999.99', 'payment_method' => 'required|in:cash,transfer,ewallet,qr,other',
            'notes' => 'nullable|string|max:2000', 'expected_outstanding' => $collect ? 'required|decimal:0,2|min:0|max:999999999999.99' : 'exclude',
        ], [], $collect ? ['amount' => __('Amount received'), 'payment_method' => __('Payment Method')] : []);
        $v['method'] = $v['payment_method'];
        $payment = app(PaymentService::class)->receive($v);

        if ($collect) {
            $entry = DebtTransaction::with('customer:id,name')->where('payment_id', $payment->id)
                ->where('customer_id', $v['customer_id'])->where('type', 'payment')->firstOrFail();

            return redirect()->route('debt.collect')->with('collected_debt', [
                'customer' => $entry->customer->name, 'amount' => $entry->credit_amount, 'remaining' => $entry->balance_after,
            ]);
        }

        return back()->with('success', __('Payment recorded successfully'));
    }

    public function collect(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100']);
        $search = trim($filters['q'] ?? '');
        $customers = Customer::select(['id', 'name', 'phone', 'outstanding_balance'])->where('outstanding_balance', '>', 0)
            ->withMin(['debtTransactions as first_due' => fn ($query) => $query->where('remaining_amount', '>', 0)], 'due_date');
        if ($search !== '') {
            $phone = preg_match('/^[0-9+().\s-]+$/D', $search) ? preg_replace('/\D/', '', $search) : '';
            $customers->where(function ($query) use ($search, $phone) {
                $query->where('name', 'like', '%'.$search.'%');
                if ($phone !== '') {
                    $query->orWhereRaw("replace(replace(replace(replace(replace(replace(phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '') like ?", ['%'.$phone.'%']);
                }
            });
        }

        return view('debt.collect', [
            'search' => $search,
            'customers' => $customers->orderBy('first_due')->orderBy('name')->orderBy('id')->simplePaginate(12)->withQueryString(),
        ]);
    }

    public function collectFrom(Customer $customer)
    {
        $balance = $customer->debtAccount()->value('outstanding_balance');
        if ($balance === null || Money::cents($balance) === 0) {
            return redirect()->route('debt.collect')->with('success', __(':customer has no outstanding debt.', ['customer' => $customer->name]));
        }

        return view('debt.collect-customer', [
            'customer' => $customer, 'balance' => $balance,
            'canTakeCash' => CashierShift::where('active_user_id', auth()->id())->exists(),
        ]);
    }

    public function dashboard()
    {
        return $this->index(request());
    }
}
