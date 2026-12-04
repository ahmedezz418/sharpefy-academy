<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\Admin\AcademyLaunchController;
use App\Http\Controllers\Guardian\ChildController;
use App\Http\Controllers\InsightController;
use App\Http\Controllers\MiniBriefController;
use App\Http\Controllers\OrganizationSpaceController;
use App\Http\Middleware\AcademyBlade;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PublicLocale;
use Illuminate\Support\Facades\Route;

Route::middleware(AcademyBlade::class)->group(function () {
    Route::prefix('{locale}')->where(['locale' => 'fr|en'])->middleware(PublicLocale::class)->withoutMiddleware(HandleInertiaRequests::class)->group(function () {
        foreach (['hubs', 'mini-briefs', 'method', 'founders', 'truth', 'team'] as $page) {
            Route::get('/'.$page, [AcademyController::class, 'page'])->defaults('page', $page);
        }
        Route::get('/contact', [AcademyController::class, 'page'])->defaults('page', 'contact');
        Route::get('/host/{code}',[\App\Http\Controllers\HostProgramController::class,'show']);
        Route::post('/contact', [AcademyController::class, 'contact'])->middleware('throttle:5,1');
        foreach (['poles' => 'hubs', 'methode' => 'method', 'fondateurs' => 'founders', 'verite' => 'truth', 'equipe' => 'team', 'tarifs' => 'pricing'] as $alias => $page) {
            Route::get('/'.$alias, [AcademyController::class, 'page'])->defaults('page', $page);
        }
        Route::post('/mini-briefs', [MiniBriefController::class, 'store'])->middleware('throttle:5,1');
        Route::get('/mini-briefs/{brief}', [MiniBriefController::class, 'show'])->middleware('signed')->name('academy.brief');
        Route::post('/mini-briefs/{brief}', [MiniBriefController::class, 'submit'])->middleware(['signed', 'throttle:5,1']);
    });
    Route::middleware(['auth', 'approved'])->withoutMiddleware(HandleInertiaRequests::class)->group(function () {
        Route::get('/guardian/consent/{child}', [ChildController::class, 'confirm'])->middleware(['role:guardian', 'signed'])->name('academy.parent-consent');
        Route::post('/academy/founders', [AcademyController::class, 'claim'])->middleware(['role:student', 'throttle:5,1']);
        Route::post('/academy/founders/cancel', [AcademyController::class, 'cancelFounder'])->middleware('role:student');
        Route::get('/passport', [AcademyController::class, 'passport'])->middleware('role:student');
        Route::post('/academy/evidence', [AcademyController::class, 'evidence'])->middleware(['role:student', 'throttle:10,1']);
        Route::post('/insight/start/{program}', [InsightController::class, 'start'])->middleware(['role:student', 'throttle:5,1']);
        Route::get('/insight/{attempt}', [InsightController::class, 'show'])->middleware('role:student');
        Route::post('/insight/{attempt}', [InsightController::class, 'submit'])->middleware(['role:student', 'throttle:5,1']);
        Route::post('/academy/organizations', [AcademyController::class, 'organization'])->middleware('throttle:5,1');
        Route::get('/spaces', [OrganizationSpaceController::class, 'index']);
        Route::get('/spaces/{organization}/host',[\App\Http\Controllers\HostProgramController::class,'index']);
        Route::post('/spaces/{organization}/host',[\App\Http\Controllers\HostProgramController::class,'create']);
        Route::post('/spaces/{organization}/host/{program}/content',[\App\Http\Controllers\HostProgramController::class,'content']);
        Route::post('/spaces/invitations/{member}/accept', [OrganizationSpaceController::class, 'accept'])->middleware('role:student');
        Route::post('/spaces/{organization}/members', [OrganizationSpaceController::class, 'add'])->middleware('throttle:5,1');
        Route::delete('/spaces/{organization}/members/{member}', [OrganizationSpaceController::class, 'remove']);
        Route::post('/spaces/{organization}/invoice', [OrganizationSpaceController::class, 'invoice']);
        Route::post('/academy/purchase/{code}', [AcademyController::class, 'purchase'])->middleware(['role:student', 'throttle:10,1']);
    });
    Route::prefix('admin/academy-launch')->middleware(['auth', 'approved', 'role:admin|super_admin'])->withoutMiddleware(HandleInertiaRequests::class)->group(function () {
        Route::get('/', [AcademyLaunchController::class, 'index']);
        Route::post('/content', [AcademyLaunchController::class, 'upload']);
        Route::get('/programs/{program}/questions', [InsightController::class, 'bank']);
        Route::post('/programs/{program}/questions', [InsightController::class, 'saveBank']);
        Route::post('/settings', [AcademyLaunchController::class, 'settings']);
        Route::post('/programs/{program}', [AcademyLaunchController::class, 'approve']);
        Route::post('/programs/{program}/content', [AcademyLaunchController::class, 'content']);
        Route::post('/evidence/{evidence}', [AcademyLaunchController::class, 'review']);
        Route::post('/journal', [AcademyLaunchController::class, 'journal']);
        Route::post('/paths/{path}', [AcademyLaunchController::class, 'path']);
        Route::post('/organizations/{organization}', [AcademyLaunchController::class, 'organization']);
        Route::get('/organizations/{organization}/proof', [AcademyLaunchController::class, 'proof']);
        Route::get('/briefs/{brief}/image',[MiniBriefController::class, 'image']);
    });

});
