<?php

use App\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved', 'role:admin|super_admin'])->group(function () {
    Route::get('/admin/categories', [CategoryController::class, 'index']);
    Route::post('/admin/categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::post('/admin/categories', [CategoryController::class, 'save']);
    Route::put('/admin/categories/{category}', [CategoryController::class, 'save']);
    Route::delete('/admin/categories/{category}', [CategoryController::class, 'delete']);
});

Route::middleware(['auth', 'approved', 'role:teacher'])->group(function () {
    Route::get('/account/teacher-profile/cities', [\App\Http\Controllers\InstructorProfileController::class, 'cities'])->middleware('throttle:30,1');
    Route::get('/account/teacher-profile', [\App\Http\Controllers\InstructorProfileController::class, 'show']);
    Route::put('/account/teacher-profile', [\App\Http\Controllers\InstructorProfileController::class, 'save']);
    Route::post('/account/teacher-profile/photo', [\App\Http\Controllers\InstructorProfileController::class, 'photo'])->name('instructor.photo');
});
Route::middleware(['auth', 'approved', 'role:admin|super_admin'])->group(function () {
    Route::get('/admin/instructor-profiles', [\App\Http\Controllers\InstructorProfileController::class, 'index']);
    Route::post('/admin/instructor-profiles/{profile}/moderate', [\App\Http\Controllers\InstructorProfileController::class, 'moderate'])->name('instructor.moderate');
});

Route::middleware(['auth', 'approved'])->prefix('admin/course-builder/{program}')->group(function () {
    Route::patch('/extras', [\App\Http\Controllers\CourseParityController::class, 'extras']);
    Route::post('/attachments/{lesson}', [\App\Http\Controllers\CourseParityController::class, 'attachment']);
    Route::delete('/attachments/{lesson}/{file}', [\App\Http\Controllers\CourseParityController::class, 'attachment']);
    Route::post('/images', [\App\Http\Controllers\CourseParityController::class, 'image']);
});
