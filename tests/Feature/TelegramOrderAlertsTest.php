<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramOrderAlert;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\TelegramOrderAlerts;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramOrderAlertsTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'local_qa_webhook_secret_0123456789';

    private User $staff;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
        Product::where('sku', 'IND-001')->update(['is_available_online' => true]);
        $this->staff = User::where('email', 'owner@warbun.local')->firstOrFail();
        $this->customer = Customer::create([
            'name' => 'Private customer name', 'user_id' => User::factory()->create()->id, 'phone' => '081234567890',
        ]);
        config([
            'app.url' => 'https://warbun.example.test',
            'telegram.bot_token' => '111:test_token',
            'telegram.chat_id' => '-100200300',
            'telegram.thread_id' => '77',
            'telegram.callback_mode' => 'webhook',
            'telegram.webhook_secret' => self::SECRET,
            'telegram.staff' => '555:'.$this->staff->id,
        ]);
        Http::preventStrayRequests();
    }

    public function test_checkout_queues_one_alert_after_commit_and_skips_duplicate_or_rolled_back_orders(): void
    {
        Bus::fake([SendTelegramOrderAlert::class]);
        $this->actingAs($this->customer->user);

        $this->post(route('customer.checkout'), $this->cart('telegram-order'))->assertRedirect()->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->post(route('customer.checkout'), $this->cart('telegram-order'))->assertRedirect(route('customer.order.success', $order));
        Bus::assertDispatchedTimes(SendTelegramOrderAlert::class, 1);
        Bus::assertDispatched(fn (SendTelegramOrderAlert $job) => $job->orderId === $order->id);

        DB::beginTransaction();
        try {
            $this->post(route('customer.checkout'), $this->cart('telegram-rollback'))->assertRedirect()->assertSessionHasNoErrors();
            Bus::assertDispatchedTimes(SendTelegramOrderAlert::class, 1);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseMissing('orders', ['request_key' => 'telegram-rollback']);
        Bus::assertDispatchedTimes(SendTelegramOrderAlert::class, 1);
        Http::assertNothingSent();
    }

    public function test_disabled_or_failing_telegram_does_not_block_checkout(): void
    {
        config(['telegram.bot_token' => null]);
        $this->actingAs($this->customer->user)
            ->post(route('customer.checkout'), $this->cart('telegram-disabled'))->assertRedirect();
        $this->assertDatabaseEmpty('jobs');
        Http::assertNothingSent();

        config(['telegram.bot_token' => '111:test_token', 'queue.default' => 'sync']);
        Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => false], 503)]);
        $this->post(route('customer.checkout'), $this->cart('telegram-unavailable'))->assertRedirect();
        $this->assertDatabaseHas('orders', ['request_key' => 'telegram-unavailable']);
        Http::assertSentCount(1);
    }

    public function test_job_sends_a_minimal_summary_and_buttons_to_the_configured_topic(): void
    {
        Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => true])]);
        $order = $this->order();
        (new SendTelegramOrderAlert($order->id))->handle(app(TelegramOrderAlerts::class));

        Http::assertSent(function (Request $request) use ($order): bool {
            $this->assertSame('-100200300', $request['chat_id']);
            $this->assertSame(77, $request['message_thread_id']);
            $this->assertStringContainsString("Pesanan online #{$order->id}", $request['text']);
            $this->assertStringContainsString('Pembayaran: Menunggu', $request['text']);
            $this->assertStringNotContainsString($this->customer->name, $request['text']);
            $this->assertStringNotContainsString($this->customer->phone, $request['text']);
            $this->assertStringNotContainsString($order->shipping_address, $request['text']);
            $this->assertSame([
                [['text' => 'Konfirmasi', 'callback_data' => "order:{$order->id}:confirmed"]],
                [['text' => 'Buka pesanan', 'url' => 'https://warbun.example.test/orders/'.$order->id]],
            ], $request['reply_markup']['inline_keyboard']);

            return true;
        });

        config(['telegram.thread_id' => '', 'telegram.staff' => '']);
        (new SendTelegramOrderAlert($order->id))->handle(app(TelegramOrderAlerts::class));
        Http::assertSent(fn (Request $request) => ! isset($request['message_thread_id'])
            && count($request['reply_markup']['inline_keyboard']) === 1
            && isset($request['reply_markup']['inline_keyboard'][0][0]['url']));
    }

    public function test_callbacks_advance_only_order_fulfillment_and_attribute_audit_to_the_mapped_user(): void
    {
        Http::fake(['api.telegram.org/*/editMessageText' => Http::response(['ok' => true])]);
        $order = $this->order();

        $this->pressOrderButton($order, 'confirmed')->assertOk()->assertJsonPath('method', 'answerCallbackQuery');
        $this->assertGuest();
        Http::assertSent(fn (Request $request) => $request['message_id'] === 303
            && $request['reply_markup']['inline_keyboard'][0][0]['callback_data'] === "order:{$order->id}:preparing");
        $this->pressOrderButton($order, 'confirmed')->assertOk()->assertJsonPath('text', 'Status sudah berubah. Gunakan tombol yang terbaru.');
        $this->pressOrderButton($order, 'preparing')->assertOk();
        $this->pressOrderButton($order, 'ready')->assertOk();
        $this->assertSame('ready', $order->fresh()->status);
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(3, AuditLog::where('action', 'order.status_updated')->where('user_id', $this->staff->id)->count());
        $this->assertDatabaseEmpty('payments');
    }

    public function test_callbacks_reject_wrong_secret_chat_topic_actor_or_action(): void
    {
        $order = $this->order();
        $this->pressOrderButton($order, 'confirmed', secret: 'invalid')->assertForbidden();
        $this->pressOrderButton($order, 'confirmed', chat: -999)->assertOk()
            ->assertJsonPath('text', 'Tombol ini hanya berlaku di topik pesanan Warbun.');
        $this->pressOrderButton($order, 'confirmed', thread: 78)->assertOk()
            ->assertJsonPath('text', 'Tombol ini hanya berlaku di topik pesanan Warbun.');
        $this->pressOrderButton($order, 'confirmed', telegramId: 556)->assertOk()
            ->assertJsonPath('text', 'Akun Telegram ini belum punya akses untuk mengubah pesanan.');
        $this->pressOrderButton($order, 'cancelled')->assertOk()->assertJsonPath('text', 'Aksi pesanan tidak tersedia.');

        $cashier = User::where('email', 'kasir@warbun.local')->firstOrFail();
        config(['telegram.staff' => '555:'.$cashier->id]);
        $this->pressOrderButton($order, 'confirmed')->assertOk()
            ->assertJsonPath('text', 'Akun Warbun kamu tidak punya izin untuk aksi ini.');
        $cashier->update(['is_active' => false]);
        $this->pressOrderButton($order, 'confirmed')->assertOk()
            ->assertJsonPath('text', 'Akun Telegram ini belum punya akses untuk mengubah pesanan.');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseEmpty('audit_logs');
        Http::assertNothingSent();
    }

    public function test_message_edit_failure_keeps_the_status_change(): void
    {
        Http::fake(['api.telegram.org/*/editMessageText' => Http::failedConnection()]);
        $order = $this->order();
        $this->pressOrderButton($order, 'confirmed')->assertOk()
            ->assertJsonPath('text', 'Status pesanan diperbarui. Buka pesanan di Warbun untuk melihat statusnya.');
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_registration_requires_https_and_subscribes_to_commands_and_buttons(): void
    {
        config(['app.url' => 'http://127.0.0.1:8080']);
        $this->artisan('warbun:telegram-webhook')->assertExitCode(1);
        Http::assertNothingSent();

        config(['app.url' => 'https://warbun.example.test']);
        Http::fake(['api.telegram.org/*/setWebhook' => Http::response(['ok' => true])]);
        $this->artisan('warbun:telegram-webhook')->assertExitCode(0);
        Http::assertSent(fn (Request $request) => $request['url'] === 'https://warbun.example.test/telegram/webhook'
            && $request['secret_token'] === self::SECRET && $request['allowed_updates'] === ['message', 'callback_query']);
    }

    public function test_polling_advances_order_and_acknowledges_the_update_without_a_public_url(): void
    {
        config(['telegram.callback_mode' => 'poll', 'telegram.webhook_secret' => null, 'app.url' => 'http://127.0.0.1:8080']);
        $order = $this->order();
        Http::fake([
            'api.telegram.org/*/getUpdates' => Http::sequence()->push(['ok' => true, 'result' => [[
                'update_id' => 123, 'callback_query' => [
                    'id' => 'telegram-qa-poll', 'from' => ['id' => 555], 'data' => "order:{$order->id}:confirmed",
                    'message' => ['chat' => ['id' => -100200300], 'message_id' => 303, 'message_thread_id' => 77],
                ],
            ]]])->push(['ok' => true, 'result' => []]),
            'api.telegram.org/*/editMessageText' => Http::response(['ok' => true]),
            'api.telegram.org/*/answerCallbackQuery' => Http::response(['ok' => true]),
        ]);

        $this->artisan('warbun:telegram-poll --once')->assertExitCode(0);
        $this->artisan('warbun:telegram-poll --once')->assertExitCode(0);
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.status_updated', 'user_id' => $this->staff->id]);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/answerCallbackQuery') && $request['callback_query_id'] === 'telegram-qa-poll');
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/getUpdates') && $request['offset'] === 124);
        $this->postJson(route('telegram.webhook'), [])->assertNotFound();
    }

    public function test_poller_recovers_from_temporary_errors_and_stops_on_invalid_credentials(): void
    {
        config(['telegram.callback_mode' => 'poll']);
        $calls = 0;
        Http::fake(function (Request $request) use (&$calls) {
            $calls++;
            if ($calls === 1) {
                return Http::failedConnection();
            }
            if ($calls === 2) {
                return Http::response(['ok' => false, 'parameters' => ['retry_after' => 1]], 429);
            }
            if ($calls === 3) {
                return Http::response(['ok' => true, 'result' => [['update_id' => 740]]]);
            }
            $this->assertSame(741, $request['offset']);

            return Http::response(['ok' => false], 401);
        });

        $this->artisan('warbun:telegram-poll')
            ->expectsOutput('Telegram getUpdates connection failed. Retrying in 3 seconds.')
            ->expectsOutput('Telegram getUpdates failed (HTTP 429). Retrying in 1 seconds.')
            ->expectsOutput('Telegram getUpdates failed (HTTP 401).')
            ->assertExitCode(1);
        $this->assertSame(4, $calls);
    }

    private function order(): Order
    {
        return Order::create([
            'order_number' => 'ORD-telegram', 'customer_id' => $this->customer->id, 'subtotal' => 3500,
            'shipping_cost' => 10000, 'total' => 13500, 'fulfillment_type' => 'delivery',
            'shipping_address' => 'Private address', 'status' => 'pending', 'payment_status' => 'pending',
        ]);
    }

    private function cart(string $requestKey): array
    {
        return [
            'request_key' => $requestKey, 'delivery_type' => 'pickup', 'payment_method' => 'cash',
            'items' => [['product_id' => Product::where('sku', 'IND-001')->firstOrFail()->id, 'quantity' => 1]],
        ];
    }

    private function pressOrderButton(Order $order, string $action, string $secret = self::SECRET, int $chat = -100200300, int $thread = 77, int $telegramId = 555)
    {
        return $this->postJson(route('telegram.webhook'), ['callback_query' => [
            'id' => 'telegram-qa-callback', 'from' => ['id' => $telegramId], 'data' => "order:{$order->id}:{$action}",
            'message' => ['chat' => ['id' => $chat], 'message_id' => 303, 'message_thread_id' => $thread],
        ]], ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
    }
}
