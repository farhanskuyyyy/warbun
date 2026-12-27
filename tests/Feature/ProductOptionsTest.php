<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ProductOptions;
use App\Services\ReportingService;
use App\Services\SaleService;
use App\Services\ShiftService;
use App\Support\Money;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\WarungCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductOptionsTest extends TestCase
{
    use RefreshDatabase;

    private Product $parent;

    private Product $sku;

    private User $owner;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, WarungCatalogSeeder::class]);
        $this->owner = User::where('email', 'owner@warbun.local')->firstOrFail();
        $this->buyer = User::factory()->create();
        $this->buyer->assignRole('customer');
        Customer::create(['user_id' => $this->buyer->id, 'name' => $this->buyer->name, 'email' => $this->buyer->email]);
        $this->parent = Product::where('sku', 'IND-001')->firstOrFail();
        $this->parent->update(['current_stock' => 0, 'is_available_online' => true]);
        $this->sku = Product::where('id', '!=', $this->parent->id)->firstOrFail();
        $this->sku->update(['selling_price' => '4000.25', 'current_stock' => 3, 'is_available_online' => false]);
    }

    private function config(): array
    {
        $choice = fn (string $name, string $delta = '0', ?int $variant = null) => [
            'name' => $name, 'active' => true, 'default' => false, 'delta' => $delta, 'variant_product_id' => $variant,
        ];

        return [
            ['name' => 'Ukuran', 'active' => true, 'variant' => true, 'min' => 1, 'max' => 1, 'choices' => [$choice('Besar', variant: $this->sku->id)]],
            ['name' => 'Tambahan', 'active' => true, 'variant' => false, 'min' => 0, 'max' => 2, 'choices' => [$choice('Saus', '500.50'), $choice('Garam')]],
        ];
    }

    private function publish(): array
    {
        $body = array_merge($this->parent->only([
            'name', 'sku', 'category_id', 'product_type_id', 'unit_id', 'cost_price', 'selling_price',
        ]), ['minimum_stock' => 0, 'is_active' => true, 'is_available_online' => true, 'option_config' => json_encode($this->config())]);
        $this->actingAs($this->buyer)->put(route('products.update', $this->parent), $body)->assertForbidden();
        $this->actingAs($this->owner)->put(route('products.update', $this->parent), $body)->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.updated']);

        return $this->parent->refresh()->option_groups;
    }

    private function cart(array $groups): array
    {
        $variant = $groups[0]['choices'][0]['id'];
        $extra = $groups[1]['choices'][0]['id'];

        return [
            'items' => [
                ['product_id' => $this->parent->id, 'quantity' => 2, 'choices' => [$extra, $variant], 'note' => ' Bungkus terpisah ', 'price' => 1],
                ['product_id' => $this->parent->id, 'quantity' => 1, 'choices' => [$variant]],
            ],
            'delivery_type' => 'pickup', 'payment_method' => 'transfer', 'request_key' => (string) Str::uuid(),
        ];
    }

    public function test_options_follow_online_order_into_monitor_partial_refund_and_reports(): void
    {
        $groups = $this->publish();
        $this->actingAs($this->buyer)->getJson(route('customer.product', $this->parent))
            ->assertOk()->assertJsonPath('optionGroups.0.choices.0.priceMinor', 400025)
            ->assertJsonPath('optionGroups.0.choices.0.available', true);
        $cart = $this->cart($groups);
        $quote = $this->postJson(route('customer.cart.quote'), $cart)
            ->assertOk()->assertJsonPath('subtotal', '13001.75')->assertJsonPath('errors', []);
        $cart['quote_token'] = $quote->json('quote_token');
        $cart['items_json'] = json_encode($cart['items']);
        unset($cart['items']);
        $this->post(route('customer.checkout'), $cart)->assertRedirect();
        $order = Order::sole();
        $first = $order->items()->oldest('id')->firstOrFail();
        $this->assertSame('4500.75', $first->unit_price);
        $this->assertSame('Bungkus terpisah', $first->configuration['note']);
        $this->assertSame($this->sku->id, $first->product_id);
        $this->assertSame(0, $this->sku->fresh()->current_stock);
        $this->assertSame(2, $order->items()->count());
        $this->post(route('customer.checkout'), $cart)->assertRedirect(route('customer.order.success', $order));
        $this->assertSame(1, InventoryTransaction::where('source_type', 'order')->where('source_id', $order->id)->count());

        $groups[1]['choices'][0]['name'] = 'Nama baru';
        $this->parent->update(['option_groups' => $groups]);
        $this->get(route('customer.order.success', $order))->assertOk()->assertSee('Saus')->assertSee('Bungkus terpisah')->assertDontSee('Nama baru');
        $this->get(route('customer.history'))->assertOk()->assertSee('Saus');

        $this->actingAs($this->owner);
        $order->update(['status' => 'ready']);
        app(PaymentService::class)->forOrder($order, ['request_key' => (string) Str::uuid(), 'amount' => $order->total, 'method' => 'transfer']);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Saus')->assertSee('Bungkus terpisah');
        $this->get(route('orders.monitor'))->assertOk()->assertSee('Bungkus terpisah');
        $refund = ['source' => 'order', 'source_id' => $order->id, 'request_key' => (string) Str::uuid(), 'reason' => 'QA', 'items' => [['product_id' => $this->sku->id, 'quantity' => 1]]];
        $this->postJson(route('refunds.store'), $refund)->assertUnprocessable();
        $refund['items'] = [['order_item_id' => $first->id, 'quantity' => 1]];
        $this->post(route('refunds.store'), $refund)->assertRedirect();
        $this->post(route('refunds.store'), $refund)->assertRedirect();
        $this->assertSame(1, $this->sku->fresh()->current_stock);
        $this->assertSame(450075, Money::cents(Refund::sole()->amount));
        $this->assertDatabaseHas('refund_items', ['order_item_id' => $first->id, 'quantity' => 1]);

        $report = app(ReportingService::class);
        $rows = $report->optionSales(now()->startOfDay(), now()->endOfDay(), ['option' => 'Saus']);
        $this->assertCount(1, $rows);
        $this->assertSame([2, 1, 100100, 50050, 50050], [
            $rows[0]['units'], $rows[0]['returned'], $rows[0]['gross'], $rows[0]['refund'], $rows[0]['net'],
        ]);
        $this->assertSame('8501.00', $report->sales(now()->startOfDay(), now()->endOfDay())['totalSales']);
        $this->get(route('reports.sales', ['channel' => 'online', 'sku' => $this->sku->sku, 'option' => 'Saus']))
            ->assertOk()->assertSee('Saus')->assertDontSee('Nama baru');
        app(ShiftService::class)->open('0');
        $sale = app(SaleService::class)->process(['request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->sku->id, 'quantity' => 1]], 'payment_method' => 'cash', 'paid_amount' => '5000']);
        $this->assertSame($sale->total, $report->sales(now()->startOfDay(), now()->endOfDay(), 'pos')['totalSales']);
        $this->assertSame([], $report->optionSales(now()->startOfDay(), now()->endOfDay(), ['channel' => 'pos']));
        $order->forceFill(['created_at' => now()->subDay()])->save();
        $refundPeriod = $report->optionSales(now()->startOfDay(), now()->endOfDay(), ['option' => 'Saus']);
        $this->assertSame(0, $refundPeriod[0]['units']);
        $this->assertSame(1, $refundPeriod[0]['returned']);
        $this->assertSame(-50050, $refundPeriod[0]['net']);
    }

    public function test_checkout_detects_changed_choices_and_aggregates_stock_across_lines(): void
    {
        $groups = $this->publish();
        $this->actingAs($this->buyer);
        $cart = $this->cart($groups);
        $tooMany = $cart;
        $tooMany['items'][1]['quantity'] = 2;
        $this->postJson(route('customer.cart.quote'), $tooMany)->assertOk()->assertJsonCount(1, 'errors');
        $this->postJson(route('customer.checkout'), $tooMany)->assertUnprocessable();
        $stale = $cart;
        $stale['quote_token'] = $this->postJson(route('customer.cart.quote'), $cart)->assertOk()->json('quote_token');

        $groups[1]['choices'][0]['delta'] = '600.50';
        $this->parent->update(['option_groups' => $groups]);
        $this->postJson(route('customer.checkout'), $stale)->assertUnprocessable();
        $groups[1]['choices'][0]['active'] = false;
        $this->parent->update(['option_groups' => $groups]);
        $this->postJson(route('customer.cart.quote'), $cart)->assertOk()->assertJsonPath('items.0.available', false);
        $this->assertSame(0, Order::count());
        $this->assertSame(3, $this->sku->fresh()->current_stock);

        $groups[1]['choices'][0]['active'] = true;
        $this->parent->update(['option_groups' => $groups]);
        $cart['quote_token'] = $this->postJson(route('customer.cart.quote'), $cart)->assertOk()->json('quote_token');
        $this->post(route('customer.checkout'), $cart)->assertRedirect();
        $this->actingAs($this->owner);
        app(OrderService::class)->transition(Order::sole(), 'cancelled');
        $this->assertSame(3, $this->sku->fresh()->current_stock);
        $this->putJson(route('orders.update-status', Order::sole()), ['status' => 'cancelled'])->assertUnprocessable();
        $this->assertSame(3, $this->sku->fresh()->current_stock);
    }

    public function test_cms_rejects_paid_defaults_and_preserves_choice_ids_on_rename(): void
    {
        $options = app(ProductOptions::class);
        $groups = $this->publish();
        $firstId = $groups[1]['choices'][0]['id'];
        $groups[1]['choices'][0]['name'] = 'Saus ekstra';
        $updated = $options->prepare(json_encode($groups), $this->parent);
        $this->assertSame($firstId, $updated[1]['choices'][0]['id']);
        $this->assertSame('Saus ekstra', $updated[1]['choices'][0]['name']);

        $groups[1]['choices'][0]['default'] = true;
        $this->expectException(ValidationException::class);
        $options->prepare(json_encode($groups), $this->parent);
    }
}
