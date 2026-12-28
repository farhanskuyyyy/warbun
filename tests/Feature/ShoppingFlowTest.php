<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\WarungCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShoppingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_renders_pagination_links_on_the_initial_page_and_filter_requests(): void
    {
        $this->seed(WarungCatalogSeeder::class);
        $url = route('customer.shop');

        $this->get($url)
            ->assertOk()
            ->assertSee('<nav role="navigation" class="shop-pagination"', false)
            ->assertSee('Menampilkan 1–12 dari')
            ->assertSee('page=2', false)
            ->assertDontSee('&lt;nav role=', false);

        $results = $this->getJson($url.'?search=a&page=2')->assertOk()->assertJsonCount(12, 'products');
        $pagination = $results->json('pagination');
        $this->assertStringContainsString('<nav role="navigation" class="shop-pagination"', $pagination);
        $this->assertStringContainsString('Menampilkan 13–24 dari', $pagination);
        $this->assertStringContainsString('search=a&amp;page=1', $pagination);
        $this->assertStringNotContainsString('dark:', $pagination);

        $this->getJson($url.'?search=Indomie')->assertOk()->assertJsonPath('pagination', '');
    }

    public function test_catalog_uses_the_public_disk_image_in_initial_and_filtered_cards(): void
    {
        $this->seed(WarungCatalogSeeder::class);
        $product = Product::where('sku', 'IND-001')->firstOrFail();
        $product->update(['image' => 'products/catalog-photo.webp', 'current_stock' => 10000]);
        $url = route('customer.shop', ['search' => $product->name]);
        $photo = Storage::disk('public')->url($product->image);

        $this->get(route('landing'))->assertOk()->assertSee('src="'.$photo.'"', false);
        $this->get($url)
            ->assertOk()
            ->assertSee('src="'.$photo.'"', false)
            ->assertSee('class="brand catalog-image-watermark"', false);
        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('products.0.image', $photo);
        $this->getJson(route('customer.product', $product))
            ->assertOk()
            ->assertJsonPath('image', $photo);
    }

    public function test_cart_returns_current_photos_only_for_products_available_online(): void
    {
        $this->seed(WarungCatalogSeeder::class);
        $product = Product::where('sku', 'IND-001')->firstOrFail();
        $noPhoto = Product::where('sku', 'IND-002')->firstOrFail();
        $offline = Product::where('sku', 'IND-003')->firstOrFail();
        $product->update(['image' => 'products/cart-photo.webp']);
        $offline->update(['is_available_online' => false, 'image' => 'products/offline.webp']);
        $photosUrl = route('customer.cart.images', ['products' => [$product->id, $noPhoto->id, $offline->id]]);
        $this->getJson($photosUrl)->assertOk()->assertExactJson([
            $product->id => $product->imageUrl(),
            $noPhoto->id => null,
        ]);

        $product->update(['image' => null]);
        $quote = $this->postJson(route('customer.cart.quote'), [
            'delivery_type' => 'pickup',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'image' => 'products/stale.webp'],
                ['product_id' => $offline->id, 'quantity' => 1],
            ],
        ]);
        $quote->assertOk()->assertJsonPath('items.0.image', null)
            ->assertJsonPath('items.1.image', null)
            ->assertJsonPath('items.1.available', false)
            ->assertDontSee('products/stale.webp');
        $product->update(['image' => 'products/replacement.webp']);
        $this->postJson(route('customer.cart.quote'), [
            'delivery_type' => 'pickup',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertOk()->assertJsonPath('items.0.image', $product->imageUrl());
    }

    public function test_quote_uses_current_prices_and_shipping_without_reserving_stock(): void
    {
        $this->seed(WarungCatalogSeeder::class);
        $product = Product::where('sku', 'IND-001')->firstOrFail();
        $product->update(['selling_price' => '3500.25']);
        $stock = $product->current_stock;
        $movements = DB::table('inventory_transactions')->count();
        $this->postJson(route('customer.cart.quote'), ['items' => [['product_id' => $product->id, 'quantity' => 2, 'price' => 1]], 'delivery_type' => 'delivery'])
            ->assertOk()->assertJsonPath('subtotal', '7000.50')->assertJsonPath('shipping', '10000.00')->assertJsonPath('total', '17000.50')->assertJsonPath('errors', []);
        $this->assertSame($stock, $product->fresh()->current_stock);
        $this->assertSame($movements, DB::table('inventory_transactions')->count());
    }

    public function test_quote_reports_unavailable_and_insufficient_stock(): void
    {
        $this->seed(WarungCatalogSeeder::class);
        $product = Product::where('sku', 'IND-001')->firstOrFail();
        $this->postJson(route('customer.cart.quote'), ['items' => [['product_id' => $product->id, 'quantity' => $product->current_stock + 1]], 'delivery_type' => 'pickup'])->assertOk()->assertJsonCount(1, 'errors');
        $product->update(['is_available_online' => false]);
        $this->postJson(route('customer.cart.quote'), ['items' => [['product_id' => $product->id, 'quantity' => 1]], 'delivery_type' => 'pickup'])->assertOk()->assertJsonPath('items.0.available', false)->assertJsonCount(1, 'errors');
    }

    public function test_quote_rejects_invalid_quantities_and_duplicate_products(): void
    {
        $this->postJson(route('customer.cart.quote'), ['items' => [['product_id' => 1, 'quantity' => 0]], 'delivery_type' => 'pickup'])->assertUnprocessable();
        $this->postJson(route('customer.cart.quote'), ['items' => [['product_id' => 1, 'quantity' => 1], ['product_id' => 1, 'quantity' => 1]], 'delivery_type' => 'pickup'])->assertUnprocessable();
    }

    public function test_customer_registration_returns_to_the_checkout_started_as_guest(): void
    {
        $this->get(route('customer.checkout.continue'))->assertRedirect(route('login'));
        $this->post(route('register'), ['name' => 'Shopping Customer', 'email' => 'shopping@example.test', 'password' => 'password1234', 'password_confirmation' => 'password1234'])->assertRedirect(route('customer.checkout.continue'));
        $this->get(route('customer.checkout.continue'))->assertRedirect(route('customer.cart').'#checkout');
    }
}
