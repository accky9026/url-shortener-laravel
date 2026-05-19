<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ShortUrlController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);

// Accept invitation (no auth needed)
Route::post('/invitations/accept/{token}', [InvitationController::class, 'accept']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Companies (SuperAdmin only)
    Route::apiResource('companies', CompanyController::class);

    // Invitations
    Route::get('/invitations', [InvitationController::class, 'index']);
    Route::post('/invitations', [InvitationController::class, 'store']);
    Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy']);

    // Short URLs
    Route::apiResource('short-urls', ShortUrlController::class);

    // Resolve short URL (authenticated only — not publicly resolvable)
    Route::get('/resolve/{code}', [ShortUrlController::class, 'resolve']);
});
