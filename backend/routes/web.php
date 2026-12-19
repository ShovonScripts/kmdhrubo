<?php

declare(strict_types=1);

use App\Http\Controllers\AdminApi\AnalyticsController;
use App\Http\Controllers\AdminApi\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->prefix('admin-api')->name('admin-api.')->group(function (): void {
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media/upload', [MediaController::class, 'upload'])->name('media.upload');

    Route::get('/analytics/overview', [AnalyticsController::class, 'overview'])->name('analytics.overview');
    Route::get('/analytics/realtime', [AnalyticsController::class, 'realtime'])->name('analytics.realtime');
});
