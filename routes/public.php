<?php

use App\Http\Controllers\PublicDiscoveryController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Middleware\CachePublicPage;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PublicLocale;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [PublicDiscoveryController::class, 'sitemap']);
Route::get('/robots.txt', [PublicDiscoveryController::class, 'robots']);
Route::prefix('{locale}')->where(['locale' => 'ar|en|fr'])->middleware(PublicLocale::class)->withoutMiddleware(HandleInertiaRequests::class)->group(function () {
    Route::get('/instructor-photos/{id}', [\App\Http\Controllers\CourseDiscoveryController::class, 'photo']);
    Route::get('/manifest.webmanifest', [PublicDiscoveryController::class, 'manifest']);
    Route::get('/offline', [PublicDiscoveryController::class, 'offline']);
    Route::get('/verify/{code?}', [PublicSiteController::class, 'verify'])->middleware('throttle:30,1');
    foreach (['contact', 'placement'] as $page) {
        Route::get('/'.$page, [PublicSiteController::class, 'page'])->defaults('page', $page);
    }
    // Reuse 005 validation, consent, private uploads, throttling and adult placement guard.
    Route::post('/forms/{form:slug}', [PublicSiteController::class, 'submitForm'])->middleware('throttle:5,1');
    Route::middleware(CachePublicPage::class)->group(function () {
        Route::get('/', [PublicSiteController::class, 'page']);
        Route::get('/programs', [PublicSiteController::class, 'programs']);
        Route::get('/programs/{slug}', [PublicSiteController::class, 'program']);
        Route::get('/pricing', [PublicSiteController::class, 'pricing']);
        Route::get('/policies/{policy}', [PublicSiteController::class, 'policy']);
        foreach (['about', 'methodology', 'children', 'teachers', 'faq'] as $page) {
            Route::get('/'.$page, [PublicSiteController::class, 'page'])->defaults('page', $page);
        }
    });
});
