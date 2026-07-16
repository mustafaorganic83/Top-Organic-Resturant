<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_login(): void
    {
        $this->seedRoles();
        $admin = $this->createSuperAdmin();

        $response = $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'is_super_admin'], 'token'])
            ->assertJsonPath('user.is_super_admin', true)
            ->assertJsonPath('user.email', $admin->email);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->seedRoles();
        $admin = $this->createSuperAdmin();

        $response = $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_login_fails_for_inactive_user(): void
    {
        $this->seedRoles();
        $restaurant = $this->createRestaurant();
        $user = $this->createUser([
            'restaurant_id' => $restaurant->id,
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(422);
    }

    public function test_login_requires_valid_email(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'not-an-email',
            'password' => 'password',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_me_returns_authenticated_user(): void
    {
        $this->seedRoles();
        $admin = $this->createSuperAdmin();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/me');

        $response->assertOk()->assertJsonPath('user.email', $admin->email);
    }

    public function test_me_requires_authentication(): void
    {
        $response = $this->getJson('/api/me');
        $response->assertStatus(401);
    }

    public function test_logout_revokes_token(): void
    {
        $this->seedRoles();
        $admin = $this->createSuperAdmin();

        $loginResponse = $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);
        $token = $loginResponse->json('token');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
