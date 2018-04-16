<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth('api')->user();
        $user->load('tier');

        return new UserResource($user);
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = auth('api')->user();
        $data = $request->only(['name', 'email', 'phone']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
        }

        $user->update($data);

        return new UserResource($user->fresh('tier'));
    }
}
