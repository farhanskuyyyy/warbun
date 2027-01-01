<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PopularProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
    }

    public function test_shortcuts_rank_recent_net_pos_sales_and_hide_unavailable_stock(): void
    {
        $this->actingAs(User::where('email', 'kasir@warbun.local')->firstOrFail());
        [$first, $second, $empty, $inactive, $old, $refunded, $deleted, $cancelled, $returned] = Product::orderBy('id')->get()->all();
        $sale = $this->sale([
            $first->id => 5, $second->id => 9, $empty->id => 14, $inactive->id => 13, $returned->id => 1,
        ]);
        $empty->update(['current_stock' => 0]);
        $inactive->update(['is_active' => false]);
        $this->sale([$old->id => 20])->forceFill(['created_at' => now()->subDays(31)])->save();
        $this->sale([$refunded->id => 18], 'refunded');
        $this->sale([$deleted->id => 17])->delete();
        $this->sale([$cancelled->id => 16], 'cancelled');
        $this->refund($sale, Sale::class, [$second->id => 5, $returned->id => 1]);
        $this->refund($sale, Order::class, [$first->id => 5]);

        $response = $this->getJson(route('pos.frequent-products'))->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.id', $first->id)->assertJsonPath('1.id', $second->id)
            ->assertJsonMissingPath('0.units');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_landing_uses_distinct_online_products_and_keeps_help_without_sales(): void
    {
        $this->get(route('landing'))->assertOk()->assertDontSee('id="landing-popular"', false)
            ->assertSee('id="fulfillment"', false)->assertSee('id="landing-help-title"', false);

        $this->actingAs(User::where('email', 'kasir@warbun.local')->firstOrFail());
        $products = Product::orderBy('name')->take(7)->get();
        $units = $products->mapWithKeys(fn (Product $product) => [$product->id => 1])->all();
        $this->sale($units);
        $products[0]->update(['is_available_online' => false]);
        Product::whereKey($products->slice(1)->modelKeys())->update(['is_available_online' => true]);

        $this->getJson(route('pos.frequent-products'))->assertOk()->assertJsonCount(6)->assertJsonPath('0.id', $products[0]->id);
        $landing = $this->get(route('landing'))->assertOk()->assertViewHas('popular', function ($popular) use ($products) {
            return $popular->modelKeys() === $products->slice(1, 4)->values()->modelKeys();
        });
        $this->assertSame([], array_intersect($landing->viewData('popular')->modelKeys(), $landing->viewData('featured')->modelKeys()));
    }

    public function test_shortcuts_require_pos_access(): void
    {
        $this->getJson(route('pos.frequent-products'))->assertUnauthorized();
        $this->actingAs(User::factory()->create()->assignRole('customer'))
            ->getJson(route('pos.frequent-products'))->assertForbidden();
    }

    private function sale(array $quantities, string $status = 'completed'): Sale
    {
        $sale = Sale::create(['sale_number' => Str::uuid(), 'user_id' => auth()->id(), 'status' => $status]);
        foreach ($quantities as $product => $quantity) {
            $sale->items()->create(['product_id' => $product, 'quantity' => $quantity, 'unit_price' => 1000, 'subtotal' => 1000 * $quantity]);
        }

        return $sale;
    }

    private function refund(Sale $sale, string $type, array $quantities): void
    {
        $refund = Refund::create([
            'reference_number' => Str::uuid(), 'request_key' => Str::uuid(), 'refundable_type' => $type,
            'refundable_id' => $sale->id, 'user_id' => auth()->id(), 'amount' => 1000 * array_sum($quantities), 'reason' => 'Test return',
        ]);
        foreach ($quantities as $product => $quantity) {
            $refund->items()->create(['product_id' => $product, 'quantity' => $quantity, 'amount' => 1000 * $quantity]);
        }
    }
}
