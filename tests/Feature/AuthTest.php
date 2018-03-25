<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function testCustomerCanRegisterAndReceiveJwtToken()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'phone' => '+15551234567',
        ]);

        $response->assertStatus(201)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'user' => ['id', 'name', 'email', 'phone', 'referral_code', 'points_balance'],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'points_balance' => 0,
        ]);
    }

    public function testCustomerCanLoginLogoutAndRefreshToken()
    {
        $user = User::create([
            'name' => 'John Smith',
            'email' => 'john@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'john@example.com',
            'password' => 'secret123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user']);

        $token = $loginResponse->json('access_token');

        $refreshResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/auth/refresh');

        $refreshResponse->assertStatus(200)
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in']);

        $newToken = $refreshResponse->json('access_token');
        $this->assertNotEquals($token, $newToken);

        $logoutResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $newToken,
        ])->postJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson(['message' => 'Successfully logged out.']);
    }

    public function testLoginFailsWithInvalidCredentials()
    {
        factory(User::class)->create([
            'email' => 'member@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'member@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson(['message' => 'Invalid credentials.']);
    }

    public function testRegistrationRejectsDuplicateEmail()
    {
        factory(User::class)->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Duplicate User',
            'email' => 'taken@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}
