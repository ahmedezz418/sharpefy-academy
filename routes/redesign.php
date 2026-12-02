<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\CourseBuilderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved'])->prefix('assistant')->name('assistant.')->group(function () {
    Route::get('/', [AssistantController::class, 'index'])->name('index');
    Route::put('/consent', [AssistantController::class, 'consent'])->middleware('throttle:10,1,assistant-consent:')->name('consent');
    Route::get('/conversations/{conversation}', [AssistantController::class, 'show'])->name('show');
    Route::post('/stream', [AssistantController::class, 'stream'])->middleware('throttle:10,1,assistant-stream:')->name('stream');
});

Route::middleware(['auth', 'approved', 'role:admin|super_admin|teacher'])->prefix('admin/course-builder')->name('builder.')->group(function () {
    Route::get('/templates', [CourseBuilderController::class, 'templates'])->name('templates');
    Route::post('/', [CourseBuilderController::class, 'store'])->name('store');
    Route::get('/{program}', [CourseBuilderController::class, 'show'])->name('show');
    Route::patch('/{program}', [CourseBuilderController::class, 'autosave'])->name('autosave');
    Route::post('/{program}/structure', [CourseBuilderController::class, 'structure'])->name('structure');
    Route::post('/{program}/lessons', [CourseBuilderController::class, 'lesson'])->name('lesson.store');
    Route::post('/{program}/lessons/{lesson}', [CourseBuilderController::class, 'lesson'])->name('lesson.update');
    Route::post('/{program}/cover', [CourseBuilderController::class, 'cover'])->name('cover');
    Route::get('/{program}/cover', [CourseBuilderController::class, 'coverFile'])->name('cover.file');
    Route::post('/{program}/duplicate', [CourseBuilderController::class, 'duplicate'])->name('duplicate');
    Route::post('/{program}/transition', [CourseBuilderController::class, 'transition'])->name('transition');
    Route::post('/{program}/schedule', [CourseBuilderController::class, 'schedule'])->name('schedule');
    Route::post('/{program}/pricing', [CourseBuilderController::class, 'pricing'])->name('pricing');
    Route::get('/{program}/preview', [CourseBuilderController::class, 'preview'])->name('preview');
});
