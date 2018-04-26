<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckInRequest;
use App\Http\Requests\RedeemPromoCodeRequest;
use App\Http\Requests\SubmitReceiptRequest;
use App\Http\Resources\CheckInResource;
use App\Http\Resources\PointTransactionResource;
use App\Http\Resources\TierResource;
use App\Services\PointsService;
use Illuminate\Http\Request;

class PointsController extends Controller
{
    protected $pointsService;

    public function __construct(PointsService $pointsService)
    {
        $this->pointsService = $pointsService;
    }

    public function index(Request $request)
    {
        $user = auth('api')->user();
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = $user->pointTransactions()->orderBy('id', 'desc');

        $type = $request->query('type');
        if (in_array($type, ['earn', 'redeem', 'expire', 'bonus'], true)) {
            $query->where('type', $type);
        }

        return PointTransactionResource::collection($query->paginate($perPage));
    }

    public function submitReceipt(SubmitReceiptRequest $request)
    {
        $user = auth('api')->user();

        $transaction = $this->pointsService->earnFromReceipt(
            $user,
            $request->input('spend_amount'),
            $request->input('reference_id'),
            $request->input('description')
        );

        $user->load('tier');

        return response()->json([
            'transaction' => new PointTransactionResource($transaction),
            'points_balance' => (int) $user->points_balance,
            'tier' => $user->tier ? new TierResource($user->tier) : null,
        ], 201);
    }

    public function checkIn(CheckInRequest $request)
    {
        $user = auth('api')->user();

        $result = $this->pointsService->recordCheckIn(
            $user,
            $request->input('location_code')
        );

        $user->load('tier');

        return response()->json([
            'check_in' => new CheckInResource($result['check_in']),
            'transaction' => new PointTransactionResource($result['transaction']),
            'points_balance' => (int) $user->points_balance,
            'tier' => $user->tier ? new TierResource($user->tier) : null,
        ], 201);
    }

    public function redeemPromoCode(RedeemPromoCodeRequest $request)
    {
        $user = auth('api')->user();

        $transaction = $this->pointsService->redeemPromoCode(
            $user,
            $request->input('code')
        );

        $user->load('tier');

        return response()->json([
            'transaction' => new PointTransactionResource($transaction),
            'points_balance' => (int) $user->points_balance,
            'tier' => $user->tier ? new TierResource($user->tier) : null,
        ], 201);
    }
}
