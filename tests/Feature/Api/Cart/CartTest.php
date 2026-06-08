<?php

namespace Tests\Feature\Api\Cart;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Product $product;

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
    }

    public function test_can_add_product_to_cart(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/cart', [
                'product_id' => $this->product->id,
                'quantity' => 2,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('cart', [
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);
    }

    public function test_cannot_add_inactive_product_to_cart(): void
    {
        $this->product->update(['status' => 'inactive']);

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/cart', [
                'product_id' => $this->product->id,
                'quantity' => 1,
            ]);

        $response->assertStatus(404);
    }

    public function test_cannot_add_exceeding_stock(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/cart', [
                'product_id' => $this->product->id,
                'quantity' => 20,
            ]);

        $response->assertStatus(400);
    }

    public function test_can_view_cart(): void
    {
        Cart::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
            'quantity' => 3,
            'price' => 100,
            'sub_total' => 300,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/cart');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['items', 'summary'],
            ]);
    }

    public function test_can_update_cart_item_quantity(): void
    {
        $cartItem = Cart::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price' => 100,
            'sub_total' => 100,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/v1/cart/{$cartItem->id}", [
                'quantity' => 3,
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('cart', [
            'id' => $cartItem->id,
            'quantity' => 3,
        ]);
    }

    public function test_can_remove_cart_item(): void
    {
        $cartItem = Cart::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/cart/{$cartItem->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('cart', ['id' => $cartItem->id]);
    }

    public function test_can_clear_cart(): void
    {
        Cart::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson('/api/v1/cart/clear');

        $response->assertStatus(200);

        $this->assertDatabaseMissing('cart', ['user_id' => $this->user->id]);
    }

    public function test_can_view_cart_summary(): void
    {
        Cart::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'price' => 100,
            'sub_total' => 200,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/cart/summary');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['summary'],
            ]);
    }

    public function test_unauthenticated_user_cannot_access_cart(): void
    {
        $response = $this->getJson('/api/v1/cart');

        $response->assertStatus(401);
    }
}
