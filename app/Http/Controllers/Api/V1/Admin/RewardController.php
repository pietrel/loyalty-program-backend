<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRewardRequest;
use App\Http\Requests\Admin\UpdateRewardRequest;
use App\Http\Resources\RewardResource;
use App\Models\Reward;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RewardController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $rewards = Reward::orderBy('id', 'desc')->paginate($perPage);

        return RewardResource::collection($rewards);
    }

    public function store(StoreRewardRequest $request)
    {
        $data = $request->only([
            'title',
            'description',
            'points_cost',
            'stock_quantity',
            'valid_until',
            'is_active',
        ]);

        if (! empty($data['valid_until'])) {
            $data['valid_until'] = Carbon::parse($data['valid_until']);
        }

        $reward = Reward::create($data);

        return (new RewardResource($reward))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Reward $reward)
    {
        return new RewardResource($reward);
    }

    public function update(UpdateRewardRequest $request, Reward $reward)
    {
        $data = $request->only([
            'title',
            'description',
            'points_cost',
            'stock_quantity',
            'valid_until',
            'is_active',
        ]);

        if (! empty($data['valid_until'])) {
            $data['valid_until'] = Carbon::parse($data['valid_until']);
        }

        $reward->update($data);

        return new RewardResource($reward->fresh());
    }

    public function destroy(Reward $reward)
    {
        if ($reward->redemptions()->exists()) {
            $reward->update(['is_active' => false]);

            return response()->json([
                'message' => 'Reward has existing redemptions and was deactivated.',
            ]);
        }

        $reward->delete();

        return response()->json(null, 204);
    }
}
