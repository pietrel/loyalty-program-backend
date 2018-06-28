<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApiHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function testApiErrorsReturnJsonWithClacksOverheadHeader()
    {
        $notFound = $this->getJson('/api/v1/does-not-exist');
        $notFound->assertStatus(404)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson(['message' => 'Resource not found.']);

        $unauthenticated = $this->getJson('/api/v1/profile');
        $unauthenticated->assertStatus(401)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson(['message' => 'Unauthenticated.']);

        $methodNotAllowed = $this->deleteJson('/api/v1/health');
        $methodNotAllowed->assertStatus(405)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson(['message' => 'Method not allowed.']);

        $validation = $this->postJson('/api/v1/auth/login', []);
        $validation->assertStatus(422)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJsonStructure(['message', 'errors']);
    }

    public function testForbiddenResponseReturnsJsonWithClacksOverheadHeader()
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'api']);

        $customer = factory(User::class)->create();
        $customer->assignRole('customer');

        $forbidden = $this->withHeaders($this->authHeadersFor($customer))
            ->getJson('/api/v1/admin/rewards');

        $forbidden->assertStatus(403)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson(['message' => 'Forbidden.']);
    }

    public function testAuthEndpointAppliesRateLimiting()
    {
        for ($i = 0; $i < 15; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'missing@example.com',
                'password' => 'invalid-pass',
            ])->assertStatus(401);
        }

        $throttled = $this->postJson('/api/v1/auth/login', [
            'email' => 'missing@example.com',
            'password' => 'invalid-pass',
        ]);

        $throttled->assertStatus(429)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson(['message' => 'Too Many Attempts.']);
    }
}
