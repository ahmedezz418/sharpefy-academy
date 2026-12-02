<?php

use App\Http\Controllers\ExamController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/teaching/question-bank', [\App\Http\Controllers\QuestionBankController::class, 'index']);
    Route::post('/teaching/question-bank', [\App\Http\Controllers\QuestionBankController::class, 'store'])->middleware('throttle:30,1');
    Route::delete('/teaching/question-bank/{item}', [\App\Http\Controllers\QuestionBankController::class, 'destroy']);
    Route::put('/teaching/question-bank/{item}', [\App\Http\Controllers\QuestionBankController::class, 'update']);
    Route::get('/teaching/exams/create', [ExamController::class, 'create']);
    Route::post('/teaching/exams', [ExamController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/teaching/exams/{exam}/edit', [ExamController::class, 'edit']);
    Route::put('/teaching/exams/{exam}', [ExamController::class, 'update'])->middleware('throttle:30,1');
    Route::post('/teaching/exams/{exam}/state', [ExamController::class, 'state'])->middleware('throttle:30,1');
    Route::get('/exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
    Route::post('/exams/{exam}/submit', [ExamController::class, 'submit'])->middleware('throttle:10,1');
    Route::post('/exams/{exam}/start', [ExamController::class, 'start'])->middleware('throttle:20,1');
    Route::put('/exams/{exam}/answers', [ExamController::class, 'autosave'])->middleware('throttle:120,1');
    Route::post('/teaching/exams/{exam}/retake', [ExamController::class, 'retake'])->middleware('throttle:20,1');
    Route::get('/exams/{exam}/results/{attempt}', [ExamController::class, 'result'])->name('exams.result');
});
