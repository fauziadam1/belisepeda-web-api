<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::post("/register", [AuthController::class, "Register"]);
    Route::post("/login", [AuthController::class, "Login"]);

    Route::middleware("auth:sanctum")->group(function () {
        Route::post("/user", [UserController::class, "update"]);

        Route::get("/delivery-address", [AddressController::class, "index"]);
        Route::post('/delivery-address', [AddressController::class, 'store']);
        Route::put('/delivery-address/{id}/choose', [AddressController::class, 'choose',]);
        Route::delete('/delivery-address/{id}', [AddressController::class, 'destroy']);

        Route::post("/logout", [AuthController::class, "Logout"]);
        Route::get("/user", function (Request $request) {
            return $request->user()->load("DeliveryAddress");
        });
    });
});
