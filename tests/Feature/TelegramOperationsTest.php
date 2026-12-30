<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramDebtAlert;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\Product;
use App\Models\Sale;
use App\Models\TelegramOperationDraft;
use App\Models\User;
use App\Services\DebtService;
use App\Services\PaymentService;
use App\Services\ShiftService;
use App\Services\TelegramDebtAlerts;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TelegramOperationsTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'local_qa_webhook_secret_0123456789';

    private User $operator;

    private Customer $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
        $this->operator = User::where('email', 'owner@warbun.local')->firstOrFail();
        $cashier = User::where('email', 'kasir@warbun.local')->firstOrFail();
        $this->product = Product::where('sku', 'IND-001')->firstOrFail();
        $this->customer = Customer::create([
            'name' => 'Private QA customer', 'phone' => '089100001111', 'user_id' => User::factory()->create()->id,
            'can_use_debt' => true, 'debt_status' => 'eligible', 'credit_limit' => 100000,
        ]);
        config([
            'app.url' => 'https://warbun.example.test',
            'telegram.bot_token' => '111:test_token',
            'telegram.chat_id' => '-100200300',
            'telegram.thread_id' => '77',
            'telegram.debt_thread_id' => '88',
            'telegram.pos_thread_id' => '99',
            'telegram.callback_mode' => 'webhook',
            'telegram.webhook_secret' => self::SECRET,
            'telegram.staff' => "555:{$this->operator->id},556:{$cashier->id}",
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'api.telegram.org/*/sendMessage' => Http::response(['ok' => true]),
            'api.telegram.org/*/editMessageText' => Http::response(['ok' => true]),
        ]);
    }

    public function test_pos_requires_own_confirmation_and_saves_one_sale_and_stock_movement(): void
    {
        $this->openShift();
        $stock = $this->product->current_stock;
        $this->command('/pos tunai 20000 IND-001:2', 99, 100)->assertOk();
        $this->command('/pos tunai 20000 IND-001:2', 99, 100)->assertOk();
        $draft = TelegramOperationDraft::sole();
        $this->assertDatabaseEmpty('sales');
        $this->assertSame($stock, $this->product->fresh()->current_stock);
        $this->assertStringContainsString('Kembalian Rp 13.000', $draft->preview);
        Http::assertSent(fn (Request $request) => $request['message_thread_id'] === 99
            && $request['reply_markup']['inline_keyboard'][0][0]['callback_data'] === "txn:{$draft->id}:save");

        $this->press($draft, from: 556)->assertOk()->assertJsonPath('text', 'Tombol transaksi ini hanya bisa dipakai oleh staf yang menyiapkan draft.');
        $this->press($draft, thread: 88)->assertOk()->assertJsonPath('text', 'Tombol transaksi ini hanya bisa dipakai oleh staf yang menyiapkan draft.');
        $this->assertDatabaseEmpty('sales');

        $this->press($draft)->assertOk()->assertJsonPath('method', 'answerCallbackQuery');
        $sale = Sale::sole();
        $this->press($draft)->assertOk()->assertJsonPath('text', "Tersimpan · Ref #{$sale->id}");
        $this->assertGuest();
        $this->assertDatabaseCount('sales', 1);
        $this->assertSame($stock - 2, $this->product->fresh()->current_stock);
        $this->assertSame($this->operator->id, $sale->user_id);
        $this->assertSame('7000.00', $sale->total);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.created', 'user_id' => $this->operator->id]);
    }

    public function test_pos_credit_uses_regular_customer_credit_and_post_commit_notice(): void
    {
        $this->openShift();
        Bus::fake([SendTelegramDebtAlert::class]);
        $this->command("/pos utang 0 IND-001:2 #{$this->customer->id}", 99, 101)->assertOk();
        $this->press(TelegramOperationDraft::sole())->assertOk();
        $this->assertSame('7000.00', Sale::sole()->debt_amount);
        $this->assertSame('7000.00', $this->customer->fresh()->outstanding_balance);
        Bus::assertDispatchedTimes(SendTelegramDebtAlert::class, 1);
    }

    public function test_debt_entry_installment_and_settlement_use_the_ledger_and_deduplicate_callbacks(): void
    {
        Bus::fake([SendTelegramDebtAlert::class]);
        $id = $this->customer->id;
        foreach (["/utang #{$id} 25000 Catatan khusus", "/bayarutang #{$id} 10000 transfer", '/bayarutang 089100001111 lunas qr'] as $i => $text) {
            $messageId = 110 + $i;
            $this->command($text, 88, $messageId)->assertOk();
            $draft = TelegramOperationDraft::where('message_id', $messageId)->sole();
            $this->press($draft)->assertOk();
            $this->press($draft)->assertOk();
        }
        $this->assertDatabaseCount('debt_transactions', 3);
        $this->assertSame('0.00', $this->customer->fresh()->outstanding_balance);
        $this->assertDatabaseCount('payments', 2);
        Bus::assertDispatchedTimes(SendTelegramDebtAlert::class, 3);
        (new SendTelegramDebtAlert(DebtTransaction::where('type', 'new_debt')->sole()->id))->handle(app(TelegramDebtAlerts::class));
        Http::assertSent(fn (Request $request) => ($request['message_thread_id'] ?? null) === 88
            && str_starts_with($request['text'], 'Utang baru tercatat')
            && ! str_contains($request['text'], $this->customer->name)
            && ! str_contains($request['text'], $this->customer->phone)
            && ! str_contains($request['text'], 'Catatan khusus'));
    }

    public function test_price_and_balance_changes_are_not_saved_from_stale_previews(): void
    {
        $this->openShift();
        $id = $this->customer->id;
        $this->command('/pos transfer pas IND-001:2', 99, 120)->assertOk();
        $saleDraft = TelegramOperationDraft::sole();
        $this->product->update(['selling_price' => 4000]);
        $this->press($saleDraft)->assertOk()->assertJsonPath('text', 'Harga produk berubah. Buat draft baru untuk melihat total terbaru.');
        $this->assertDatabaseEmpty('sales');

        $this->actingAs($this->operator);
        app(DebtService::class)->debit($id, 2500000, 'QA debt');
        $this->command("/bayarutang #{$id} lunas transfer", 88, 121)->assertOk();
        app(PaymentService::class)->receive(['customer_id' => $id, 'amount' => '5000', 'method' => 'transfer', 'request_key' => 'qa-external-payment']);
        $draft = TelegramOperationDraft::where('message_id', 121)->sole();
        $this->press($draft)->assertOk()->assertJsonPath('text', 'Saldo utang berubah. Buat draft baru untuk melihat saldo terbaru.');
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('20000.00', $this->customer->fresh()->outstanding_balance);
    }

    public function test_wrong_topic_expired_and_cancelled_drafts_never_save(): void
    {
        $id = $this->customer->id;
        $this->command("/utang #{$id} 25000 Catatan", 77, 130)->assertOk();
        $this->assertDatabaseEmpty('telegram_operation_drafts');
        $this->command("/utang #{$id} 25000 Catatan", 88, 130)->assertOk();
        $draft = TelegramOperationDraft::sole();
        $this->press($draft, 'cancel')->assertOk()->assertJsonPath('text', 'Draft dibatalkan.');
        $this->press($draft)->assertOk()->assertJsonPath('text', 'Draft dibatalkan.');

        $this->command("/utang #{$id} 25000 Catatan", 88, 131)->assertOk();
        $expired = TelegramOperationDraft::where('message_id', 131)->sole();
        $expired->update(['expires_at' => now()->subSecond()]);
        $this->press($expired)->assertOk()->assertJsonPath('text', 'Draft kedaluwarsa. Buat draft transaksi baru.');
        $this->assertDatabaseEmpty('debt_transactions');
    }

    public function test_cash_and_credit_rules_continue_to_apply_through_telegram(): void
    {
        $id = $this->customer->id;
        $this->command('/pos tunai pas IND-001:1', 99, 140)->assertOk();
        $this->press(TelegramOperationDraft::sole())->assertOk()
            ->assertJsonPath('text', __('No active cashier shift.'));
        $this->assertDatabaseEmpty('sales');

        $this->customer->update(['credit_limit' => 10000]);
        $this->command("/utang #{$id} 25000 Di atas limit", 88, 141)->assertOk();
        $this->press(TelegramOperationDraft::where('message_id', 141)->sole())->assertOk()
            ->assertJsonPath('text', __('Credit limit exceeded.'));
        $this->assertDatabaseEmpty('debt_transactions');
    }

    public function test_staff_can_find_skus_and_customer_ids_in_their_topic(): void
    {
        $this->command('/produk Indomie Goreng', 99, 150)->assertOk();
        $this->command('/pelanggan 089100001111', 88, 151)->assertOk();
        $this->command('/pelanggan Private QA', 99, 152)->assertOk();
        Http::assertSent(fn (Request $request) => ($request['message_thread_id'] ?? null) === 99
            && str_contains($request['text'], 'IND-001'));
        Http::assertSent(fn (Request $request) => ($request['message_thread_id'] ?? null) === 88
            && str_contains($request['text'], "Pelanggan #{$this->customer->id}")
            && ! str_contains($request['text'], $this->customer->phone));
        Http::assertSentCount(3);
        $this->assertDatabaseEmpty('telegram_operation_drafts');
    }

    public function test_polling_accepts_commands_and_confirmation_from_localhost(): void
    {
        config(['app.url' => 'http://127.0.0.1:8080', 'telegram.callback_mode' => 'poll', 'telegram.webhook_secret' => null]);
        $this->openShift();
        Http::fake([
            'api.telegram.org/*/getUpdates' => function (Request $request) {
                $this->assertSame(['message', 'callback_query'], $request['allowed_updates']);
                $body = $request['offset'] === 0 ? [
                    'update_id' => 600, 'message' => [
                        'message_id' => 160, 'message_thread_id' => 99, 'chat' => ['id' => -100200300],
                        'from' => ['id' => 555], 'text' => '/pos transfer pas IND-001:1',
                    ],
                ] : [
                    'update_id' => 601, 'callback_query' => [
                        'id' => 'test-localhost', 'data' => 'txn:'.TelegramOperationDraft::sole()->id.':save',
                        'from' => ['id' => 555], 'message' => [
                            'message_id' => 304, 'message_thread_id' => 99, 'chat' => ['id' => -100200300],
                        ],
                    ],
                ];

                return Http::response(['ok' => true, 'result' => [$body]]);
            },
            'api.telegram.org/*/answerCallbackQuery' => Http::response(['ok' => true]),
        ]);
        $this->artisan('warbun:telegram-poll --once')->assertExitCode(0);
        $this->assertDatabaseEmpty('sales');
        $this->artisan('warbun:telegram-poll --once')->assertExitCode(0);
        $this->assertSame('transfer', Sale::sole()->payment_method);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/answerCallbackQuery')
            && $request['callback_query_id'] === 'test-localhost' && str_starts_with($request['text'], 'Tersimpan'));
    }

    private function command(string $text, int $thread, int $messageId): TestResponse
    {
        return $this->update(['message' => [
            'text' => $text, 'message_id' => $messageId, 'message_thread_id' => $thread,
            'chat' => ['id' => -100200300], 'from' => ['id' => 555],
        ]]);
    }

    private function press(TelegramOperationDraft $draft, string $action = 'save', int $from = 555, ?int $thread = null): TestResponse
    {
        return $this->update(['callback_query' => [
            'id' => 'telegram-test-button', 'data' => "txn:{$draft->id}:{$action}", 'from' => ['id' => $from],
            'message' => ['message_id' => 999, 'chat' => ['id' => -100200300], 'message_thread_id' => $thread ?? $draft->thread_id],
        ]]);
    }

    private function update(array $payload): TestResponse
    {
        return $this->postJson(route('telegram.webhook'), $payload, ['X-Telegram-Bot-Api-Secret-Token' => self::SECRET]);
    }

    private function openShift(): void
    {
        $this->actingAs($this->operator);
        app(ShiftService::class)->open('100000');
        auth()->forgetUser();
    }
}
