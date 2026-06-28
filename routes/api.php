<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\ParcelController;
use App\Http\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::get('health', fn () => ['status' => 'ok']);

    // Authenticated (Sanctum bearer token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('companies', [CompanyController::class, 'index']);
        Route::get('companies/{company:uuid}', [CompanyController::class, 'show']);
        Route::get('companies/{company:uuid}/assets', [AssetController::class, 'forCompany']);

        Route::get('assets', [AssetController::class, 'index']);
        Route::get('assets/{asset:uuid}', [AssetController::class, 'show']);

        // Config-driven board (Phase 3)
        Route::get('board/{view}/columns', [BoardController::class, 'columns']);
        Route::post('board/{view}/list', [BoardController::class, 'list']);

        // Sync engine visibility (Phase 2)
        Route::get('sync/sequences', [SyncController::class, 'sequences']);
        Route::get('sync/logs', [SyncController::class, 'logs']);

        // GIS (Phase 4)
        Route::get('parcels', [ParcelController::class, 'index']);
        Route::post('parcels/upload', [ParcelController::class, 'upload']);
        Route::get('assets/{asset:uuid}/parcels', [AssetController::class, 'parcels']);
        Route::put('assets/{asset:uuid}/parcels', [AssetController::class, 'setParcels']);
        Route::get('assets/{asset:uuid}/overlaps', [MapController::class, 'overlaps']);
        Route::get('map/assets', [MapController::class, 'assets']);
        Route::get('map/at', [MapController::class, 'at']);
    });
});
