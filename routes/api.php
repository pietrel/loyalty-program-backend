<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->namespace('Api\V1')->group(function () {
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('health', function () {
            return response()->json(['status' => 'ok']);
        });

        Route::get('tiers', 'TierController@index');
        Route::get('tiers/{tier}', 'TierController@show');

        Route::get('rewards', 'RewardController@index');
        Route::get('rewards/{reward}', 'RewardController@show');
    });

    Route::prefix('auth')->group(function () {
        Route::middleware('throttle:15,1')->group(function () {
            Route::post('register', 'AuthController@register');
            Route::post('login', 'AuthController@login');
        });

        Route::middleware(['throttle:60,1', 'auth:api'])->group(function () {
            Route::post('logout', 'AuthController@logout');
            Route::post('refresh', 'AuthController@refresh');
        });
    });

    Route::middleware(['throttle:60,1', 'auth:api'])->group(function () {
        Route::get('profile', 'ProfileController@show');
        Route::put('profile', 'ProfileController@update');

        Route::prefix('points')->group(function () {
            Route::get('transactions', 'PointsController@index');
            Route::post('receipts', 'PointsController@submitReceipt');
            Route::post('check-ins', 'PointsController@checkIn');
            Route::post('promo-codes', 'PointsController@redeemPromoCode');
        });

        Route::post('rewards/{reward}/redeem', 'RedemptionController@store');
        Route::get('redemptions', 'RedemptionController@index');
        Route::get('redemptions/{redemption}', 'RedemptionController@show');

        Route::prefix('merchant')->middleware('role:admin|merchant')->group(function () {
            Route::post('vouchers/verify', 'MerchantVoucherController@verify');
            Route::post('vouchers/redeem', 'MerchantVoucherController@redeem');
        });

        Route::prefix('admin')->namespace('Admin')->middleware('role:admin')->group(function () {
            Route::apiResource('rewards', 'RewardController');
            Route::apiResource('tiers', 'TierController');
        });
    });
});
