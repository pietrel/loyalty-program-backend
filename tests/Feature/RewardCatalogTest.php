<?php

namespace Tests\Feature;

use App\Models\Reward;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function testCatalogListsOnlyActiveNonExpiredRewardsWithPagination()
    {
        factory(Reward::class)->create(['title' => 'Coffee Voucher', 'points_cost' => 250, 'stock_quantity' => 10]);
        factory(Reward::class)->create(['title' => 'Mug Gift', 'points_cost' => 800, 'stock_quantity' => 0]);
        factory(Reward::class)->create(['title' => 'Inactive Item', 'is_active' => false]);
        factory(Reward::class)->create(['title' => 'Expired Item', 'valid_until' => Carbon::now()->subDay()]);

        $response = $this->getJson('/api/v1/rewards?per_page=10');

        $response->assertStatus(200)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function testCatalogSupportsMaxPointsInStockAndSearchFilters()
    {
        factory(Reward::class)->create(['title' => 'Espresso Shot', 'points_cost' => 200, 'stock_quantity' => 5]);
        factory(Reward::class)->create(['title' => 'Espresso Machine', 'points_cost' => 5000, 'stock_quantity' => 2]);
        factory(Reward::class)->create(['title' => 'Out of Stock Espresso', 'points_cost' => 150, 'stock_quantity' => 0]);

        $response = $this->getJson('/api/v1/rewards?max_points=500&in_stock=1&search=Espresso');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['title' => 'Espresso Shot']);
    }

    public function testSingleActiveRewardCanBeViewed()
    {
        $reward = factory(Reward::class)->create(['title' => 'Bakery Box', 'points_cost' => 400]);

        $response = $this->getJson('/api/v1/rewards/' . $reward->id);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $reward->id,
                    'title' => 'Bakery Box',
                    'points_cost' => 400,
                ],
            ]);
    }
}
