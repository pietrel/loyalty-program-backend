<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RedemptionResource;
use App\Models\Redemption;
use App\Models\Reward;
use App\Services\RedemptionService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RedemptionController extends Controller
{
    protected $redemptionService;

    public function __construct(RedemptionService $redemptionService)
    {
        $this->redemptionService = $redemptionService;
    }

    public function index(Request $request)
    {
        $user = auth('api')->user();
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = $user->redemptions()->with('reward')->orderBy('id', 'desc');

        $status = $request->query('status');
        if ($status === Redemption::STATUS_PENDING) {
            $query->where('status', Redemption::STATUS_PENDING)
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', Carbon::now());
                });
        } elseif ($status === Redemption::STATUS_USED) {
            $query->where('status', Redemption::STATUS_USED);
        } elseif ($status === Redemption::STATUS_EXPIRED) {
            $query->where(function ($q) {
                $q->where('status', Redemption::STATUS_EXPIRED)
                    ->orWhere(function ($sub) {
                        $sub->where('status', Redemption::STATUS_PENDING)
                            ->whereNotNull('expires_at')
                            ->where('expires_at', '<=', Carbon::now());
                    });
            });
        }

        return RedemptionResource::collection($query->paginate($perPage));
    }

    public function show(Redemption $redemption)
    {
        $user = auth('api')->user();

        if ((int) $redemption->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $redemption->load('reward');

        return new RedemptionResource($redemption);
    }

    public function store(Reward $reward)
    {
        $user = auth('api')->user();
        $redemption = $this->redemptionService->redeem($user, $reward);

        return response()->json([
            'redemption' => new RedemptionResource($redemption),
            'points_balance' => (int) $user->points_balance,
        ], 201);
    }
}
