<?php

namespace Tests\Feature\Api\ShippingAddress;

use App\Models\ShippingAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingAddressTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_list_addresses(): void
    {
        ShippingAddress::factory()->count(2)->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/shipping-addresses');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['addresses', 'total_addresses'],
            ]);
    }

    public function test_can_create_address(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/shipping-addresses', [
                'address' => 'Av. Los Olivos 123',
                'city' => 'Lima',
                'state' => 'Lima',
                'zip_code' => '15001',
                'country' => 'Perú',
            ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('shipping_addresses', [
            'user_id' => $this->user->id,
            'city' => 'Lima',
        ]);
    }

    public function test_can_show_address(): void
    {
        $address = ShippingAddress::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/shipping-addresses/{$address->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_cannot_view_other_users_address(): void
    {
        $otherUser = User::factory()->create();
        $address = ShippingAddress::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/shipping-addresses/{$address->id}");

        $response->assertStatus(404);
    }

    public function test_can_update_address(): void
    {
        $address = ShippingAddress::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/v1/shipping-addresses/{$address->id}", [
                'address' => 'Av. Nueva 456',
                'city' => 'Arequipa',
                'state' => 'Arequipa',
                'zip_code' => '04001',
                'country' => 'Perú',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('shipping_addresses', [
            'id' => $address->id,
            'city' => 'Arequipa',
        ]);
    }

    public function test_can_delete_address(): void
    {
        $address = ShippingAddress::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/shipping-addresses/{$address->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('shipping_addresses', ['id' => $address->id]);
    }
}
