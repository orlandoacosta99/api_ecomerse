<?php

namespace Tests\Feature\Api\Product;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::factory()->create();
        $this->brand = Brand::factory()->create();
    }

    public function test_can_list_active_products(): void
    {
        Product::factory()->count(5)->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'message', 'data' => ['data'],
            ]);
    }

    public function test_inactive_products_are_not_listed(): void
    {
        Product::factory()->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'status' => 'inactive',
        ]);

        $response = $this->getJson('/api/v1/products');

        $response->assertJsonCount(0, 'data.data');
    }

    public function test_can_search_products(): void
    {
        Product::factory()->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'iPhone 15 Pro',
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/v1/products/search?q=iPhone');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['query' => 'iPhone'],
            ]);
    }

    public function test_search_requires_q_parameter(): void
    {
        $response = $this->getJson('/api/v1/products/search');

        $response->assertStatus(400);
    }

    public function test_can_get_featured_products(): void
    {
        Product::factory()->count(5)->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/v1/products/featured?limit=3');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['products'],
            ]);
    }

    public function test_can_show_product_by_slug(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'slug' => 'test-product',
            'status' => 'active',
        ]);

        $response = $this->getJson("/api/v1/products/{$product->slug}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['product' => ['slug' => 'test-product']],
            ]);
    }

    public function test_returns_404_for_inactive_product(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'slug' => 'inactive-product',
            'status' => 'inactive',
        ]);

        $response = $this->getJson("/api/v1/products/{$product->slug}");

        $response->assertStatus(404);
    }

    public function test_can_list_product_reviews(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
        ]);
        $user = User::factory()->create();
        Review::factory()->count(3)->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
        ]);

        $response = $this->getJson("/api/v1/products/{$product->id}/reviews");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['product', 'reviews'],
            ]);
    }
}
