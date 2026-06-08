<?php

namespace Tests\Feature\Api\Order;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'status' => 'active',
        ]);
        $address = ShippingAddress::factory()->create([
            'user_id' => $this->user->id,
        ]);
        $this->order = Order::factory()->create([
            'user_id' => $this->user->id,
            'user_address_id' => $address->id,
            'status' => 'pending',
        ]);
        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 100,
            'subtotal' => 100,
        ]);
    }

    public function test_can_list_orders(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['orders'],
            ]);
    }

    public function test_can_filter_orders_by_status(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/orders?status=pending');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_returns_error_for_invalid_status(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/orders?status=invalid_status');

        $response->assertStatus(400);
    }

    public function test_can_show_order_detail(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/orders/{$this->order->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['order'],
            ]);
    }

    public function test_cannot_view_other_users_order(): void
    {
        $otherUser = User::factory()->create();
        $otherOrder = Order::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/orders/{$otherOrder->id}");

        $response->assertStatus(404);
    }

    public function test_can_cancel_pending_order(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/orders/{$this->order->id}/cancel");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_cannot_cancel_paid_order(): void
    {
        $this->order->update(['status' => 'paid']);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/orders/{$this->order->id}/cancel");

        $response->assertStatus(400);
    }
}
