<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WorkspaceController;
Route::middleware(['auth', 'approved', 'role:admin|super_admin'])->group(function () {
    Route::get('/workspace/tasks', [WorkspaceController::class, 'tasks']);
    Route::get('/workspace/views', [WorkspaceController::class, 'views']);
    Route::post('/workspace/views', [WorkspaceController::class, 'saveView'])->middleware('throttle:30,1');
    Route::delete('/workspace/views/{view}', [WorkspaceController::class, 'deleteView']);
    Route::post('/workspace/bulk/preview', [WorkspaceController::class, 'previewBulk'])->middleware('throttle:30,1');
    Route::post('/workspace/bulk/apply', [WorkspaceController::class, 'applyBulk'])->middleware('throttle:30,1');
    Route::get('/admin/users/{user}/workspace', [WorkspaceController::class, 'profile']);
    Route::post('/admin/programs/{program}/discovery', [WorkspaceController::class, 'discovery']);
});
Route::get('/teacher/workspace/week', [WorkspaceController::class, 'week'])->middleware(['auth', 'approved', 'role:teacher']);
