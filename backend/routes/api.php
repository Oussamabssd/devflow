<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationMemberController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Guest authentication routes
Route::middleware('guest')->group(function () {
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
});

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);

    Route::post('/organizations', [OrganizationController::class, 'store']);
    Route::get('/organizations', [OrganizationController::class, 'index']);
    Route::get(
        '/organizations/{organization}/members',
        [OrganizationMemberController::class, 'index']
    );
    Route::post(
        '/organizations/{organization}/members',
        [OrganizationMemberController::class, 'store']
    );

    Route::patch(
        '/organizations/{organization}/members/{user}',
        [OrganizationMemberController::class, 'update']
    );

    Route::delete(
        '/organizations/{organization}/members/{user}',
        [OrganizationMemberController::class, 'destroy']
    );
});
