<?php

use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\FormController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Middleware\SetApiLanguage;
use Illuminate\Support\Facades\Route;

/*
 * API du site public (préfixe /api, voir bootstrap/app.php).
 * Toutes les routes acceptent ?lang=fr|en.
 */
Route::middleware(SetApiLanguage::class)->group(function () {
    Route::get('settings', [ContentController::class, 'settings']);
    Route::get('pages', [ContentController::class, 'pageByPath']);
    Route::get('pages/{slug}', [ContentController::class, 'page']);

    Route::get('news', [ContentController::class, 'news']);
    Route::get('news/{slug}', [ContentController::class, 'newsShow']);

    Route::get('domains', [ContentController::class, 'domains']);
    Route::get('domains/{slug}', [ContentController::class, 'domainShow']);

    Route::get('projects', [ContentController::class, 'projects']);
    Route::get('projects/{slug}', [ContentController::class, 'projectShow']);

    Route::get('regions', [ContentController::class, 'regions']);
    Route::get('regions/{slug}', [ContentController::class, 'regionShow']);

    Route::get('focal-points', [ContentController::class, 'focalPoints']);

    Route::get('policies', [ContentController::class, 'policies']);
    Route::get('policies/{slug}', [ContentController::class, 'policyShow']);

    Route::get('team', [ContentController::class, 'team']);

    Route::get('associations', [CollectionController::class, 'associations']);
    Route::get('events', [CollectionController::class, 'events']);
    Route::get('events/{slug}', [CollectionController::class, 'eventShow']);
    Route::get('documents', [CollectionController::class, 'documents']);
    Route::get('albums', [CollectionController::class, 'albums']);
    Route::get('albums/{slug}', [CollectionController::class, 'albumShow']);
    Route::get('videos', [CollectionController::class, 'videos']);
    Route::get('press-articles', [CollectionController::class, 'pressArticles']);
    Route::get('search', [CollectionController::class, 'search']);

    Route::get('partners', [ContentController::class, 'partners']);
    Route::get('social-posts', [ContentController::class, 'socialPosts']);

    Route::middleware('throttle:forms')->group(function () {
        Route::post('forms/project-idea', [FormController::class, 'projectIdea']);
        Route::post('forms/membership', [FormController::class, 'membership']);
        Route::post('newsletter', [FormController::class, 'newsletter']);
    });
    Route::get('newsletter/unsubscribe/{token}', [FormController::class, 'unsubscribe']);

    // Mesure d'audience sans cookie (envoyée par navigator.sendBeacon)
    Route::middleware('throttle:stats')->prefix('stats')->group(function () {
        Route::post('view', [StatsController::class, 'view']);
        Route::post('leave', [StatsController::class, 'leave']);
        Route::post('event', [StatsController::class, 'event']);
    });
});
