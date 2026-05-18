<?php

use App\Http\Controllers\Director\ComplaintsController as DirectorComplaintsController;
use App\Http\Controllers\Director\DirectorApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:director'])
    ->prefix('approvals')
    ->name('approvals.')
    ->group(function () {
        Route::get('/', [DirectorApprovalController::class, 'index'])->name('index');
        Route::post('batch-approve', [DirectorApprovalController::class, 'batchApprove'])->name('batch-approve');
        Route::get('/complaints', [DirectorComplaintsController::class, 'index'])->name('complaints.index');
        Route::get('/{offering}', [DirectorApprovalController::class, 'show'])->name('show');
        Route::post('/{offering}/approve', [DirectorApprovalController::class, 'approve'])->name('approve');
        Route::post('/{offering}/reject', [DirectorApprovalController::class, 'reject'])->name('reject');
    });
