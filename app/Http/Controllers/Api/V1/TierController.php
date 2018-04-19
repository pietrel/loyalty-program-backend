<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TierResource;
use App\Models\Tier;

class TierController extends Controller
{
    public function index()
    {
        $tiers = Tier::orderBy('min_points', 'asc')->get();

        return TierResource::collection($tiers);
    }

    public function show(Tier $tier)
    {
        return new TierResource($tier);
    }
}
