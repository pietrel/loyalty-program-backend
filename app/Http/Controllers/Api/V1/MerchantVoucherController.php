<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyVoucherRequest;
use App\Http\Resources\RedemptionResource;
use App\Services\RedemptionService;

class MerchantVoucherController extends Controller
{
    protected $redemptionService;

    public function __construct(RedemptionService $redemptionService)
    {
        $this->redemptionService = $redemptionService;
    }

    public function verify(VerifyVoucherRequest $request)
    {
        $redemption = $this->redemptionService->verifyVoucher($request->input('voucher_code'));

        return response()->json([
            'valid' => $redemption->status === 'pending' && ! $redemption->isExpired(),
            'redemption' => new RedemptionResource($redemption),
        ]);
    }

    public function redeem(VerifyVoucherRequest $request)
    {
        $verifier = auth('api')->user();
        $redemption = $this->redemptionService->useVoucher($request->input('voucher_code'), $verifier);

        return response()->json([
            'message' => 'Voucher redeemed successfully.',
            'redemption' => new RedemptionResource($redemption),
        ]);
    }
}
