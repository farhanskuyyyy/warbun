<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shelf;
use App\Models\User;
use App\Services\AddressBookService;
use App\Services\CheckoutPolicy;
use App\Services\SaleService;
use App\Services\ShiftService;
use App\Support\CmsTable;
use App\Support\DeliveryPoint;
use App\Support\Money;
use App\Support\PopularProducts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function deliveryQuote(Request $request)
    {
        $data = $request->validate(['customer_id' => 'required|integer|exists:customers,id', 'address_id' => 'required|integer|min:1']);
        $customer = Customer::findOrFail($data['customer_id']);
        $point = app(AddressBookService::class)->shipping($customer, $data['address_id']);
        $quote = app(CheckoutPolicy::class)->calculate(0, array_merge($point, ['delivery_type' => 'delivery', 'payment_method' => 'cash']));

        return response()->json(['shipping' => Money::decimal($quote['shipping'])]);
    }

    public function index()
    {
        $activeShift = CashierShift::where('user_id', auth()->id())->where('status', 'active')->first();
        $recentSales = Sale::where('user_id', auth()->id())->latest()->take(10)->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $customers = Customer::with('user', 'debtAccount')->where('is_active', true)->orderBy('name')->get();

        $shelves = Shelf::withCount(['products' => fn ($q) => $q->where('is_active', true)->where('current_stock', '>', 0)])->orderBy('number')->get();

        return view('pos.index', compact('activeShift', 'recentSales', 'categories', 'customers', 'shelves'));
    }

    public function createCustomer(Request $request)
    {
        $data = $request->validate([
            ...DeliveryPoint::rules(''),
            'name' => 'required|string|max:255', 'phone' => 'required|string|max:20|unique:customers,phone',
            'address' => 'required|string|max:2000', 'create_account' => 'sometimes|boolean',
            'email' => 'nullable|required_if:create_account,true|email|max:255|unique:customers,email|unique:users,email',
            'password' => 'nullable|required_if:create_account,true|string|min:8|max:255|confirmed',
        ]);
        $customer = DB::transaction(function () use ($data, $request) {
            $user = null;
            if ($request->boolean('create_account')) {
                $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'is_active' => true]);
                $user->assignRole('customer');
            }
            $customer = Customer::create(['name' => $data['name'], 'phone' => $data['phone'], 'address' => $data['address'],
                'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null,
                'email' => $data['email'] ?? null, 'user_id' => $user?->id, 'is_active' => true,
                'can_use_debt' => false, 'credit_limit' => 0, 'outstanding_balance' => 0, 'debt_status' => 'restricted']);
            AuditLog::log('customer.created', $customer, null, $customer->toArray());
            app(AddressBookService::class)->importLegacy($customer);

            return $customer;
        });

        return response()->json($customer->only(['id', 'name', 'phone', 'address', 'latitude', 'longitude']), 201);
    }

    public function products(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:255', 'category_id' => 'nullable|integer|exists:categories,id', 'shelf_id' => 'nullable|integer|exists:shelves,id', 'unassigned' => 'sometimes|boolean', 'page' => 'sometimes|integer|min:1']);
        $query = Product::with('shelf', 'category', 'unit')->where('is_active', true)->where('current_stock', '>', 0);
        if ($request->filled('shelf_id')) {
            $query->where('shelf_id', $request->shelf_id);
        } elseif ($request->boolean('unassigned')) {
            $query->whereNull('shelf_id');
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('sku', 'like', "%{$request->search}%")
                    ->orWhere('barcode', 'like', "%{$request->search}%");
            });
        }

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('name')->orderBy('id')->paginate(60);

        return response()->json($products->getCollection()->map($this->productData(...)))
            ->header('X-Has-More', $products->hasMorePages() ? '1' : '0');
    }

    public function frequentProducts()
    {
        $products = PopularProducts::ranked(Product::with('shelf', 'category', 'unit'), 6);

        return response()->json($products->map($this->productData(...)))->header('Cache-Control', 'private, no-store');
    }

    private function productData(Product $product): array
    {
        return $product->only([
            'id', 'name', 'sku', 'barcode', 'selling_price', 'current_stock', 'description',
        ]) + [
            'location' => $product->location_label,
            'category' => $product->category?->name,
            'unit' => $product->unit?->name,
            'image' => $product->imageUrl(),
        ];
    }

    public function processSale(Request $request)
    {
        $address = $request->validate(['address_id' => 'nullable|integer|min:1']);
        $point = $request->validate(DeliveryPoint::rules());
        $request->validate(['fulfillment_type' => 'sometimes|in:in_store,delivery', 'shipping_address' => 'nullable|required_if:fulfillment_type,delivery|string|max:2000', 'notes' => 'nullable|string|max:2000']);
        $request->validate(['print_receipt' => 'sometimes|boolean', 'receipt_paper' => 'sometimes|in:58,80']);
        $review = $request->validate(['expected_shift_id' => 'sometimes|integer|min:1', 'expected_total' => 'sometimes|decimal:0,2|min:0']);
        $data = $request->validate(['request_key' => 'required|string|max:80', 'items' => 'required|array|min:1|max:100', 'items.*.product_id' => 'required|integer|exists:products,id', 'items.*.quantity' => 'required|integer|min:1|max:100000', 'items.*.unit_price' => 'nullable|decimal:0,2|min:0', 'customer_id' => 'nullable|integer|exists:customers,id', 'payment_method' => 'required|in:cash,transfer,ewallet,qr,debt', 'discount' => 'nullable|decimal:0,2|min:0', 'paid_amount' => 'required|decimal:0,2|min:0', 'credit_override' => 'sometimes|boolean']);
        $sale = app(SaleService::class)->process(array_merge($data, $point, $address, $review, $request->only('fulfillment_type', 'shipping_address', 'notes')));
        $receiptUrl = route('pos.receipt', ['sale' => $sale, 'print' => $request->boolean('print_receipt') ? 1 : null, 'paper' => $request->input('receipt_paper')]);
        if ($request->expectsJson()) {
            return response()->json(['redirect' => $receiptUrl]);
        }

        return redirect()->to($receiptUrl)->with('success', __('Sale completed!'));
    }

    public function saleStatus(Request $request)
    {
        $data = $request->validate(['request_key' => 'required|string|max:80', 'expected_shift_id' => 'required|integer|min:1', 'receipt_paper' => 'sometimes|in:58,80']);
        $user = $request->user();
        $status = DB::transaction(function () use ($data, $user) {
            User::lockForUpdate()->findOrFail($user->id);
            $sale = Sale::withTrashed()->where('user_id', $user->id)->where('request_key', $data['request_key'])->first();
            if ($sale) {
                return ['status' => 'recorded', 'redirect' => $sale->trashed() ? null : route('pos.receipt', ['sale' => $sale, 'paper' => $data['receipt_paper'] ?? null])];
            }

            if (! CashierShift::whereKey($data['expected_shift_id'])->where('active_user_id', $user->id)->exists()) {
                return ['status' => 'shift_closed'];
            }

            return ['status' => 'not_found', 'can_retry' => $user->can('sales.create')];
        }, 3);

        return response()->json($status)->header('Cache-Control', 'private, no-store');
    }

    public function barcode(Request $request)
    {
        $data = $request->validate(['barcode' => 'required|string|max:50']);
        $product = Product::where('barcode', $data['barcode'])->where('is_active', true)->first();
        if (! $product) {
            return response()->json(['message' => __('Barcode not found. Check the product barcode in the catalog.')], 404);
        }
        if ($product->current_stock <= 0) {
            return response()->json(['message' => __('This product is out of stock.')], 409);
        }

        return response()->json($product->only([
            'id', 'name', 'sku', 'barcode', 'selling_price', 'current_stock',
        ]) + ['image' => $product->imageUrl()]);
    }

    public function receipt(Sale $sale)
    {
        abort_unless($sale->user_id === auth()->id() || auth()->user()->can('reports.staff'), 403);
        $sale->load('items.product', 'customer', 'user');

        return view('pos.receipt', compact('sale'));
    }

    public function history(Request $request)
    {
        $query = Sale::with('user', 'customer');
        if (! auth()->user()->can('reports.staff')) {
            $query->where('user_id', auth()->id());
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $sales = CmsTable::paginate(
            $query->latest(),
            20,
            ['sale_number', 'customer.name', 'user.name', 'total', 'payment_method', 'status', 'created_at'],
            ['sale_number', 'customer.name', 'user.name', 'payment_method', 'status'],
        );

        return CmsTable::view('pos.history', compact('sales'));
    }

    public function openShift(Request $request)
    {
        $v = $request->validate(['opening_cash' => 'required|decimal:0,2|min:0']);
        app(ShiftService::class)->open((string) $v['opening_cash']);

        return back()->with('success', __('Shift opened successfully'));
    }

    public function previewCloseShift(Request $request, ShiftService $shifts)
    {
        $values = $request->validate(['shift_id' => 'required|integer|min:1', 'closing_cash' => 'required|decimal:0,2|min:0|max:999999999999.99']);
        $summary = $shifts->previewClose((int) $values['shift_id'], (string) $values['closing_cash']);
        $review = ['token' => (string) Str::uuid(), 'summary' => $summary];
        $request->session()->put('pos_shift_review', $review);

        if ($request->expectsJson()) {
            return response()->json(['html' => view('pos.shift-cash-review', $review)->render()]);
        }

        return redirect()->route('pos.index')->withInput()->with('show_shift_review', true);
    }

    public function closeShift(Request $request, ShiftService $shifts)
    {
        $values = $request->validate([
            'shift_id' => 'required|integer|min:1', 'closing_cash' => 'required|decimal:0,2|min:0|max:999999999999.99',
            'shift_review' => 'required|uuid', 'shift_notes' => 'nullable|string|max:500',
        ]);
        $review = $request->session()->get('pos_shift_review');
        if (($review['token'] ?? null) !== $values['shift_review'] || ($review['summary']['shift_id'] ?? null) !== (int) $values['shift_id']) {
            throw ValidationException::withMessages(['shift_review' => __('Review the cash summary before closing the shift.')]);
        }

        $shift = $shifts->close((string) $values['closing_cash'], $values['shift_notes'] ?? null, $review['summary']);
        $request->session()->forget('pos_shift_review');
        $request->session()->flash('success', __('Shift closed successfully'));
        $request->session()->flash('closed_shift_variance', $shift->cash_variance);

        return $request->expectsJson()
            ? response()->json(['redirect' => route('pos.index')])
            : redirect()->route('pos.index');
    }
}
