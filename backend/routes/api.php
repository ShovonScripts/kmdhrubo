<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SiteController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api-read')->group(function (): void {
    Route::get('/health', function (): JsonResponse {
        return response()->json([
            'data' => [
                'status' => 'ok',
                'service' => 'kmdhrubo-api',
                'version' => 'v1',
            ],
        ]);
    })->name('api.v1.health');

    Route::get('/site', SiteController::class)->name('api.v1.site');
    Route::get('/profile', ProfileController::class)->name('api.v1.profile');
});
