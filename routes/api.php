<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TranslationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// -------------------------------------------------------------
// PUBLIC ROUTES
// -------------------------------------------------------------

// Authentication
Route::post('/login', [AuthController::class, 'login']);

// Public Export Endpoint
Route::get('/translations/export', [TranslationController::class, 'export']);


// -------------------------------------------------------------
// PROTECTED ROUTES (Requires Bearer Token)
// -------------------------------------------------------------
Route::middleware('auth:sanctum')->group(function () {

    // Auth Management
    Route::post('/logout', [AuthController::class, 'logout']);

    // Translation Management
    Route::get('/translations', [TranslationController::class, 'index']);
    Route::post('/translations', [TranslationController::class, 'store']);

});
