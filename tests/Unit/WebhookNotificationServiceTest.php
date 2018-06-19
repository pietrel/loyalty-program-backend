<?php

namespace Tests\Unit;

use App\Models\Tier;
use App\Services\WebhookNotificationService;
use App\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

class WebhookNotificationServiceTest extends TestCase
{
    public function testSendsTierUpgradePayloadWhenWebhookConfigured()
    {
        config(['loyalty.tier_webhook_url' => 'https://hooks.example.test/loyalty']);

        $history = [];
        $mock = new MockHandler([new Response(200, [], '{"ok":true}')]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        $service = new WebhookNotificationService(new Client(['handler' => $stack]));

        $user = new User(['email' => 'gold@example.com', 'points_balance' => 5200]);
        $user->id = 42;
        $tier = new Tier(['name' => 'Gold', 'multiplier' => 1.50]);
        $tier->id = 3;

        $sent = $service->notifyTierUpgrade($user, $tier);

        $this->assertTrue($sent);
        $this->assertCount(1, $history);

        $payload = json_decode((string) $history[0]['request']->getBody(), true);
        $this->assertSame('tier.upgraded', $payload['event']);
        $this->assertSame(42, $payload['user_id']);
        $this->assertSame('Gold', $payload['tier']['name']);
    }

    public function testSkipsDispatchWhenWebhookUrlNotConfigured()
    {
        config(['loyalty.tier_webhook_url' => null]);

        $service = new WebhookNotificationService();
        $user = new User(['email' => 'member@example.com']);
        $tier = new Tier(['name' => 'Silver', 'multiplier' => 1.25]);

        $this->assertFalse($service->notifyTierUpgrade($user, $tier));
    }
}
