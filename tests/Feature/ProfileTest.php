<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function testAuthenticatedCustomerCanViewProfile()
    {
        $user = factory(User::class)->create([
            'name' => 'Alice Walker',
            'points_balance' => 250,
        ]);

        $response = $this->withHeaders($this->authHeadersFor($user))
            ->getJson('/api/v1/profile');

        $response->assertStatus(200)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson([
                'data' => [
                    'id' => $user->id,
                    'name' => 'Alice Walker',
                    'email' => $user->email,
                    'points_balance' => 250,
                ],
            ]);
    }

    public function testAuthenticatedCustomerCanUpdateProfile()
    {
        $user = factory(User::class)->create();

        $response = $this->withHeaders($this->authHeadersFor($user))
            ->putJson('/api/v1/profile', [
                'name' => 'Updated Name',
                'phone' => '+15559876543',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'name' => 'Updated Name',
                    'phone' => '+15559876543',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'phone' => '+15559876543',
        ]);
    }

    public function testGuestCannotAccessProfile()
    {
        $response = $this->getJson('/api/v1/profile');

        $response->assertStatus(401);
    }
}
