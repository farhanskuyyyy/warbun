<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StockReceiptController extends Controller
{
    public function create(Request $request)
    {
        $requestKey = $request->query('key');
        if (! is_string($requestKey) || ! Str::isUuid($requestKey)) {
            return redirect()->route('inventory.receipts.create', ['key' => (string) Str::uuid()]);
        }

        $receipt = StockReceipt::where('user_id', $request->user()->id)->where('request_key', strtolower($requestKey))->first();
        if ($receipt) {
            return redirect()->route('inventory.receipts.show', $receipt)->with('success', __('Stock receipt recorded.'));
        }

        $products = Product::with('unit:id,symbol')->where('is_active', true)->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'sku', 'barcode', 'unit_id', 'current_stock'])
            ->map(fn (Product $product) => $product->only(['id', 'name', 'sku', 'barcode', 'current_stock']) + ['unit' => $product->unit?->symbol]);
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('inventory.receipts.create', compact('products', 'suppliers', 'requestKey'));
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'request_key' => 'required|uuid',
            'supplier_id' => 'nullable|integer|min:1',
            'supplier_reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1|max:50',
            'items.*' => 'required|array:product_id,quantity,unit_cost',
            'items.*.product_id' => 'required|integer|min:1|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:1000000',
            'items.*.unit_cost' => ['nullable', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D'],
        ]);
        $data['request_key'] = strtolower($data['request_key']);
        $receipt = $stock->receive($data);

        return redirect()->route('inventory.receipts.show', $receipt)->with('success', __('Stock receipt recorded.'));
    }

    public function show(StockReceipt $stockReceipt)
    {
        $stockReceipt->load(['movements.product', 'user:id,name']);

        return view('inventory.receipts.show', ['receipt' => $stockReceipt]);
    }
}
