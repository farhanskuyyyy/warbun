<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ShiftService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodePosTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
        $this->actingAs(User::where('email', 'kasir@warbun.local')->firstOrFail());
        $this->product = Product::where('sku', 'IND-001')->firstOrFail();
        $this->product->update(['barcode' => '0012345678905', 'selling_price' => '3500.25']);
    }

    public function test_barcode_lookup_preserves_zeroes_and_requires_the_whole_code_without_stock_writes(): void
    {
        $stock = $this->product->current_stock;
        $movements = InventoryTransaction::count();
        $this->getJson(route('pos.barcode', ['barcode' => '0012345678905']))->assertOk()
            ->assertJsonPath('id', $this->product->id)->assertJsonPath('barcode', '0012345678905')
            ->assertJsonPath('selling_price', '3500.25');
        foreach (['001234567890', '12345678905', $this->product->name, $this->product->sku] as $code) {
            $this->getJson(route('pos.barcode', ['barcode' => $code]))->assertNotFound();
        }
        $this->assertSame($stock, $this->product->fresh()->current_stock);
        $this->assertSame($movements, InventoryTransaction::count());
    }

    public function test_scan_reports_missing_stock_and_rejects_inactive_or_archived_products(): void
    {
        $this->product->update(['current_stock' => 0]);
        $this->getJson(route('pos.barcode', ['barcode' => $this->product->barcode]))->assertStatus(409)->assertJsonStructure(['message']);
        $this->product->update(['is_active' => false]);
        $this->getJson(route('pos.barcode', ['barcode' => $this->product->barcode]))->assertNotFound();
        $this->product->update(['is_active' => true, 'current_stock' => 10]);
        $this->product->delete();
        $this->getJson(route('pos.barcode', ['barcode' => $this->product->barcode]))->assertNotFound();
    }

    public function test_pos_catalog_and_barcode_return_the_current_product_photo(): void
    {
        $this->product->update(['image' => 'products/pos.webp', 'is_available_online' => false]);
        $catalogUrl = route('pos.products', ['search' => $this->product->sku]);
        $barcodeUrl = route('pos.barcode', ['barcode' => $this->product->barcode]);

        $this->getJson($catalogUrl)->assertOk()->assertJsonPath('0.image', $this->product->imageUrl());
        $this->getJson($barcodeUrl)->assertOk()->assertJsonPath('image', $this->product->imageUrl());

        $this->product->update(['image' => null]);
        $this->getJson($catalogUrl)->assertOk()->assertJsonPath('0.image', null);
        $this->getJson($barcodeUrl)->assertOk()->assertJsonPath('image', null);
    }

    public function test_lookup_validates_barcode_and_requires_cashier_permission(): void
    {
        $this->getJson(route('pos.barcode'))->assertUnprocessable()->assertJsonValidationErrors('barcode');
        $this->getJson(route('pos.barcode', ['barcode' => str_repeat('1', 51)]))->assertUnprocessable();
        $this->actingAs(User::factory()->create());
        $this->getJson(route('pos.barcode', ['barcode' => $this->product->barcode]))->assertForbidden();
    }

    public function test_product_forms_store_unique_barcode_strings_and_allow_updating_the_same_product(): void
    {
        $this->actingAs(User::where('email', 'owner@warbun.local')->firstOrFail());
        $data = [
            'name' => 'Barcode product', 'sku' => 'BARCODE-NEW', 'barcode' => '0009876543210',
            'category_id' => $this->product->category_id, 'product_type_id' => $this->product->product_type_id,
            'unit_id' => $this->product->unit_id, 'cost_price' => '1000', 'selling_price' => '2000',
            'minimum_stock' => 1, 'current_stock' => 10, 'is_active' => true,
        ];
        $this->post(route('products.store'), $data)->assertRedirect(route('products.index'));
        $new = Product::where('sku', 'BARCODE-NEW')->firstOrFail();
        $this->assertSame('0009876543210', $new->barcode);
        $this->postJson(route('products.store'), array_replace($data, ['sku' => 'BARCODE-DUPLICATE']))
            ->assertUnprocessable()->assertJsonValidationErrors('barcode');
        unset($data['current_stock']);
        $this->put(route('products.update', $new), $data)->assertRedirect(route('products.index'));
        $this->putJson(route('products.update', $new), array_replace($data, ['barcode' => $this->product->barcode]))
            ->assertUnprocessable()->assertJsonValidationErrors('barcode');
        $this->get(route('products.show', $new))->assertOk()->assertSee('0009876543210');
    }

    public function test_scanned_quantity_checkout_retries_do_not_duplicate_sale_or_stock_and_receipt_keeps_access_control(): void
    {
        app(ShiftService::class)->open('100000');
        $stock = $this->product->current_stock;
        $payload = ['request_key' => 'barcode-retry', 'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'payment_method' => 'cash', 'paid_amount' => '8000', 'print_receipt' => true, 'receipt_paper' => '58'];
        $response = $this->postJson(route('pos.process-sale'), $payload)->assertOk();
        $sale = Sale::where('request_key', 'barcode-retry')->firstOrFail();
        $this->assertSame('7000.50', $sale->total);
        $this->assertSame('999.50', $sale->change_amount);
        $this->assertSame($stock - 2, $this->product->fresh()->current_stock);
        $this->postJson(route('pos.process-sale'), $payload)->assertOk()->assertJsonPath('redirect', $response->json('redirect'));
        $this->assertSame(1, Sale::count());
        $this->assertSame(1, Payment::count());
        $this->assertSame($stock - 2, $this->product->fresh()->current_stock);
        $this->get($response->json('redirect'))->assertOk()->assertSee('data-auto-print="true"', false)->assertSee('data-paper="58"', false);
        $this->actingAs(User::factory()->create()->assignRole('cashier'));
        $this->get(route('pos.receipt', $sale))->assertForbidden();
    }

    public function test_print_options_validate_before_processing_and_stock_is_rechecked_at_payment(): void
    {
        app(ShiftService::class)->open('0');
        $payload = ['request_key' => 'barcode-stock', 'items' => [['product_id' => $this->product->id, 'quantity' => 1]], 'payment_method' => 'cash', 'paid_amount' => '4000'];
        $this->postJson(route('pos.process-sale'), $payload + ['receipt_paper' => '123'])->assertUnprocessable()->assertJsonValidationErrors('receipt_paper');
        $this->postJson(route('pos.process-sale'), $payload + ['print_receipt' => 'yes'])->assertUnprocessable()->assertJsonValidationErrors('print_receipt');
        $this->product->update(['current_stock' => 0]);
        $this->postJson(route('pos.process-sale'), $payload)->assertUnprocessable();
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Payment::count());
    }

    public function test_sale_status_shows_only_the_cashiers_saved_transaction_and_allows_a_safe_retry(): void
    {
        $cashier = auth()->user();
        $shift = app(ShiftService::class)->open('10000');
        $status = ['request_key' => 'pos-recovery', 'expected_shift_id' => $shift->id, 'receipt_paper' => '58'];
        $payload = $status + ['items' => [['product_id' => $this->product->id, 'quantity' => 1]],
            'expected_total' => '3500.25', 'payment_method' => 'cash', 'paid_amount' => '5000', 'print_receipt' => true];
        $this->postJson(route('pos.sale-status'), $status)->assertOk()->assertExactJson(['status' => 'not_found', 'can_retry' => true]);
        $stock = $this->product->current_stock;
        $this->postJson(route('pos.process-sale'), $payload)->assertOk();
        $sale = Sale::where('request_key', $status['request_key'])->firstOrFail();
        $response = $this->postJson(route('pos.sale-status'), $status)->assertOk()
            ->assertExactJson(['status' => 'recorded', 'redirect' => route('pos.receipt', ['sale' => $sale, 'paper' => '58'])]);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        app(ShiftService::class)->close('13500.25');
        $this->postJson(route('pos.sale-status'), $status)->assertJsonPath('status', 'recorded');
        $this->postJson(route('pos.process-sale'), $payload)->assertOk();
        $this->assertSame(1, Sale::count());
        $this->assertSame(1, Payment::count());
        $this->assertSame($stock - 1, $this->product->fresh()->current_stock);

        $other = User::factory()->create()->assignRole('cashier');
        $this->actingAs($other);
        $otherShift = app(ShiftService::class)->open('0');
        $this->postJson(route('pos.sale-status'), array_replace($status, ['expected_shift_id' => $otherShift->id]))
            ->assertExactJson(['status' => 'not_found', 'can_retry' => true]);
        $this->actingAs(User::factory()->create()->assignRole('customer'))->postJson(route('pos.sale-status'), $status)->assertForbidden();
        $this->actingAs($cashier)->postJson(route('pos.sale-status'), [])->assertUnprocessable();
    }

    public function test_recovery_cannot_save_a_sale_with_a_changed_total_or_in_a_new_shift(): void
    {
        $shift = app(ShiftService::class)->open('0');
        $status = ['request_key' => 'pos-recovery-review', 'expected_shift_id' => $shift->id];
        $payload = $status + ['items' => [['product_id' => $this->product->id, 'quantity' => 1]],
            'expected_total' => '3500.25', 'payment_method' => 'cash', 'paid_amount' => '5000'];
        $this->product->update(['selling_price' => '3500.50']);
        $this->postJson(route('pos.process-sale'), $payload)->assertUnprocessable()->assertJsonValidationErrors('expected_total');
        app(ShiftService::class)->close('0');
        app(ShiftService::class)->open('0');
        $this->postJson(route('pos.sale-status'), $status)->assertExactJson(['status' => 'shift_closed']);
        $this->postJson(route('pos.process-sale'), $payload)->assertUnprocessable()->assertJsonValidationErrors('expected_shift_id');
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Payment::count());
    }

    public function test_pos_category_filter_combines_with_search_and_only_returns_sellable_products(): void
    {
        $other = Product::where('category_id', '!=', $this->product->category_id)->firstOrFail();
        $response = $this->getJson(route('pos.products', ['category_id' => $this->product->category_id]))->assertOk();
        $ids = collect($response->json())->pluck('id');
        $this->assertTrue($ids->contains($this->product->id));
        $this->assertFalse($ids->contains($other->id));
        $this->getJson(route('pos.products', ['category_id' => $this->product->category_id, 'search' => $this->product->sku]))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $this->product->id);
        $this->getJson(route('pos.products', ['category_id' => $other->category_id, 'search' => $this->product->sku]))
            ->assertOk()->assertExactJson([]);
        $this->product->update(['current_stock' => 0]);
        $this->getJson(route('pos.products', ['category_id' => $this->product->category_id, 'search' => $this->product->sku]))
            ->assertOk()->assertExactJson([]);
    }

    public function test_pos_filters_validate_inputs_and_only_active_categories_appear_as_buttons(): void
    {
        $category = $this->product->category;
        $category->update(['is_active' => false]);
        $this->get(route('pos.index'))->assertOk()->assertDontSee('data-pos-category="'.$category->id.'"', false);
        $this->getJson(route('pos.products', ['category_id' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->getJson(route('pos.products', ['search' => ['invalid']]))->assertUnprocessable()->assertJsonValidationErrors('search');
    }
}
