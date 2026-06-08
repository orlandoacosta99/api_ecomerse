<?php

namespace Tests\Feature\Api\Wishlist;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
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
            'status' => 'active',
        ]);
    }

    public function test_can_add_product_to_wishlist(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/wishlist', [
                'product_id' => $this->product->id,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => ['is_favorite' => true],
            ]);

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);
    }

    public function test_adding_existing_product_returns_existing(): void
    {
        Wishlist::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/wishlist', [
                'product_id' => $this->product->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'El producto ya se encuentra en la lista de deseos.',
            ]);
    }

    public function test_can_view_wishlist(): void
    {
        Wishlist::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/wishlist');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['items', 'total_items'],
            ]);
    }

    public function test_can_remove_from_wishlist(): void
    {
        Wishlist::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/wishlist/{$this->product->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['is_favorite' => false],
            ]);
    }

    public function test_can_toggle_wishlist(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/wishlist/toggle', [
                'product_id' => $this->product->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['is_favorite' => true],
            ]);
    }

    public function test_can_toggle_off_wishlist(): void
    {
        Wishlist::factory()->create([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/wishlist/toggle', [
                'product_id' => $this->product->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['is_favorite' => false],
            ]);
    }

    public function test_unauthenticated_user_cannot_access_wishlist(): void
    {
        $response = $this->getJson('/api/v1/wishlist');

        $response->assertStatus(401);
    }
}
