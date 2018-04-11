<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Tier;
use App\Services\PointsService;
use App\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    protected $pointsService;

    public function __construct(PointsService $pointsService)
    {
        $this->pointsService = $pointsService;
    }

    public function register(RegisterRequest $request)
    {
        $referrer = null;
        if ($request->filled('referral_code')) {
            $referrer = User::where('referral_code', $request->input('referral_code'))->first();
        }

        $baseTier = Tier::resolveForPoints(0);

        $user = User::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => Hash::make($request->input('password')),
            'phone' => $request->input('phone'),
            'referred_by' => $referrer ? $referrer->id : null,
            'tier_id' => $baseTier ? $baseTier->id : null,
        ]);

        if ($referrer) {
            $this->pointsService->awardReferralBonus($referrer, $user);
        }

        $user->load('tier');
        $token = auth('api')->login($user);

        return $this->respondWithToken($token, $user, 201);
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->only(['email', 'password']);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $user = auth('api')->user();
        $user->load('tier');

        return $this->respondWithToken($token, $user);
    }

    public function logout()
    {
        auth('api')->logout();

        return response()->json([
            'message' => 'Successfully logged out.',
        ]);
    }

    public function refresh()
    {
        $token = auth('api')->refresh();
        $user = auth('api')->user();
        $user->load('tier');

        return $this->respondWithToken($token, $user);
    }

    protected function respondWithToken($token, User $user = null, $status = 200)
    {
        $payload = [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ];

        if ($user) {
            $payload['user'] = new UserResource($user);
        }

        return response()->json($payload, $status);
    }
}
