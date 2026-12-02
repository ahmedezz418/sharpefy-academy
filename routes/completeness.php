<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{CourseCommunityController as Community, SiteEditorController as Editor, PlatformOperationsController as Ops};
use App\Http\Controllers\PublicCompletenessController as Discovery;

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/admin/course-builder/{program}/images/{kind}/{index?}', [Discovery::class, 'studioImage'])->where(['kind' => 'share_image|gallery', 'index' => '[0-9]+']);
    Route::get('/saved-courses', [Community::class, 'saved']);
    Route::put('/saved-courses/{program}', [Community::class, 'save']);
    Route::get('/continue-learning', [Community::class, 'continuing']);
    Route::post('/courses/{program}/reviews', [Community::class, 'review'])->middleware('throttle:10,1');
    Route::get('/courses/{program}/questions', [Community::class, 'questions']);
    Route::post('/courses/{program}/questions', [Community::class, 'ask'])->middleware('throttle:10,1');
    Route::put('/course-questions/{question}', [Community::class, 'answer'])->middleware('throttle:30,1');
    Route::prefix('admin')->group(function () {
        Route::get('/reviews', [Community::class, 'reviews']);
        Route::post('/reviews/{review}/moderate', [Community::class, 'moderate']);
        Route::match(['GET', 'PUT'], '/settings', [Editor::class, 'settings']);
        Route::match(['GET', 'PUT'], '/home-sections', [Editor::class, 'home']);
        Route::get('/pages', [Editor::class, 'pages']);
        Route::post('/pages/{slug}/drafts', [Editor::class, 'draft']);
        Route::post('/pages/{page}/publish', [Editor::class, 'publish']);
        Route::match(['GET', 'PUT'], '/notification-templates', [Editor::class, 'templates']);
        Route::post('/notification-templates/preview', [Editor::class, 'preview']);
        Route::delete('/notification-templates/{template}', [Editor::class, 'resetTemplate']);
        Route::get('/reports', [Ops::class, 'reports']);
        Route::get('/audit', [Ops::class, 'audit']);
        Route::get('/roles', [Ops::class, 'roles']);
        Route::post('/roles', [Ops::class, 'saveRole']);
        Route::put('/roles/{role}', [Ops::class, 'saveRole']);
        Route::put('/staff/{user}/role', [Ops::class, 'assignRole']);
        Route::get('/users/export', [Ops::class, 'exportUsers']);
        Route::get('/users/import', [Ops::class, 'importPage']);
        Route::post('/users/import', [Ops::class, 'importUsers'])->middleware('throttle:5,1');
    });
});

Route::prefix('{locale}')->where(['locale' => 'ar|en|fr'])->middleware(\App\Http\Middleware\PublicLocale::class)->group(function () {
    Route::get('/instructors/map', [Discovery::class, 'map']);
    Route::get('/instructors', [Discovery::class, 'instructors']);
    Route::get('/instructors/{slug}', [Discovery::class, 'instructor']);
    Route::middleware(\App\Http\Middleware\CachePublicPage::class)->group(function () {
        Route::get('/categories', [Discovery::class, 'categories']);
        Route::get('/categories/{slug}', [Discovery::class, 'category']);
    });
    Route::get('/category-images/{id}', [Discovery::class, 'categoryImage'])->whereNumber('id');
    Route::get('/programs/{slug}/cover', [Discovery::class, 'cover']);
    Route::get('/programs/{slug}/preview/{lesson}', [Discovery::class, 'preview'])->whereNumber('lesson');
    Route::get('/programs/{slug}/preview/{lesson}/files/{file}', [Discovery::class, 'previewFile'])->whereNumber(['lesson','file']);
});

// Read contracts, independent of A's eventual Blade composition. No personal identifiers.
Route::prefix('{locale}/data')->where(['locale' => 'ar|en|fr'])->middleware(\App\Http\Middleware\PublicLocale::class)->group(function () {
    Route::get('/site', fn () => response()->json(['settings' => app(\App\Services\SiteSettings::class)->publicData(), 'sections' => app(\App\Services\SiteEditor::class)->publicHome()]));
    Route::get('/pages/{slug}', function (string $locale, string $slug) { $page = app(\App\Services\SiteEditor::class)->publicPage($slug); abort_unless($page, 404); return response()->json($page); });
    Route::get('/courses/{slug}/community', function (string $locale, string $slug) {
        $p = \App\Support\PublicSite::programs()->where('slug', $slug)->firstOrFail();
        return response()->json(app(\App\Services\CourseCommunity::class)->publicReviews($p) + ['faqs' => \App\Models\CourseQuestion::where('program_id', $p->id)->where('published', true)->orderBy('id')->limit(50)->get(['faq'])->map(fn ($q) => $q->faq[$locale] ?? null)->filter()->values()]);
    });
    Route::get('/instructors/{profile}/rating', function (string $locale, int $profile) {
        $p = \App\Models\InstructorProfile::publiclyVisible()->findOrFail($profile); return response()->json(app(\App\Services\CourseCommunity::class)->instructorRating($p->user_id));
    });
});
