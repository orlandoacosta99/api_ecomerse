<?php

namespace Tests\Feature\Api\Category;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_categories(): void
    {
        Category::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/categories');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'message', 'data' => ['data'],
            ]);
    }

    public function test_can_show_category_by_slug(): void
    {
        $category = Category::factory()->create([
            'slug' => 'laptops',
        ]);

        $response = $this->getJson("/api/v1/categories/{$category->slug}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['category' => ['slug' => 'laptops']],
            ]);
    }

    public function test_returns_404_for_nonexistent_category(): void
    {
        $response = $this->getJson('/api/v1/categories/nonexistent');

        $response->assertStatus(404);
    }

    public function test_can_list_products_by_category(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        Product::factory()->count(3)->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'status' => 'active',
        ]);

        $response = $this->getJson("/api/v1/categories/{$category->slug}/products");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['category', 'products'],
            ]);
    }
}
