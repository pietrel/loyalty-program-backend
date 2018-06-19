<?php

namespace App\Services;

use App\Models\Tier;
use App\User;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class WebhookNotificationService
{
    protected $client;

    public function __construct(Client $client = null)
    {
        $this->client = $client ?: new Client(['timeout' => 5.0]);
    }

    public function notifyTierUpgrade(User $user, Tier $newTier)
    {
        $url = config('loyalty.tier_webhook_url');

        if (empty($url)) {
            return false;
        }

        try {
            $response = $this->client->request('POST', $url, [
                'json' => [
                    'event' => 'tier.upgraded',
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'tier' => [
                        'id' => $newTier->id,
                        'name' => $newTier->name,
                        'multiplier' => (float) $newTier->multiplier,
                    ],
                    'points_balance' => (int) $user->points_balance,
                ],
            ]);

            return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300;
        } catch (GuzzleException $exception) {
            Log::warning('Tier upgrade webhook dispatch failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
