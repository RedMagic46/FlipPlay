<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_register_with_default_role_user(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@flipplay.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'membership_type' => 'Premium',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'name' => 'Budi Santoso',
                    'email' => 'budi@flipplay.test',
                    'role' => 'user',
                    'membership_type' => 'Premium',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@flipplay.test',
            'role' => 'user',
        ]);
    }

    public function test_register_ignores_role_from_request_and_forces_user_role(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Hacker Role',
            'email' => 'hacker@flipplay.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'creator',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'email' => 'hacker@flipplay.test',
                    'role' => 'user',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'hacker@flipplay.test',
            'role' => 'user',
        ]);
    }

    public function test_register_validation_failure_path(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'naufal@flipplay.test',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_user_can_login_and_get_jwt_token(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'naufal@flipplay.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'token_type' => 'bearer',
                    'user' => [
                        'email' => 'naufal@flipplay.test',
                        'role' => 'user',
                    ],
                ],
            ]);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'naufal@flipplay.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'status' => 'error',
            ]);
    }

    public function test_me_endpoint_requires_valid_jwt_token(): void
    {
        $this->getJson('/api/auth/me')
            ->assertStatus(401);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'creator@flipplay.test',
            'password' => 'password123',
        ]);
        $token = $login->json('data.access_token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'email' => 'creator@flipplay.test',
                    'role' => User::ROLE_CREATOR,
                ],
            ]);
    }

    public function test_logged_out_token_cannot_be_reused(): void
    {
        $login = $this->postJson('/api/auth/login', [
            'email' => 'naufal@flipplay.test',
            'password' => 'password123',
        ]);
        $token = $login->json('data.access_token');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }
}
