<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaveApprovalController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('leave', LeaveRequestController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->parameters(['leave' => 'leaveRequest']);

    Route::patch('/leave/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])->name('leave.cancel');
    Route::patch('/leave/{leaveRequest}/approve', [LeaveApprovalController::class, 'approve'])->name('leave.approve');
    Route::patch('/leave/{leaveRequest}/reject', [LeaveApprovalController::class, 'reject'])->name('leave.reject');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
