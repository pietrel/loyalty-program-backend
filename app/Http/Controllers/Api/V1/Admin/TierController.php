<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTierRequest;
use App\Http\Requests\Admin\UpdateTierRequest;
use App\Http\Resources\TierResource;
use App\Models\Tier;

class TierController extends Controller
{
    public function index()
    {
        $tiers = Tier::orderBy('min_points', 'asc')->get();

        return TierResource::collection($tiers);
    }

    public function store(StoreTierRequest $request)
    {
        $tier = Tier::create($request->only([
            'name',
            'min_points',
            'multiplier',
            'perks',
        ]));

        return (new TierResource($tier))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tier $tier)
    {
        return new TierResource($tier);
    }

    public function update(UpdateTierRequest $request, Tier $tier)
    {
        $tier->update($request->only([
            'name',
            'min_points',
            'multiplier',
            'perks',
        ]));

        return new TierResource($tier->fresh());
    }

    public function destroy(Tier $tier)
    {
        $tier->delete();

        return response()->json(null, 204);
    }
}
