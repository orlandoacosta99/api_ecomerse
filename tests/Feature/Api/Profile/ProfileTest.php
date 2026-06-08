<?php

namespace Tests\Feature\Api\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function authenticate(User $user): array
    {
        $token = $user->createToken('test-token')->plainTextToken;

        return [
            'Authorization' => "Bearer {$token}",
        ];
    }

    public function test_user_can_view_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->withHeaders($this->authenticate($user))
            ->getJson('/api/v1/profile');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['user' => ['id' => $user->id]],
            ]);
    }

    public function test_unauthenticated_user_cannot_view_profile(): void
    {
        $response = $this->getJson('/api/v1/profile');

        $response->assertStatus(401);
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->withHeaders($this->authenticate($user))
            ->putJson('/api/v1/profile', [
                'name' => 'Nombre Actualizado',
                'phone' => '999888777',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nombre Actualizado',
            'phone' => '999888777',
        ]);
    }

    public function test_user_can_update_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('currentpassword'),
        ]);

        $response = $this->withHeaders($this->authenticate($user))
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'currentpassword',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_user_cannot_update_with_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('currentpassword'),
        ]);

        $response = $this->withHeaders($this->authenticate($user))
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'wrongpassword',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ]);

        $response->assertStatus(400);
    }
}
