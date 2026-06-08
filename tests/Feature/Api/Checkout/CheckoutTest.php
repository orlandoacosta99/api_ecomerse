<?php

namespace Tests\Feature\Api\Checkout;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Product $product;
    private ShippingAddress $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $this->product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'price' => 100,
            'stock' => 10,
            'status' => 'active',
        ]);
        $this->address = ShippingAddress::factory()->create([
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_view_checkout_summary(): void
    {
        Cart::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'price' => 100,
            'sub_total' => 200,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/checkout');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['cart_items', 'summary'],
            ]);
    }

    public function test_can_place_order(): void
    {
        $cartItem = Cart::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'price' => 100,
            'sub_total' => 200,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/checkout/place-order', [
                'shipping_address_id' => $this->address->id,
                'payment_method' => 'paypal',
                'cart_item_ids' => [$cartItem->id],
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success', 'message', 'data' => ['order', 'payment', 'next_step'],
            ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $this->user->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('payments', [
            'payment_method' => 'paypal',
            'status' => 'pending',
        ]);
    }

    public function test_cannot_place_order_with_empty_cart(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/checkout/place-order', [
                'shipping_address_id' => $this->address->id,
                'payment_method' => 'paypal',
                'cart_item_ids' => [],
            ]);

        $response->assertStatus(422);
    }

    public function test_cannot_place_order_with_other_users_cart(): void
    {
        $otherUser = User::factory()->create();
        $otherCart = Cart::factory()->create([
            'user_id' => $otherUser->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price' => 100,
            'sub_total' => 100,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/checkout/place-order', [
                'shipping_address_id' => $this->address->id,
                'payment_method' => 'paypal',
                'cart_item_ids' => [$otherCart->id],
            ]);

        $response->assertStatus(403);
    }
}
