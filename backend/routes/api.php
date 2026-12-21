<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AchievementController;
use App\Http\Controllers\Api\V1\CollectController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\LiveEventController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\NewsletterController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\PhotographyController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\PreviewController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublicationController;
use App\Http\Controllers\Api\V1\ResearchController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SeoController;
use App\Http\Controllers\Api\V1\SiteController;
use App\Http\Controllers\Api\V1\TalkShowController;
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

    Route::get('/talk-shows', [TalkShowController::class, 'index'])->name('api.v1.talk-shows.index');
    Route::get('/talk-shows/{slug}', [TalkShowController::class, 'show'])->name('api.v1.talk-shows.show');

    Route::get('/live-events', [LiveEventController::class, 'index'])->name('api.v1.live-events.index');
    Route::get('/live-events/{slug}', [LiveEventController::class, 'show'])->name('api.v1.live-events.show');

    Route::get('/publications', [PublicationController::class, 'index'])->name('api.v1.publications.index');
    Route::get('/publications/outlets', [PublicationController::class, 'outlets'])->name('api.v1.publications.outlets');

    Route::get('/research', [ResearchController::class, 'index'])->name('api.v1.research.index');
    Route::get('/research/{slug}', [ResearchController::class, 'show'])->name('api.v1.research.show');
    Route::get('/research/{slug}/files/{ulid}/download', [ResearchController::class, 'download'])->name('api.v1.research.download');

    Route::get('/photography/albums', [PhotographyController::class, 'albums'])->name('api.v1.photography.albums');
    Route::get('/photography/albums/{slug}', [PhotographyController::class, 'showAlbum'])->name('api.v1.photography.albums.show');
    Route::get('/photography/photos', [PhotographyController::class, 'photos'])->name('api.v1.photography.photos');
    Route::get('/photography/photos/{slug}', [PhotographyController::class, 'showPhoto'])->name('api.v1.photography.photos.show');

    Route::get('/achievements', [AchievementController::class, 'index'])->name('api.v1.achievements.index');

    Route::get('/categories', [TaxonomyController::class, 'categories'])->name('api.v1.categories.index');
    Route::get('/categories/{scope}/{slug}', [TaxonomyController::class, 'showCategory'])->name('api.v1.categories.show');
    Route::get('/tags', [TaxonomyController::class, 'tags'])->name('api.v1.tags.index');
    Route::get('/tags/{slug}', [TaxonomyController::class, 'showTag'])->name('api.v1.tags.show');

    Route::get('/pages/{slug}', [PageController::class, 'show'])->name('api.v1.pages.show');

    Route::get('/search', SearchController::class)->name('api.v1.search');
    Route::get('/contact/options', [ContactController::class, 'options'])->name('api.v1.contact.options');

    Route::get('/sitemap', [SeoController::class, 'sitemap'])->name('api.v1.sitemap');
    Route::get('/feed', [SeoController::class, 'feed'])->name('api.v1.feed');
    Route::get('/redirects', [SeoController::class, 'redirects'])->name('api.v1.redirects');
});

Route::middleware('throttle:contact')->group(function (): void {
    Route::post('/contact', [ContactController::class, 'store'])->name('api.v1.contact.store');
});

Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('api.v1.newsletter.subscribe');
Route::post('/newsletter/confirm', [NewsletterController::class, 'confirm'])->name('api.v1.newsletter.confirm');
Route::post('/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'])->name('api.v1.newsletter.unsubscribe');

Route::post('/collect', CollectController::class)->name('api.v1.collect');

Route::middleware(['auth:sanctum', 'signed'])->group(function (): void {
    Route::get('/preview/{type}/{id}', [PreviewController::class, 'show'])->name('api.v1.preview');
});
