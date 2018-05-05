<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RewardResource;
use App\Models\Reward;
use Illuminate\Http\Request;

class RewardController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = Reward::active();

        if ($request->filled('max_points')) {
            $query->where('points_cost', '<=', (int) $request->query('max_points'));
        }

        if (filter_var($request->query('in_stock'), FILTER_VALIDATE_BOOLEAN)) {
            $query->where('stock_quantity', '>', 0);
        }

        if ($request->filled('search')) {
            $term = '%' . $request->query('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        $rewards = $query->orderBy('points_cost', 'asc')->paginate($perPage);

        return RewardResource::collection($rewards);
    }

    public function show(Reward $reward)
    {
        if (! $reward->is_active || ($reward->valid_until !== null && $reward->valid_until->isPast())) {
            return response()->json(['message' => 'Reward not found.'], 404);
        }

        return new RewardResource($reward);
    }
}
