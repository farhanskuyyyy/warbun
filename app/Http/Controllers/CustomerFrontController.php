<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use App\Services\AddressBookService;
use App\Services\CheckoutPolicy;
use App\Services\CustomerOrderPricing;
use App\Services\OrderService;
use App\Services\ProductOptions;
use App\Support\DeliveryPoint;
use App\Support\Money;
use App\Support\PopularProducts;
use App\Support\PublicStoreContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class CustomerFrontController extends Controller
{
    public function landing()
    {
        $catalog = Product::with('category')->where('is_available_online', true);
        $popular = PopularProducts::ranked(clone $catalog, 4);
        $featured = $catalog->where('is_active', true)->whereNotIn('id', $popular->modelKeys())
            ->orderByDesc('current_stock')->orderBy('name')->limit(4)->get();
        $categories = Category::where('is_active', true)->whereHas('products', fn ($query) => $query->where('is_active', true)->where('is_available_online', true))->orderBy('name')->get();
        $reviews = OrderReview::whereNotNull('published_at')->whereHas('order')->latest('published_at')->latest('id')->limit(3)->get(['rating', 'comment', 'created_at']);
        $publicStore = PublicStoreContact::details();

        return view('landing', compact('featured', 'categories', 'popular', 'reviews', 'publicStore'));
    }

    public function shop(Request $request)
    {
        $query = Product::with('category', 'unit')->where('is_active', true)->where('is_available_online', true);

        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';
        $category = $request->query('category');
        $category = is_string($category) ? $category : '';

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($category !== '') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }

        $products = $query->orderBy('name')->orderBy('id')->paginate(12)->withQueryString()
            ->through(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->selling_price,
                'priceLabel' => Money::format($product->selling_price),
                'stock' => $product->current_stock,
                'configurable' => (bool) app(ProductOptions::class)->activeGroups($product),
                'stockLabel' => app(ProductOptions::class)->activeGroups($product) ? __('Options available') : ($product->current_stock > 0 ? __('Stock').': '.$product->current_stock : __('Out of stock')),
                'unit' => $product->unit?->symbol,
                'category' => $product->category?->name,
                'image' => $product->imageUrl(),
                'url' => route('customer.product', $product),
            ]);
        $resultCount = trans_choice('Products found: :count', $products->total(), ['count' => $products->total()]);

        if ($request->expectsJson()) {
            return response()->json([
                'products' => $products->items(),
                'resultCount' => $resultCount,
                'pagination' => $products->onEachSide(1)->links('customer.partials.catalog-pagination')->toHtml(),
            ])->header('Vary', 'Accept');
        }

        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return response()->view('customer.shop', compact('products', 'categories', 'search', 'category', 'resultCount'))
            ->header('Vary', 'Accept');
    }

    public function product(Request $request, Product $product)
    {
        abort_unless($product->is_active && $product->is_available_online, 404);
        $product->load('category', 'brand', 'unit');

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->selling_price,
                'priceMinor' => Money::cents($product->selling_price),
                'optionGroups' => app(ProductOptions::class)->storefrontGroups($product),
                'stock' => $product->current_stock,
                'unit' => $product->unit?->symbol,
                'category' => $product->category?->name,
                'description' => $product->description,
                'image' => $product->imageUrl(),
            ]);
        }

        return view('customer.product', compact('product'));
    }

    public function cart()
    {
        $shippingCost = DB::table('store_settings')->where('key', 'shipping_cost')->value('value') ?? '10000';
        $paymentInstructions = DB::table('store_settings')->where('key', 'payment_instructions')->value('value');
        $storeContact = DB::table('store_settings')->where('key', 'store_contact')->value('value');

        return view('customer.cart', compact('shippingCost', 'paymentInstructions', 'storeContact'));
    }

    public function cartImages(Request $request)
    {
        $data = $request->validate(['products' => 'required|array|list|max:100', 'products.*' => 'required|integer|min:1']);
        $images = Product::whereIn('id', $data['products'])
            ->where('is_active', true)->where('is_available_online', true)
            ->get(['id', 'image'])
            ->mapWithKeys(fn (Product $product) => [$product->id => $product->imageUrl()]);

        return response()->json((object) $images->all());
    }

    public function quote(Request $request)
    {
        $data = $request->validate(CustomerOrderPricing::rules() + ['delivery_type' => 'required|in:pickup,delivery', 'payment_method' => 'nullable|in:cash,transfer,ewallet,qr,online', 'payment_channel' => 'nullable|string|max:30', 'address_id' => 'nullable|integer|min:1', 'shipping_latitude' => 'nullable|numeric|between:-90,90', 'shipping_longitude' => 'nullable|numeric|between:-180,180']);
        $priced = app(CustomerOrderPricing::class)->price($data['items']);
        if (! empty($data['address_id'])) {
            abort_unless(auth()->check(), 401);
            $customer = Customer::where('user_id', auth()->id())->firstOrFail();
            $data = array_merge($data, app(AddressBookService::class)->shipping($customer, $data['address_id']));
        }
        $policy = app(CheckoutPolicy::class);
        $charges = $policy->calculate($priced['subtotal'], $data);
        $token = Crypt::encryptString(json_encode(['user_id' => auth()->id(), 'expires' => now()->addMinutes(10)->timestamp, 'fingerprint' => $policy->fingerprint($priced['orders'], $charges, $data)]));

        return response()->json(['items' => $priced['cart'], 'subtotal' => Money::decimal($priced['subtotal']), 'shipping' => Money::decimal($charges['shipping']), 'discount' => Money::decimal($charges['discount']), 'fee' => Money::decimal($charges['fee']), 'total' => Money::decimal($charges['total']), 'distance_meters' => $charges['distance_meters'], 'quote_token' => $token, 'errors' => $priced['errors']]);
    }

    public function checkout(Request $request)
    {
        if ($request->has('items_json')) {
            $payload = $request->validate(['items_json' => 'required|string|json|max:1500000']);
            $request->merge(['items' => json_decode($payload['items_json'], true)]);
        }

        $address = $request->validate(['address_id' => 'nullable|integer|min:1', 'quote_token' => 'nullable|string|max:10000', 'payment_channel' => 'nullable|string|max:30']);
        $point = $request->validate(DeliveryPoint::rules());
        $v = $request->validate(CustomerOrderPricing::rules() + ['request_key' => 'required|string|max:80', 'delivery_type' => 'required|in:pickup,delivery', 'address' => 'required_if:delivery_type,delivery|nullable|string|max:2000', 'notes' => 'nullable|string|max:2000', 'payment_method' => 'required|in:cash,transfer,ewallet,qr,online']);
        $order = app(OrderService::class)->checkout(array_merge($v, $point, $address));

        return redirect()->route('customer.order.success', $order);
    }

    public function orderSuccess(Order $order)
    {
        abort_unless($order->customer?->user_id === auth()->id(), 403);
        $order->load('items.product', 'payments', 'review');

        $paymentInstructions = DB::table('store_settings')->where('key', 'payment_instructions')->value('value');
        $storeContact = DB::table('store_settings')->where('key', 'store_contact')->value('value');

        return view('customer.order-success', compact('order', 'paymentInstructions', 'storeContact'));
    }

    public function history()
    {
        $customer = Customer::where('user_id', auth()->id())->firstOrFail();
        $orders = $customer->orders()->with('items.product', 'payments')->withExists('review')->latest()->paginate(12);
        $transactions = $customer->debtTransactions()->latest()->paginate(20, ['*'], 'debt_page');

        $sales = $customer->sales()->with('items.product')->latest()->paginate(20, ['*'], 'sales_page');

        return view('customer.history', compact('customer', 'orders', 'transactions', 'sales'));
    }
}
