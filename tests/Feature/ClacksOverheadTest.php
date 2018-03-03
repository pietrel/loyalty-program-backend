<?php

namespace Tests\Feature;

use Tests\TestCase;

class ClacksOverheadTest extends TestCase
{
    public function testApiResponsesIncludeClacksOverheadHeader()
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertJson(['status' => 'ok'])
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett');
    }
}
