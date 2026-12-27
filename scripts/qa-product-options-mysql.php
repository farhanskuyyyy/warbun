<?php

use App\Http\Controllers\CustomerFrontController;
use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ProductOptions;
use App\Services\RefundService;
use App\Services\StockService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql' || ! str_starts_with(getenv('DB_DATABASE') ?: '', 'warbun_qa_options_')) {
    fwrite(STDERR, "Use a disposable warbun_qa_options_* MySQL database in testing.\n");
    exit(2);
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$mode = $argv[1] ?? '';
$run = $argv[2] ?? '';
if (! preg_match('/^[a-z0-9]{8,20}$/D', $run)) {
    exit(2);
}

$parent = Product::where('sku', 'IND-001')->firstOrFail();
$sku = Product::whereKeyNot($parent->id)->orderBy('id')->firstOrFail();

function buyer(string $run, int $number): User
{
    $email = "qa-$run-$number@warbun.test";
    $user = User::firstOrCreate(['email' => $email], ['name' => 'Options QA', 'password' => Str::random(24)]);
    $user->assignRole('customer');
    Customer::firstOrCreate(['user_id' => $user->id], ['name' => $user->name, 'email' => $email]);

    return $user;
}

if ($mode === 'setup') {
    $owner = User::where('email', 'owner@warbun.local')->firstOrFail();
    auth()->login(buyer($run, 0));
    $legacy = app(OrderService::class)->checkout([
        'request_key' => "$run-legacy", 'delivery_type' => 'pickup', 'payment_method' => 'transfer',
        'items' => [['product_id' => $sku->id, 'quantity' => 1]],
    ]);
    auth()->login($owner);
    $legacy->update(['status' => 'ready']);
    app(PaymentService::class)->forOrder($legacy, ['request_key' => "$run-pay", 'method' => 'transfer', 'amount' => $legacy->total]);
    $refund = app(RefundService::class)->all($legacy, 'Migration QA', "$run-refund");
    $refund->items()->update(['order_item_id' => null]);
    $snapshot = fn () => [
        DB::table('orders')->where('id', $legacy->id)->first(),
        DB::table('order_items')->where('order_id', $legacy->id)->get(['product_id', 'quantity', 'unit_price', 'subtotal']),
        DB::table('payments')->where('payable_id', $legacy->id)->where('payable_type', Order::class)->get(),
        DB::table('refunds')->where('id', $refund->id)->first(),
        DB::table('refund_items')->where('refund_id', $refund->id)->get(['product_id', 'quantity', 'amount']),
    ];
    $before = json_encode($snapshot(), JSON_THROW_ON_ERROR);
    $migration = require __DIR__.'/../database/migrations/2026_12_27_000001_add_product_options.php';
    $migration->down();
    if ($before !== json_encode($snapshot(), JSON_THROW_ON_ERROR)) {
        throw new RuntimeException('Rollback changed legacy data.');
    }
    $migration->up();
    if ($before !== json_encode($snapshot(), JSON_THROW_ON_ERROR)
        || $legacy->items()->sole()->configuration !== null
        || Refund::findOrFail($refund->id)->items()->sole()->order_item_id !== null) {
        throw new RuntimeException('Upgrade changed legacy data.');
    }
    $groups = app(ProductOptions::class)->prepare(json_encode([[
        'name' => 'Size', 'variant' => true, 'active' => true, 'min' => 1, 'max' => 1,
        'choices' => [['name' => 'Large', 'active' => true, 'default' => false, 'delta' => '0', 'variant_product_id' => $sku->id]],
    ]], JSON_THROW_ON_ERROR));
    $parent->update(['option_groups' => $groups, 'is_available_online' => true, 'is_active' => true]);
    app(StockService::class)->change($sku->id, 1 - $sku->fresh()->current_stock, 'QA last variant', 'initial');
    buyer($run, 1);
    buyer($run, 2);
    echo "PASS: rollback and re-upgrade preserve legacy orders, payments, and refunds.\n";
} elseif ($mode === 'worker') {
    $number = (int) $argv[3];
    $barrier = $argv[4];
    auth()->login(buyer($run, $number));
    $payload = [
        'request_key' => "$run-worker-$number", 'delivery_type' => 'pickup', 'payment_method' => 'transfer',
        'items' => [['product_id' => $parent->id, 'quantity' => 1, 'choices' => [$parent->option_groups[0]['choices'][0]['id']]]],
    ];
    $quote = app(CustomerFrontController::class)->quote(Request::create('/cart/quote', 'POST', $payload))->getData(true);
    if ($quote['errors']) {
        throw new RuntimeException('Fixture could not quote one unit.');
    }
    touch($barrier.'.'.$number);
    $deadline = microtime(true) + 10;
    while (! is_file($barrier)) {
        if (microtime(true) > $deadline) {
            exit(3);
        }
        usleep(10000);
    }
    try {
        $order = app(OrderService::class)->checkout($payload + ['quote_token' => $quote['quote_token']]);
        if (app(OrderService::class)->checkout($payload + ['quote_token' => $quote['quote_token']])->id !== $order->id) {
            throw new RuntimeException('Retry created a different order.');
        }
        echo "sold\n";
    } catch (ValidationException $e) {
        if (! isset($e->errors()['items'])) {
            throw $e;
        }
        echo "stock rejected\n";
    }
} elseif ($mode === 'verify') {
    $order = Order::where('request_key', 'like', "$run-worker-%")->sole();
    if ($sku->fresh()->current_stock !== 0 || $order->items()->sole()->product_id !== $sku->id
        || $order->payments()->count() !== 1
        || InventoryTransaction::where('source_type', 'order')->where('source_id', $order->id)->count() !== 1) {
        throw new RuntimeException('Concurrent checkout did not reconcile.');
    }
    echo "PASS: one order, one payment intent, one movement, and zero remaining units.\n";
} else {
    exit(2);
}
