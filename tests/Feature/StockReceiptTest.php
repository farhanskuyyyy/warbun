<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockReceiptTest extends TestCase
{
    use RefreshDatabase;

    private Product $first;

    private Product $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
        $this->actingAs(User::where('email', 'manager@warbun.local')->firstOrFail());
        $this->first = Product::where('sku', 'IND-001')->firstOrFail();
        $this->second = Product::where('sku', 'IND-002')->firstOrFail();
    }

    public function test_receipt_updates_stock_and_records_movement_and_audit_snapshots(): void
    {
        $payload = $this->payload();
        $supplier = Supplier::findOrFail($payload['supplier_id']);
        $response = $this->post(route('inventory.receipts.store'), $payload);
        $receipt = StockReceipt::sole();
        $response->assertRedirect(route('inventory.receipts.show', $receipt));

        $this->assertEquals($this->first->current_stock + 4, $this->first->fresh()->current_stock);
        $this->assertEquals($this->second->current_stock + 7, $this->second->fresh()->current_stock);
        $this->assertSame(auth()->id(), $receipt->user_id);
        $this->assertSame($supplier->name, $receipt->supplier_name);
        $this->assertSame('SUP-QA-1', $receipt->supplier_reference);
        $this->assertSame('Test delivery', $receipt->notes);
        $this->assertDatabaseHas('inventory_transactions', [
            'source_type' => 'receipt', 'source_id' => $receipt->id, 'product_id' => $this->first->id,
            'type' => 'stock_in', 'quantity' => 4, 'unit_cost' => '1980.25', 'previous_stock' => $this->first->current_stock,
            'new_stock' => $this->first->current_stock + 4,
        ]);
        $this->assertNull($receipt->movements()->where('product_id', $this->second->id)->sole()->unit_cost);
        $this->assertSame(1, AuditLog::where('action', 'stock.received')->count());
        $this->assertSame(2, AuditLog::where('action', 'stock.changed')->count());

        $supplier->update(['name' => 'Renamed wholesaler']);
        $this->get(route('inventory.receipts.show', $receipt))->assertOk()->assertSee($this->first->name)
            ->assertSee($this->second->name)->assertSee($receipt->supplier_name)->assertDontSee('Renamed wholesaler');
        $this->get(route('inventory.index'))->assertOk()->assertSee(route('inventory.receipts.show', $receipt));
    }

    public function test_retries_are_idempotent_and_cannot_change_an_existing_receipt(): void
    {
        $payload = $this->payload();
        $this->post(route('inventory.receipts.store'), $payload)->assertRedirect();
        $receipt = StockReceipt::sole();
        $destination = route('inventory.receipts.show', $receipt);
        $this->second->update(['is_active' => false]);
        $payload['items'] = array_reverse($payload['items']);
        $this->post(route('inventory.receipts.store'), $payload)->assertRedirect($destination);
        $this->get(route('inventory.receipts.create', ['key' => $payload['request_key']]))->assertRedirect($destination);
        $payload['items'][0]['quantity']++;
        $this->postJson(route('inventory.receipts.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('request_key');
        $this->assertDatabaseCount('stock_receipts', 1);
        $this->assertSame(2, $receipt->movements()->count());
        $this->assertEquals($this->second->current_stock + 7, $this->second->fresh()->current_stock);
    }

    public function test_validation_and_atomic_rollback_leave_every_product_unchanged(): void
    {
        $payload = $this->payload();
        $invalid = $payload;
        $invalid['items'][1] = ['product_id' => $this->first->id, 'quantity' => 0, 'unit_cost' => '0.001'];
        $this->postJson(route('inventory.receipts.store'), $invalid)->assertUnprocessable()
            ->assertJsonValidationErrors(['items.1.product_id', 'items.1.quantity', 'items.1.unit_cost']);

        $movementCount = InventoryTransaction::count();
        $this->second->delete();
        $this->postJson(route('inventory.receipts.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('items.1.product_id');
        $this->assertDatabaseCount('stock_receipts', 0);
        $this->assertDatabaseCount('inventory_transactions', $movementCount);
        $this->assertEquals($this->first->current_stock, $this->first->fresh()->current_stock);
        $this->assertSame(0, AuditLog::whereIn('action', ['stock.received', 'stock.changed'])->count());
    }

    public function test_receiving_routes_and_actions_require_stock_in_permission(): void
    {
        $this->post(route('inventory.receipts.store'), $this->payload())->assertRedirect();
        $receipt = StockReceipt::sole();
        $viewer = User::factory()->create()->givePermissionTo('inventory.view');
        $this->actingAs($viewer)->get(route('inventory.index'))->assertOk()
            ->assertDontSee(route('inventory.receipts.create'))->assertDontSee(route('inventory.receipts.show', $receipt));
        $this->get(route('inventory.receipts.create'))->assertForbidden();
        $this->get(route('inventory.receipts.show', $receipt))->assertForbidden();
        $this->postJson(route('inventory.receipts.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('stock_receipts', 1);
    }

    private function payload(): array
    {
        return [
            'request_key' => (string) Str::uuid(), 'supplier_id' => Supplier::firstOrFail()->id,
            'supplier_reference' => 'SUP-QA-1', 'notes' => 'Test delivery',
            'items' => [
                ['product_id' => $this->first->id, 'quantity' => 4, 'unit_cost' => '1980.25'],
                ['product_id' => $this->second->id, 'quantity' => 7],
            ],
        ];
    }
}
