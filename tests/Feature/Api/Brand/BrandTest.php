<?php

namespace Tests\Feature\Api\Brand;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_brands(): void
    {
        Brand::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/brands');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'message', 'data' => ['data'],
            ]);
    }

    public function test_can_show_brand_by_slug(): void
    {
        $brand = Brand::factory()->create([
            'slug' => 'samsung',
        ]);

        $response = $this->getJson("/api/v1/brands/{$brand->slug}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['brand' => ['slug' => 'samsung']],
            ]);
    }

    public function test_returns_404_for_nonexistent_brand(): void
    {
        $response = $this->getJson('/api/v1/brands/nonexistent');

        $response->assertStatus(404);
    }

    public function test_can_list_products_by_brand(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        Product::factory()->count(3)->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'status' => 'active',
        ]);

        $response = $this->getJson("/api/v1/brands/{$brand->slug}/products");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['brand', 'products'],
            ]);
    }
}
