<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorefrontDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_customer_of_a_completed_order_can_review_it_once(): void
    {
        $buyer = User::factory()->create();
        $order = $this->orderFor($buyer, 'pending');
        $url = route('customer.order.review', $order);
        $data = ['rating' => 4, 'comment' => 'Pickup was quick.'];

        $this->postJson($url, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson($url, $data)->assertForbidden();
        $this->actingAs($buyer)->postJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->assertDatabaseCount('order_reviews', 0);

        $order->update(['status' => 'completed']);
        $this->postJson($url, ['rating' => 6, 'comment' => str_repeat('a', 401)])->assertUnprocessable()
            ->assertJsonValidationErrors(['rating', 'comment']);
        $destination = route('customer.order.success', $order).'#order-review';
        $this->post($url, $data)->assertRedirect($destination);
        $this->post($url, ['rating' => 1, 'comment' => 'Repeat request'])->assertRedirect($destination);
        $this->assertDatabaseCount('order_reviews', 1);
        $this->assertDatabaseHas('order_reviews', ['order_id' => $order->id, ...$data, 'published_at' => null]);
        $this->get(route('customer.order.success', $order))->assertOk()->assertSee($data['comment']);
        $this->get(route('landing'))->assertOk()->assertDontSee($data['comment']);
    }

    public function test_staff_can_publish_and_hide_reviews_and_storefront_only_renders_public_fields(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $buyer = User::factory()->create(['name' => 'Private Buyer Name']);
        $order = $this->orderFor($buyer);
        $comment = '<img src=x onerror=alert(13)> The order was ready.';
        $this->actingAs($buyer)->post(route('customer.order.review', $order), ['rating' => 5, 'comment' => $comment])->assertRedirect();
        $review = OrderReview::sole();
        $index = route('settings.reviews.index');
        $action = route('settings.reviews.update', $review);
        $this->get($index)->assertForbidden();
        $this->postJson($action, ['published' => true])->assertForbidden();

        $this->actingAs(User::where('email', 'owner@warbun.local')->firstOrFail());
        $this->get($index)->assertOk()->assertSee($comment);
        $this->from($index)->post($action, ['published' => true])->assertRedirect($index);
        $this->get(route('landing'))->assertOk()->assertSee($comment)->assertDontSee('<img src=x onerror=alert(13)>', false)
            ->assertDontSee($buyer->name)->assertDontSee($order->order_number);
        $this->from($index)->post($action, ['published' => false])->assertRedirect($index);
        $this->get(route('landing'))->assertOk()->assertDontSee($comment);
    }

    public function test_public_contacts_use_saved_shop_settings_and_generate_safe_contact_links(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->get(route('landing'))->assertOk()->assertSee('id="contact"', false)->assertDontSee('halo@warbun.example');
        $this->actingAs(User::where('email', 'owner@warbun.local')->firstOrFail());
        $settings = [
            'store_name' => 'Warbun', 'debt_terms' => 7, 'shipping_cost' => 10000,
            'store_email' => 'support@example.test', 'store_contact' => '+62 21 555 0000',
            'store_address' => '12 Example Plaza', 'store_hours' => 'Mon–Fri, 08:00–17:00',
        ];
        $this->putJson(route('settings.update'), array_replace($settings, ['store_email' => 'javascript:alert(1)']))
            ->assertUnprocessable()->assertJsonValidationErrors('store_email');
        $this->put(route('settings.update'), $settings)->assertRedirect();
        DB::table('store_settings')->insert(['key' => 'payment_instructions', 'value' => 'Only for the checkout page']);

        foreach ([route('landing'), route('customer.shop')] as $page) {
            $this->get($page)->assertOk()->assertSee($settings['store_address'])->assertSee($settings['store_hours'])
                ->assertSee('href="mailto:support@example.test"', false)->assertSee('href="tel:+62215550000"', false)
                ->assertDontSee('Only for the checkout page');
        }
    }

    private function orderFor(User $buyer, string $status = 'completed'): Order
    {
        $customer = Customer::create(['name' => $buyer->name, 'user_id' => $buyer->id]);

        return $customer->orders()->create([
            'order_number' => 'ORD-'.Str::uuid(), 'status' => $status,
            'payment_status' => $status === 'completed' ? 'paid' : 'pending',
        ]);
    }
}
