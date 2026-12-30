<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use App\Services\DebtService;
use App\Services\OpnameService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RefundService;
use App\Services\ReportingService;
use App\Services\SaleService;
use App\Services\ShiftService;
use App\Services\StockService;
use App\Support\Money;
use Database\Seeders\DemoOperationsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->owner = User::where('email', 'owner@warbun.local')->first();
        $this->actingAs($this->owner);
        $category = Category::create(['name' => 'Food', 'slug' => 'food']);
        $type = ProductType::create(['name' => 'Food', 'slug' => 'food']);
        $unit = Unit::create(['name' => 'Piece', 'symbol' => 'pcs']);
        $this->product = Product::create(['name' => 'Rice', 'sku' => 'RICE', 'category_id' => $category->id, 'product_type_id' => $type->id, 'unit_id' => $unit->id, 'cost_price' => '1000.00', 'selling_price' => '3500.25', 'current_stock' => 0, 'is_active' => true, 'is_available_online' => true]);
        app(StockService::class)->change($this->product->id, 20, 'Initial stock', 'initial');
    }

    public function test_restock_filters_active_products_and_respects_stock_in_permissions(): void
    {
        $this->product->update(['minimum_stock' => 20]);
        $out = $this->product->replicate();
        $out->fill(['name' => 'Empty', 'sku' => 'EMPTY', 'current_stock' => 0])->save();
        $healthy = $this->product->replicate();
        $healthy->fill(['name' => 'Healthy', 'sku' => 'HEALTHY', 'current_stock' => 25])->save();
        $archived = $this->product->replicate();
        $archived->fill(['name' => 'Inactive', 'sku' => 'INACTIVE', 'current_stock' => 0, 'is_active' => false])->save();

        $this->get(route('dashboard'))->assertOk()->assertSee(route('inventory.index', ['stock_status' => 'restock']).'#stock-summary');
        $restock = $this->get(route('inventory.index', ['stock_status' => 'restock']))->assertOk()
            ->assertViewHas('lowStockCount', 2)->assertViewHas('outOfStockCount', 1)
            ->assertSee('data-inventory-stock-in="'.$out->id.'"', false)->viewData('stockSummary');
        $this->assertSame([$out->id, $this->product->id], $restock->pluck('id')->values()->all());
        $empty = $this->get(route('inventory.index', ['stock_status' => 'out']))->assertOk()->viewData('stockSummary');
        $this->assertSame([$out->id], $empty->pluck('id')->values()->all());

        $this->actingAs(User::where('email', 'kasir@warbun.local')->firstOrFail())
            ->get(route('inventory.index', ['stock_status' => 'restock']))->assertOk()
            ->assertDontSee('data-inventory-stock-in', false);
    }

    public function test_dashboard_sales_trend_uses_exact_daily_totals_and_respects_report_access(): void
    {
        $sale = $this->sale();
        $sale->created_at = today()->subDay()->addHours(12);
        $sale->save();
        app(RefundService::class)->process($sale, [['product_id' => $this->product->id, 'quantity' => 1]], 'return', (string) Str::uuid());

        $dashboard = $this->get(route('dashboard'))->assertOk()->assertViewHas('chartHasNegativeDays', true);
        $this->assertSame('-3500.25', $dashboard->viewData('stats')['sales_today']);
        $this->assertSame(['0.00', '0.00', '0.00', '0.00', '0.00', '7000.50', '-3500.25'], $dashboard->viewData('dailySales')->pluck('total')->all());
        $this->assertSame(700050, $dashboard->viewData('chartScale'));

        $cashier = User::where('email', 'kasir@warbun.local')->firstOrFail();
        $this->actingAs($cashier)->get(route('dashboard'))->assertOk()
            ->assertViewHas('dailySales', fn ($days) => $days->isEmpty())->assertDontSee('id="dashboard-sales-trend"', false);
    }

    public function test_workspace_form_redirect_preserves_flash_and_the_destination_fragment(): void
    {
        $headers = ['Accept' => 'text/html', 'X-Requested-With' => 'XMLHttpRequest', 'X-Warbun-Workspace' => '1'];
        $this->from(route('opnames.index'))->post(route('opnames.store'), [
            'reason' => 'Workspace count', 'items' => [['product_id' => $this->product->id, 'physical_stock' => 17]],
        ], $headers)->assertNoContent()->assertHeader('X-Warbun-Location', route('opnames.index').'#opname-history')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('stock_opnames', ['reason' => 'Workspace count']);
        $this->assertEquals(20, $this->product->fresh()->current_stock);

        $this->from(route('opnames.index'))->post(route('opnames.store'), ['reason' => 'Keep this input'], $headers)
            ->assertNoContent()->assertHeader('X-Warbun-Location', route('opnames.index'))
            ->assertSessionHasErrors('items')->assertSessionHasInput('reason', 'Keep this input');
        $this->assertDatabaseCount('stock_opnames', 1);
    }

    public function test_workspace_header_does_not_allow_direct_access_or_stock_changes(): void
    {
        $customer = $this->customer();
        $headers = ['Accept' => 'text/html', 'X-Requested-With' => 'XMLHttpRequest', 'X-Warbun-Workspace' => '1'];
        $this->actingAs($customer->user)->get(route('inventory.index'), $headers)->assertForbidden();
        $this->post(route('inventory.stock-in'), ['product_id' => $this->product->id, 'quantity' => 5, 'reason' => 'Restock'], $headers)->assertForbidden();
        $this->assertEquals(20, $this->product->fresh()->current_stock);
    }

    public function test_workspace_guest_redirect_retains_the_intended_page(): void
    {
        auth()->forgetGuards();
        $this->get(route('dashboard'), ['Accept' => 'text/html', 'X-Requested-With' => 'XMLHttpRequest', 'X-Warbun-Workspace' => '1'])
            ->assertNoContent()
            ->assertHeader('X-Warbun-Location', route('login'))
            ->assertSessionHas('url.intended', route('dashboard'));
    }

    private function customer(): Customer
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        return Customer::create(['user_id' => $user->id, 'name' => $user->name, 'phone' => '0800'.Str::random(10), 'email' => $user->email, 'is_active' => true, 'can_use_debt' => true, 'credit_limit' => '100000', 'debt_status' => 'eligible']);
    }

    public function test_easy_debt_list_shows_open_balances_and_can_find_a_formatted_phone(): void
    {
        $overdue = $this->customer();
        $overdue->update(['name' => 'Ibu Rina', 'phone' => '0812-3456-7890']);
        $later = $this->customer();
        $paid = $this->customer();
        app(DebtService::class)->debit($overdue->id, 1000000, 'Test overdue', null, today()->subDay()->toDateString());
        app(DebtService::class)->debit($later->id, 2000000, 'Test open', null, today()->addWeek()->toDateString());

        $ledger = $this->get(route('debt.collect'))->assertOk()->viewData('customers');
        $this->assertSame([$overdue->id, $later->id], $ledger->pluck('id')->all());
        $this->get(route('debt.collect', ['q' => '0812 3456 7890']))->assertOk()
            ->assertViewHas('customers', fn ($list) => $list->pluck('id')->all() === [$overdue->id]);
        $this->get(route('debt.collect', ['q' => 'Rina']))->assertOk()->assertSee('Ibu Rina');
        $this->get(route('debt.collect.customer', $paid))->assertRedirect(route('debt.collect'));
        $this->get(route('debt.collect.customer', $overdue))->assertOk()->assertViewHas('canTakeCash', false);

        $staff = User::factory()->create();
        $staff->givePermissionTo('dashboard.view');
        $this->actingAs($staff)->get(route('dashboard'))->assertOk()->assertDontSee(route('debt.collect'));
        $this->get(route('debt.collect'))->assertForbidden();
        $this->get(route('debt.collect.customer', $overdue))->assertForbidden();
    }

    public function test_easy_debt_payment_displays_the_saved_balance_and_rejects_stale_counts(): void
    {
        $customer = $this->customer();
        app(DebtService::class)->debit($customer->id, 2000025, 'Test debt');
        $cashier = User::where('email', 'kasir@warbun.local')->firstOrFail();
        $this->actingAs($cashier);
        $payload = [
            'debt_form' => 'collect', 'customer_id' => $customer->id, 'expected_outstanding' => '20000.25',
            'request_key' => (string) Str::uuid(), 'amount' => '5000', 'payment_method' => 'transfer',
        ];
        $paymentPage = route('debt.collect.customer', $customer);
        $this->from($paymentPage)->post(route('debt.payment'), array_replace($payload, ['payment_method' => 'cash']))
            ->assertRedirect($paymentPage)->assertSessionHasErrors('amount');
        $this->post(route('debt.payment'), $payload)->assertRedirect(route('debt.collect'))
            ->assertSessionHas('collected_debt', ['customer' => $customer->name, 'amount' => '5000.00', 'remaining' => '15000.25']);
        $this->post(route('debt.payment'), $payload)->assertRedirect(route('debt.collect'));
        $this->assertDatabaseCount('payments', 1);

        $payload['request_key'] = (string) Str::uuid();
        $this->from($paymentPage)->post(route('debt.payment'), $payload)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 1);
        $this->post(route('debt.payment'), array_replace($payload, ['expected_outstanding' => '15000.25', 'amount' => '15000.25']))
            ->assertRedirect(route('debt.collect'))->assertSessionHas('collected_debt.remaining', '0.00');
        $this->assertSame('0.00', $customer->fresh()->outstanding_balance);
    }

    private function sale(array $overrides = []): Sale
    {
        if (! CashierShift::where('active_user_id', auth()->id())->exists()) {
            app(ShiftService::class)->open('10000');
        }

        return app(SaleService::class)->process(array_replace(['request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 2]], 'payment_method' => 'cash', 'paid_amount' => '10000', 'discount' => 0], $overrides));
    }

    private function invalid(callable $call): void
    {
        try {
            $call();
            $this->fail('Expected validation rejection');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }

    public function test_exact_money_and_cash_sale_reconcile(): void
    {
        $this->assertSame(1001, Money::cents('10.01'));
        $this->assertSame('10.01', Money::decimal(1001));
        $sale = $this->sale();
        $this->assertSame('7000.50', $sale->total);
        $this->assertSame('2999.50', $sale->change_amount);
        $this->assertEquals(18, $this->product->fresh()->current_stock);
        $this->assertSame('7000.50', $sale->payments()->first()->amount);
        $this->assertDatabaseHas('inventory_transactions', ['source_type' => 'sale', 'source_id' => $sale->id, 'quantity' => -2]);
        $shift = app(ShiftService::class)->close('17000.50');
        $this->assertSame('0.00', $shift->cash_variance);
    }

    public function test_pos_distinguishes_payment_shortfall_and_credit_validation_errors(): void
    {
        app(ShiftService::class)->open('0');
        $payload = [
            'request_key' => (string) Str::uuid(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'payment_method' => 'cash',
            'paid_amount' => '6000.00',
        ];

        $this->postJson(route('pos.process-sale'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.paid_amount.0', 'Pembayaran kurang Rp 1.000,50.');
        $this->postJson(route('pos.process-sale'), array_replace($payload, ['payment_method' => 'debt']))
            ->assertUnprocessable()->assertJsonValidationErrors('customer_id');
        $this->postJson(route('pos.process-sale'), array_replace($payload, [
            'payment_method' => 'debt', 'paid_amount' => '7000.50', 'customer_id' => $this->customer()->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('paid_amount');
        $this->postJson(route('pos.process-sale'), array_replace($payload, ['discount' => '7000.50']))
            ->assertUnprocessable()->assertJsonValidationErrors('discount');

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(20, $this->product->fresh()->current_stock);

        $this->postJson(route('pos.process-sale'), array_replace($payload, ['paid_amount' => '7000.50']))->assertOk();
        $this->assertSame('0.00', Sale::sole()->change_amount);
    }

    public function test_sale_retry_does_not_double_charge_or_reduce_stock(): void
    {
        $key = (string) Str::uuid();
        $first = $this->sale(['request_key' => $key]);
        $second = $this->sale(['request_key' => $key]);
        $this->assertSame($first->id, $second->id);
        $this->assertEquals(18, $this->product->fresh()->current_stock);
        $this->assertEquals(1, Payment::count());
    }

    public function test_duplicate_lines_cannot_oversell_and_transaction_rolls_back(): void
    {
        $this->invalid(fn () => $this->sale(['items' => [['product_id' => $this->product->id, 'quantity' => 11], ['product_id' => $this->product->id, 'quantity' => 11]], 'paid_amount' => '999999']));
        $this->assertEquals(20, $this->product->fresh()->current_stock);
        $this->assertEquals(0, Sale::count());
    }

    public function test_cashier_cannot_override_price_or_discount(): void
    {
        $this->actingAs(User::where('email', 'kasir@warbun.local')->first());
        $this->invalid(fn () => $this->sale(['items' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => '1']]]));
        $this->invalid(fn () => $this->sale(['discount' => '1']));
        $this->assertEquals(0, Sale::count());
    }

    public function test_anonymous_or_unregistered_debt_rolls_back(): void
    {
        $this->invalid(fn () => $this->sale(['payment_method' => 'debt', 'paid_amount' => '0']));
        $anon = Customer::create(['name' => 'Anonymous', 'can_use_debt' => true, 'credit_limit' => 100000]);
        $this->invalid(fn () => $this->sale(['payment_method' => 'debt', 'paid_amount' => '0', 'customer_id' => $anon->id]));
        $this->assertEquals(20, $this->product->fresh()->current_stock);
        $this->assertEquals(0, Sale::count());
    }

    public function test_existing_customer_can_create_a_login_and_enable_credit_without_losing_history(): void
    {
        $customer = Customer::create([
            'name' => 'Walk-in with history', 'email' => 'legacy@example.com', 'phone' => '081234560987',
            'debt_status' => 'restricted',
        ]);
        $cashSale = $this->sale(['customer_id' => $customer->id]);
        $update = ['name' => $customer->name, 'email' => $customer->email, 'is_active' => 1, 'can_use_debt' => 1, 'credit_limit' => '25000'];
        $url = route('customers.update', $customer);

        $this->put($url, $update)->assertSessionHasErrors('user_id');
        $credentials = ['create_account' => 1, 'password' => 'qa-customer-password', 'password_confirmation' => 'different'];
        $this->put($url, $update + $credentials)->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        $this->assertDatabaseMissing('users', ['email' => $customer->email]);

        $credentials['password_confirmation'] = $credentials['password'];
        $this->put($url, $update + $credentials + ['role' => 'owner'])->assertRedirect(route('customers.index'));
        $customer->refresh();
        $this->assertSame('eligible', $customer->debt_status);
        $this->assertSame(['customer'], $customer->user->getRoleNames()->all());
        $this->assertTrue(Hash::check($credentials['password'], $customer->user->password));
        $this->assertSame('25000.00', $customer->debtAccount->credit_limit);
        $this->assertTrue($customer->sales()->whereKey($cashSale->id)->exists());

        $this->put($url, $update + $credentials)->assertSessionHasErrors('email');
        $this->put($url, array_replace($update, ['email' => 'second@example.com']) + $credentials)->assertSessionHasErrors('create_account');
        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
        $creditSale = $this->sale(['customer_id' => $customer->id, 'payment_method' => 'debt', 'paid_amount' => '0']);
        $this->assertSame('7000.50', $creditSale->debt_amount);
        $this->assertSame($customer->id, $creditSale->customer_id);
    }

    public function test_customer_account_creation_rejects_a_taken_email_and_requires_customer_create_permission(): void
    {
        $customer = Customer::create(['name' => 'Existing customer']);
        $url = route('customers.update', $customer);
        $update = [
            'name' => $customer->name, 'email' => $this->owner->email, 'is_active' => 1,
            'create_account' => 1, 'password' => 'qa-customer-password', 'password_confirmation' => 'qa-customer-password',
        ];
        $this->put($url, $update)->assertSessionHasErrors('email');
        $this->assertNull($customer->fresh()->user_id);

        $editor = User::factory()->create();
        $editor->givePermissionTo('customers.update');
        $this->actingAs($editor)->put($url, array_replace($update, ['email' => 'unclaimed@example.com']))->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'unclaimed@example.com']);
    }

    public function test_customer_credit_checkbox_approves_restricted_credit_and_preserves_holds(): void
    {
        $customer = $this->customer();
        $update = ['name' => $customer->name, 'is_active' => 1, 'can_use_debt' => 1, 'credit_limit' => '50000'];
        $url = route('customers.update', $customer);
        foreach (['restricted' => 'eligible', 'suspended' => 'suspended', 'blocked' => 'blocked'] as $before => $after) {
            $customer->update(['can_use_debt' => false, 'debt_status' => $before]);
            $this->put($url, $update)->assertRedirect(route('customers.index'));
            $this->assertSame($after, $customer->fresh()->debt_status);
        }
    }

    public function test_credit_limit_is_enforced_inside_sale_transaction(): void
    {
        $c = $this->customer();
        $c->update(['credit_limit' => 100]);
        $this->invalid(fn () => $this->sale(['payment_method' => 'debt', 'paid_amount' => '0', 'customer_id' => $c->id]));
        $this->assertEquals(0, DebtTransaction::count());
        $this->assertEquals(20, $this->product->fresh()->current_stock);
    }

    public function test_partial_and_full_debt_payments_allocate_and_update_sale(): void
    {
        $c = $this->customer();
        $sale = $this->sale(['payment_method' => 'debt', 'paid_amount' => '0', 'customer_id' => $c->id]);
        $entry = DebtTransaction::first();
        $entry->update(['due_date' => today()->subDay()]);
        $p = app(PaymentService::class)->receive(['request_key' => (string) Str::uuid(), 'sale_id' => $sale->id, 'amount' => '2000', 'method' => 'cash']);
        $this->assertSame('5000.50', $entry->fresh()->remaining_amount);
        $this->assertTrue($entry->fresh()->isOverdue());
        app(PaymentService::class)->receive(['request_key' => (string) Str::uuid(), 'sale_id' => $sale->id, 'amount' => '5000.50', 'method' => 'transfer']);
        $this->assertSame('0.00', $c->fresh()->outstanding_balance);
        $this->assertSame('0.00', $sale->fresh()->debt_amount);
        $this->assertSame('7000.50', $sale->fresh()->paid_amount);
        $this->assertFalse($entry->fresh()->isOverdue());
        $this->assertEquals(2, \DB::table('debt_allocations')->count());
    }

    public function test_overpayment_is_rejected_without_payment_or_ledger_write(): void
    {
        $c = $this->customer();
        $sale = $this->sale(['payment_method' => 'debt', 'paid_amount' => 0, 'customer_id' => $c->id]);
        $this->invalid(fn () => app(PaymentService::class)->receive(['request_key' => (string) Str::uuid(), 'sale_id' => $sale->id, 'amount' => 8000, 'method' => 'cash']));
        $this->assertEquals(0, Payment::count());
        $this->assertEquals(1, DebtTransaction::count());
    }

    public function test_due_today_is_not_overdue(): void
    {
        $c = $this->customer();
        $entry = app(DebtService::class)->debit($c->id, 100, 'purchase', null, today()->toDateString());
        $this->assertFalse($entry->isOverdue());
    }

    public function test_stock_out_cannot_go_negative(): void
    {
        $this->invalid(fn () => app(StockService::class)->change($this->product->id, -21, 'damage'));
        $this->assertEquals(20, $this->product->fresh()->current_stock);
    }

    public function test_double_shift_open_is_rejected(): void
    {
        app(ShiftService::class)->open('0');
        $this->invalid(fn () => app(ShiftService::class)->open('0'));
        $this->assertEquals(1, CashierShift::count());
    }

    public function test_debt_refund_reverses_ledger_and_restores_stock_once(): void
    {
        $c = $this->customer();
        $sale = $this->sale(['payment_method' => 'debt', 'paid_amount' => 0, 'customer_id' => $c->id]);
        $key = (string) Str::uuid();
        $r = app(RefundService::class)->all($sale, 'return', $key);
        $again = app(RefundService::class)->all($sale, 'return', $key);
        $this->assertSame($r->id, $again->id);
        $this->assertSame('0.00', $c->fresh()->outstanding_balance);
        $this->assertEquals(20, $this->product->fresh()->current_stock);
        $this->assertDatabaseHas('debt_transactions', ['type' => 'reversal']);
        $this->assertSame('refunded', $sale->fresh()->status);
    }

    public function test_partial_refund_quantity_and_cash_reconcile(): void
    {
        $sale = $this->sale();
        app(RefundService::class)->process($sale, [['product_id' => $this->product->id, 'quantity' => 1]], 'return', (string) Str::uuid());
        $this->assertEquals(19, $this->product->fresh()->current_stock);
        $this->invalid(fn () => app(RefundService::class)->process($sale, [['product_id' => $this->product->id, 'quantity' => 2]], 'return', (string) Str::uuid()));
        $shift = app(ShiftService::class)->close('13500.25');
        $this->assertSame('0.00', $shift->cash_variance);
    }

    public function test_opname_records_difference_once_and_rejects_stale_counts(): void
    {
        $s = app(OpnameService::class);
        $o = $s->create(['reason' => 'count', 'items' => [['product_id' => $this->product->id, 'physical_stock' => 18]]]);
        $s->approve($o);
        $s->approve($o);
        $this->assertEquals(18, $this->product->fresh()->current_stock);
        $this->assertEquals(1, InventoryTransaction::where('source_type', 'opname')->count());
        $stale = $s->create(['reason' => 'count', 'items' => [['product_id' => $this->product->id, 'physical_stock' => 15]]]);
        app(StockService::class)->change($this->product->id, 1, 'restock');
        $this->invalid(fn () => $s->approve($stale));
        $this->assertEquals(19, $this->product->fresh()->current_stock);
    }

    public function test_stock_count_submits_only_counted_products_and_accepts_zero(): void
    {
        $uncounted = $this->product->replicate();
        $uncounted->sku = 'UNCOUNTED';
        $uncounted->save();
        $empty = ['product_id' => $uncounted->id, 'physical_stock' => ''];

        $this->from(route('opnames.index'))
            ->post(route('opnames.store'), ['reason' => 'Shelf count', 'items' => [$empty]])
            ->assertSessionHasErrors('items');
        $this->assertDatabaseCount('stock_opnames', 0);

        $this->post(route('opnames.store'), [
            'reason' => 'Shelf count',
            'items' => [$uncounted->id => $empty, $this->product->id => ['product_id' => $this->product->id, 'physical_stock' => '0']],
        ])->assertRedirect(route('opnames.index').'#opname-history');
        $this->assertDatabaseCount('stock_opname_items', 1);
        $this->assertDatabaseHas('stock_opname_items', ['product_id' => $this->product->id, 'expected_stock' => 20, 'physical_stock' => 0]);
        $this->assertEquals(20, $this->product->fresh()->current_stock);
    }

    public function test_customer_order_reserves_stock_and_enforces_ownership(): void
    {
        $c = $this->customer();
        $this->actingAs($c->user);
        $key = (string) Str::uuid();
        $data = ['request_key' => $key, 'items' => [['product_id' => $this->product->id, 'quantity' => 1]], 'delivery_type' => 'pickup', 'payment_method' => 'transfer'];
        $order = app(OrderService::class)->checkout($data);
        $again = app(OrderService::class)->checkout($data);
        $this->assertSame($order->id, $again->id);
        $this->assertEquals(19, $this->product->fresh()->current_stock);
        $this->assertSame('pending', $order->payments()->first()->status);
        $this->actingAs($this->customer()->user);
        $this->get(route('customer.order.success', $order))->assertForbidden();
    }

    public function test_order_cancellation_restores_reserved_stock_and_invalid_transition_fails(): void
    {
        $c = $this->customer();
        $this->actingAs($c->user);
        $o = app(OrderService::class)->checkout(['request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 1]], 'delivery_type' => 'pickup']);
        $this->actingAs($this->owner);
        $this->invalid(fn () => app(OrderService::class)->transition($o, 'completed'));
        app(OrderService::class)->transition($o, 'cancelled');
        $this->assertEquals(20, $this->product->fresh()->current_stock);
        $this->invalid(fn () => app(OrderService::class)->transition($o, 'confirmed'));
    }

    public function test_order_paid_confirmation_and_completion_requires_valid_flow(): void
    {
        $c = $this->customer();
        $this->actingAs($c->user);
        $o = app(OrderService::class)->checkout(['request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 1]], 'delivery_type' => 'pickup']);
        $this->actingAs($this->owner);
        app(PaymentService::class)->confirm($o->payments()->first());
        $this->assertSame('paid', $o->fresh()->payment_status);
        $this->invalid(fn () => app(OrderService::class)->transition($o, 'cancelled'));
        foreach (['confirmed', 'preparing', 'ready', 'completed'] as $status) {
            $o = app(OrderService::class)->transition($o, $status);
        }
        $this->assertSame('completed', $o->status);
    }

    public function test_customer_and_cashier_cannot_access_sensitive_actions(): void
    {
        $this->actingAs($this->customer()->user);
        $this->get('/products')->assertForbidden();
        $this->get('/debt')->assertForbidden();
        $this->actingAs(User::where('email', 'kasir@warbun.local')->first());
        $this->get('/settings')->assertForbidden();
        $this->get('/users')->assertForbidden();
        $this->post('/inventory/adjust', [])->assertForbidden();
        $this->post('/refunds', [])->assertForbidden();
    }

    public function test_locale_switch_persists_and_invalid_locale_is_rejected(): void
    {
        $this->post('/locale', ['locale' => 'en'])->assertRedirect();
        $this->assertSame('en', $this->owner->fresh()->locale);
        $this->assertSame('en', session('locale'));
        $this->post('/locale', ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }

    public function test_signed_webhook_rejects_tampering_and_replays_safely(): void
    {
        $c = $this->customer();
        $this->actingAs($c->user);
        $o = app(OrderService::class)->checkout(['request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 1]], 'delivery_type' => 'pickup']);
        $payment = $o->payments()->first();
        $payment->update(['method' => 'online']);
        config(['payments.gateway' => 'signed-webhook', 'payments.webhook_secret' => str_repeat('s', 32)]);
        $payload = ['payment_number' => $payment->payment_number, 'amount' => $payment->amount, 'status' => 'paid', 'reference' => 'gateway-001'];
        $json = json_encode($payload);
        $stamp = (string) time();
        $this->call('POST', '/payments/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYMENT_TIMESTAMP' => $stamp, 'HTTP_X_PAYMENT_SIGNATURE' => 'bad'], $json)->assertUnauthorized();
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYMENT_TIMESTAMP' => $stamp, 'HTTP_X_PAYMENT_SIGNATURE' => hash_hmac('sha256', $stamp.'.'.$json, str_repeat('s', 32))];
        $this->call('POST', '/payments/webhook', [], [], [], $headers, $json)->assertOk();
        $this->call('POST', '/payments/webhook', [], [], [], $headers, $json)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $o->fresh()->payment_status);
    }

    public function test_partial_order_payments_are_bounded_and_refund_preserves_receipt_methods(): void
    {
        $c = $this->customer();
        $this->actingAs($c->user);
        $o = app(OrderService::class)->checkout(['request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 2]], 'delivery_type' => 'pickup']);
        $this->actingAs($this->owner);
        app(ShiftService::class)->open('10000');
        $data = ['request_key' => (string) Str::uuid(), 'amount' => '2000', 'method' => 'cash'];
        $p = app(PaymentService::class)->forOrder($o, $data);
        $again = app(PaymentService::class)->forOrder($o, $data);
        $this->assertSame($p->id, $again->id);
        $this->assertSame('partial', $o->fresh()->payment_status);
        $this->invalid(fn () => app(PaymentService::class)->forOrder($o, ['request_key' => (string) Str::uuid(), 'amount' => '5001', 'method' => 'transfer']));
        app(PaymentService::class)->forOrder($o, ['request_key' => (string) Str::uuid(), 'amount' => '5000.50', 'method' => 'transfer']);
        $this->assertSame('paid', $o->fresh()->payment_status);
        app(OrderService::class)->transition($o, 'confirmed');
        $r = app(RefundService::class)->all($o, 'return', (string) Str::uuid());
        $this->assertSame('7000.50', $r->paid_amount);
        $this->assertSame('2000.00', $r->cash_amount);
        $this->assertEquals(2, \DB::table('refund_payments')->count());
        $this->assertSame('0.00', app(ShiftService::class)->close('10000')->cash_variance);
    }

    public function test_account_fifo_repayments_can_be_refunded_without_using_other_sales_receipts(): void
    {
        $c = $this->customer();
        $a = $this->sale(['payment_method' => 'debt', 'paid_amount' => 0, 'customer_id' => $c->id]);
        $b = $this->sale(['payment_method' => 'debt', 'paid_amount' => 0, 'customer_id' => $c->id]);
        app(PaymentService::class)->receive(['request_key' => (string) Str::uuid(), 'customer_id' => $c->id, 'amount' => '14001', 'method' => 'cash']);
        $r = app(RefundService::class)->all($a, 'first return', (string) Str::uuid());
        $this->assertSame('7000.50', $r->cash_amount);
        $r2 = app(RefundService::class)->all($b, 'second return', (string) Str::uuid());
        $this->assertSame('7000.50', $r2->cash_amount);
        $this->assertSame('0.00', $c->fresh()->outstanding_balance);
        $this->assertSame('0.00', app(ShiftService::class)->close('10000')->cash_variance);
    }

    public function test_discount_refund_rounding_and_sales_report_are_exact(): void
    {
        $sale = $this->sale(['discount' => '0.01']);
        $first = app(RefundService::class)->process($sale, [['product_id' => $this->product->id, 'quantity' => 1]], 'partial', (string) Str::uuid());
        $second = app(RefundService::class)->process($sale, [['product_id' => $this->product->id, 'quantity' => 1]], 'final', (string) Str::uuid());
        $this->assertSame(700049, Money::cents($first->amount) + Money::cents($second->amount));
        $report = app(ReportingService::class)->sales(today(), today()->endOfDay());
        $this->assertSame('7000.50', $report['grossSales']);
        $this->assertSame('0.01', $report['totalDiscounts']);
        $this->assertSame('7000.49', $report['refundTotal']);
        $this->assertSame('0.00', $report['totalSales']);
    }

    public function test_write_off_updates_sale_balance_without_claiming_cash_received(): void
    {
        $c = $this->customer();
        $sale = $this->sale(['payment_method' => 'debt', 'paid_amount' => 0, 'customer_id' => $c->id]);
        app(DebtService::class)->credit($c->id, 700050, 'uncollectible', 'write_off');
        $this->assertSame('0.00', $sale->fresh()->debt_amount);
        $this->assertSame('0.00', $sale->fresh()->paid_amount);
        $this->assertSame('0.00', $c->fresh()->outstanding_balance);
        $this->assertEquals(0, Payment::count());
    }

    public function test_money_formats_fractions_and_allocates_large_amounts_without_float(): void
    {
        app()->setLocale('id');
        $this->assertSame('Rp 3.500,25', Money::format('3500.25'));
        app()->setLocale('en');
        $this->assertSame('-Rp 3,500.25', Money::format('-3500.25'));
        $this->assertSame(33333333333333, Money::proportion(99999999999999, 1, 3));
        $this->invalid(fn () => Money::multiply(99999999999999, 2));
    }

    public function test_demo_seeder_is_idempotent_even_with_preexisting_master_ids(): void
    {
        $this->seed(DemoOperationsSeeder::class);
        $count = [Sale::count(), Order::count(), Payment::count(), InventoryTransaction::count()];
        $this->seed(DemoOperationsSeeder::class);
        $this->assertSame($count, [Sale::count(), Order::count(), Payment::count(), InventoryTransaction::count()]);
        $p = Product::where('sku', 'IND-001')->first();
        $this->assertSame('makanan', $p->category->slug);
    }

    public function test_deleting_account_with_financial_history_deactivates_and_preserves_records(): void
    {
        $sale = $this->sale();
        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'is_active' => false]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id]);
        $this->actingAs($this->owner->fresh());
        $this->get('/dashboard')->assertForbidden();
    }

    public function test_phone_login_and_disabled_login_are_checked_before_authentication(): void
    {
        $c = $this->customer();
        $c->user->update(['password' => 'password']);
        auth()->logout();
        $this->post('/login', ['email' => $c->phone, 'password' => 'password'])->assertRedirect('/my-orders');
        $this->assertAuthenticatedAs($c->user);
        auth()->logout();
        $c->user->update(['is_active' => false]);
        $this->post('/login', ['email' => $c->phone, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_delegated_staff_management_cannot_escalate_to_owner_or_disable_without_permission(): void
    {
        $u = User::factory()->create();
        $u->givePermissionTo(['users.create', 'users.update', 'permissions.assign']);
        $this->actingAs($u);
        $this->get(route('users.create'))
            ->assertOk()
            ->assertSee('value="customer"', false)
            ->assertDontSee('value="owner"', false);
        $this->get(route('users.edit', $this->owner))->assertForbidden();
        $this->post('/users', ['name' => 'Escalation', 'email' => 'escalation@example.com', 'password' => 'long-password', 'role' => 'owner'])->assertForbidden();
        $target = User::factory()->create();
        $target->assignRole('customer');
        $this->get(route('users.edit', $target))->assertOk()->assertSee($target->email);
        $this->put('/users/'.$target->id, ['role' => 'customer', 'is_active' => false])->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_active' => true]);
    }

    public function test_full_refund_after_partial_return_only_returns_remaining_items(): void
    {
        $sale = $this->sale();
        app(RefundService::class)->process($sale, [['product_id' => $this->product->id, 'quantity' => 1]], 'partial', (string) Str::uuid());
        $r = app(RefundService::class)->all($sale, 'remaining', (string) Str::uuid());
        $this->assertSame('3500.25', $r->amount);
        $this->assertEquals(20, $this->product->fresh()->current_stock);
        $this->assertSame('refunded', $sale->fresh()->status);
    }

    public function test_signed_failed_payment_and_invalid_amount_do_not_reduce_stock_twice(): void
    {
        $c = $this->customer();
        $this->actingAs($c->user);
        $o = app(OrderService::class)->checkout(['request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 1]], 'delivery_type' => 'pickup']);
        $payment = $o->payments()->first();
        $payment->update(['method' => 'online']);
        $secret = str_repeat('s', 32);
        config(['payments.gateway' => 'signed-webhook', 'payments.webhook_secret' => $secret]);
        $send = function ($amount, $status, $stamp) use ($payment, $secret) {
            $json = json_encode(['payment_number' => $payment->payment_number, 'amount' => $amount, 'status' => $status, 'reference' => 'gateway-failed']);

            return $this->call('POST', '/payments/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYMENT_TIMESTAMP' => (string) $stamp, 'HTTP_X_PAYMENT_SIGNATURE' => hash_hmac('sha256', $stamp.'.'.$json, $secret)], $json);
        };
        $send('1', 'paid', time())->assertUnprocessable();
        $this->assertSame('pending', $payment->fresh()->status);
        $send($payment->amount, 'failed', time() - 1000)->assertUnauthorized();
        $send($payment->amount, 'failed', time())->assertOk();
        $send($payment->amount, 'failed', time())->assertOk();
        $this->assertSame('failed', $o->fresh()->payment_status);
        $this->assertEquals(19, $this->product->fresh()->current_stock);
        $this->actingAs($this->owner);
        app(OrderService::class)->transition($o, 'cancelled');
        $this->assertEquals(20, $this->product->fresh()->current_stock);
    }

    public function test_archived_product_remains_on_receipt_and_can_be_returned(): void
    {
        $sale = $this->sale();
        $this->delete('/products/'.$this->product->id)->assertRedirect();
        $this->get('/pos/receipt/'.$sale->id)->assertOk()->assertSee('Rice');
        app(RefundService::class)->all($sale, 'archived item return', (string) Str::uuid());
        $this->assertEquals(20, Product::withTrashed()->find($this->product->id)->current_stock);
        $this->get('/shop/'.$this->product->id)->assertNotFound();
    }

    public function test_product_update_cannot_silently_change_stock_or_round_price(): void
    {
        $data = $this->product->only(['name', 'sku', 'category_id', 'product_type_id', 'unit_id', 'cost_price', 'selling_price', 'minimum_stock']);
        $this->put('/products/'.$this->product->id, $data + ['current_stock' => 99])->assertSessionHasErrors('current_stock');
        $data['selling_price'] = '1000.001';
        $this->put('/products/'.$this->product->id, $data)->assertSessionHasErrors('selling_price');
        $this->assertEquals(20, $this->product->fresh()->current_stock);
    }

    public function test_reports_include_paid_confirmed_online_orders_and_debt_aging(): void
    {
        $c = $this->customer();
        $this->actingAs($c->user);
        $o = app(OrderService::class)->checkout(['request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 1]], 'delivery_type' => 'pickup']);
        $this->actingAs($this->owner);
        app(PaymentService::class)->confirm($o->payments()->first());
        app(OrderService::class)->transition($o, 'confirmed');
        $report = app(ReportingService::class)->sales(today(), today()->endOfDay());
        $this->assertSame('3500.25', $report['totalSales']);
        app(DebtService::class)->debit($c->id, 100, 'aging', null, today()->subDays(40)->toDateString());
        $this->get('/reports/debt')->assertOk()->assertViewHas('aging', fn ($aging) => $aging['31–60 days overdue'] === 100);
    }

    public function test_profile_updates_registered_identity_without_changing_credit_fields(): void
    {
        $c = $this->customer();
        $this->actingAs($c->user);
        $this->patch('/profile', ['name' => 'Updated customer', 'email' => 'updated@example.com', 'phone' => '080098765432', 'address' => 'Bandung', 'credit_limit' => 999999])->assertRedirect('/profile');
        $this->assertSame('Updated customer', $c->fresh()->name);
        $this->assertSame('updated@example.com', $c->fresh()->email);
        $this->assertSame('080098765432', $c->fresh()->phone);
        $this->assertSame('100000.00', $c->fresh()->credit_limit);
    }

    public function test_cashier_shift_history_is_limited_to_own_shifts(): void
    {
        app(ShiftService::class)->open('12345');
        $other = User::where('email', 'kasir@warbun.local')->first();
        $this->actingAs($other);
        app(ShiftService::class)->open('42');
        $this->get('/shifts')->assertOk()->assertViewHas('shifts', fn ($shifts) => $shifts->count() === 1 && $shifts->first()->user_id === $other->id);
    }

    public function test_shift_close_reviews_cash_and_refunds_then_records_a_note_once(): void
    {
        $this->withSession(['locale' => 'id']);
        $sale = $this->sale();
        $this->sale(['payment_method' => 'transfer']);
        app(RefundService::class)->process($sale, [['product_id' => $this->product->id, 'quantity' => 1]], 'return', (string) Str::uuid());
        $shift = CashierShift::findOrFail($sale->cashier_shift_id);
        $cash = ['shift_id' => $shift->id, 'closing_cash' => '13500.00'];
        $preview = $this->postJson(route('pos.close-shift.preview'), $cash)->assertOk();
        $this->assertStringContainsString('Rp 7.000,50', $preview->json('html'));
        $this->assertStringContainsString('-Rp 3.500,25', $preview->json('html'));
        $this->assertStringContainsString('Rp 13.500,25', $preview->json('html'));
        $this->assertStringContainsString('Kas kurang', $preview->json('html'));
        $this->assertTrue($shift->fresh()->isActive());

        $confirm = $cash + ['shift_review' => session('pos_shift_review.token'), 'shift_notes' => 'Recounted <drawer>'];
        $this->postJson(route('pos.close-shift'), $confirm)->assertOk()->assertJsonPath('redirect', route('pos.index'));
        $this->assertDatabaseHas('cashier_shifts', [
            'id' => $shift->id, 'status' => 'closed', 'expected_cash' => '13500.25', 'closing_cash' => '13500.00',
            'cash_variance' => '-0.25', 'notes' => 'Recounted <drawer>',
        ]);
        $this->get('/shifts?table_search=Recounted')->assertOk()->assertSee('Recounted <drawer>')->assertSee('-Rp 0,25');

        $next = app(ShiftService::class)->open('0');
        $this->postJson(route('pos.close-shift'), $confirm)->assertUnprocessable()->assertJsonValidationErrors('shift_review');
        $this->assertTrue($next->fresh()->isActive());
        $this->assertDatabaseCount('cashier_shifts', 2);
        $this->assertSame(1, AuditLog::where('action', 'shift.closed')->count());
    }

    public function test_shift_close_rejects_a_changed_count_or_cash_summary_and_can_be_reviewed_again(): void
    {
        $shift = app(ShiftService::class)->open('10000');
        $cash = ['shift_id' => $shift->id, 'closing_cash' => '10000'];
        $this->postJson(route('pos.close-shift'), $cash)->assertUnprocessable()->assertJsonValidationErrors('shift_review');
        $this->post(route('pos.close-shift.preview'), $cash)->assertRedirect(route('pos.index'));
        $this->get(route('pos.index'))->assertOk()->assertSee('data-pos-shift-review-title', false);
        $confirm = $cash + ['shift_review' => session('pos_shift_review.token')];
        $this->postJson(route('pos.close-shift'), array_replace($confirm, ['closing_cash' => '10001']))
            ->assertUnprocessable()->assertJsonValidationErrors('shift_review');

        $this->sale();
        $this->postJson(route('pos.close-shift'), $confirm)->assertUnprocessable()->assertJsonValidationErrors('shift_review');
        $this->assertTrue($shift->fresh()->isActive());
        $this->assertNull($shift->fresh()->cash_variance);

        $this->postJson(route('pos.close-shift.preview'), $cash)->assertOk();
        $this->postJson(route('pos.close-shift'), $confirm)->assertUnprocessable()->assertJsonValidationErrors('shift_review');
        $this->post(route('pos.close-shift'), array_replace($confirm, ['shift_review' => session('pos_shift_review.token')]))
            ->assertRedirect(route('pos.index'))->assertSessionHas('closed_shift_variance', '-7000.50');
        $this->assertNull($shift->fresh()->notes);
    }

    public function test_shift_cash_preview_is_scoped_to_the_active_cashier(): void
    {
        $shift = app(ShiftService::class)->open('10000');
        $payload = ['shift_id' => $shift->id, 'closing_cash' => '10000'];
        $this->actingAs(User::where('email', 'kasir@warbun.local')->firstOrFail());
        $this->postJson(route('pos.close-shift.preview'), $payload)->assertUnprocessable()->assertJsonValidationErrors('shift_review');
        $this->actingAs($this->customer()->user)->postJson(route('pos.close-shift.preview'), $payload)->assertForbidden();
        $this->postJson(route('pos.close-shift'), $payload)->assertForbidden();
        $this->assertTrue($shift->fresh()->isActive());
    }

    public function test_invalid_manual_payment_target_returns_validation_without_financial_writes(): void
    {
        $sale = $this->sale();
        $before = Payment::count();
        $this->post('/payments', ['request_key' => (string) Str::uuid(), 'sale_id' => $sale->id, 'amount' => '1', 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->invalid(fn () => app(PaymentService::class)->confirm($sale->payments()->first()));
        $this->assertEquals($before, Payment::count());
    }
}
