<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\EmailOtpController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'Register']);
    Route::get('/category', [CategoryController::class, 'all']);
    Route::post('/login', [AuthController::class, 'Login']);
    Route::get('/sub-category', [SubCategoryController::class, 'all']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/otp/send', [EmailOtpController::class, 'send'])->middleware('throttle:5,1');
        Route::post('/otp/verify', [EmailOtpController::class, 'verify'])->middleware('throttle:5,1');
        Route::post('/products', [ProductController::class, 'store'])->middleware('verified.email');
        Route::post('/user', [UserController::class, 'update']);
        Route::post('/logout', [AuthController::class, 'Logout']);
        Route::get('/user', function (Request $request) {
            return $request->user()->load('DeliveryAddress');
        });

        Route::get('/delivery-address', [AddressController::class, 'index']);
        Route::post('/delivery-address', [AddressController::class, 'store']);
        Route::put('/delivery-address/{id}/choose', [AddressController::class, 'choose']);
        Route::delete('/delivery-address/{id}', [AddressController::class, 'destroy']);

        Route::middleware(['role:superadmin'])->group(function () {
            Route::post('/category', [CategoryController::class, 'store']);
            Route::get('/category/{id}', [CategoryController::class, 'show']);
            Route::put('/category/{id}', [CategoryController::class, 'update']);
            Route::delete('/category/{cat}', [CategoryController::class, 'delete']);

            Route::post('/sub-category', [SubCategoryController::class, 'store']);
            Route::get('/sub-category/{id}', [SubCategoryController::class, 'show']);
            Route::put('/sub-category/{id}', [SubCategoryController::class, 'update']);
            Route::delete('/sub-category/{cat}', [SubCategoryController::class, 'delete']);
        });
    });
});
