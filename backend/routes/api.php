<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\PreviewController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SeoController;
use App\Http\Controllers\Api\V1\SiteController;
use App\Http\Controllers\Api\V1\TaxonomyController;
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
    Route::get('/menus/{key}', [MenuController::class, 'show'])->name('api.v1.menus.show');
    Route::get('/home', HomeController::class)->name('api.v1.home');
    Route::get('/profile', ProfileController::class)->name('api.v1.profile');

    Route::get('/posts', [PostController::class, 'index'])->name('api.v1.posts.index');
    Route::get('/posts/archive', [PostController::class, 'archive'])->name('api.v1.posts.archive');
    Route::get('/posts/{slug}', [PostController::class, 'show'])->name('api.v1.posts.show');

    Route::get('/categories', [TaxonomyController::class, 'categories'])->name('api.v1.categories.index');
    Route::get('/categories/{scope}/{slug}', [TaxonomyController::class, 'showCategory'])->name('api.v1.categories.show');
    Route::get('/tags', [TaxonomyController::class, 'tags'])->name('api.v1.tags.index');
    Route::get('/tags/{slug}', [TaxonomyController::class, 'showTag'])->name('api.v1.tags.show');

    Route::get('/pages/{slug}', [PageController::class, 'show'])->name('api.v1.pages.show');

    Route::get('/sitemap', [SeoController::class, 'sitemap'])->name('api.v1.sitemap');
    Route::get('/feed', [SeoController::class, 'feed'])->name('api.v1.feed');
    Route::get('/redirects', [SeoController::class, 'redirects'])->name('api.v1.redirects');
});

Route::middleware(['auth:sanctum', 'signed'])->group(function (): void {
    Route::get('/preview/{type}/{id}', [PreviewController::class, 'show'])->name('api.v1.preview');
});
