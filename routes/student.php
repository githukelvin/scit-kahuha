<?php

use App\Http\Controllers\Student\ComplaintsController as StudentComplaintsController;
use App\Http\Controllers\Student\StudentResultsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:student'])
    ->prefix('my')
    ->name('my.')
    ->group(function () {
        Route::get('/results', [StudentResultsController::class, 'index'])->name('results.default');
        Route::get('/results/{semester}', [StudentResultsController::class, 'index'])->name('results.show');
        Route::get('/results/{semester}/pdf', [StudentResultsController::class, 'pdf'])->name('results.pdf');

        Route::name('complaints.')->group(function () {
            Route::get('/complaints', [StudentComplaintsController::class, 'index'])->name('index');
            Route::get('/complaints/create', [StudentComplaintsController::class, 'create'])->name('create');
            Route::post('/complaints', [StudentComplaintsController::class, 'store'])->name('store');
        });
    });
