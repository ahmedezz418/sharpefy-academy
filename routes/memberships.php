<?php

use App\Http\Controllers\MembershipController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved', 'role:student'])->group(function () {
    Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
    Route::post('/memberships/{plan}/checkout', [MembershipController::class, 'checkout'])->middleware('throttle:10,1')->name('memberships.checkout');
    Route::delete('/memberships/invoices/{invoice}', [MembershipController::class, 'discard'])->name('memberships.discard');
});
Route::middleware(['auth', 'approved', 'role:admin|super_admin'])->group(function () {
    Route::get('/admin/memberships', [MembershipController::class, 'admin'])->name('memberships.admin');
    Route::put('/admin/memberships/programs/{program}', [MembershipController::class, 'assign'])->name('memberships.assign');
});
