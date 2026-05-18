<?php

use App\Http\Controllers\Lecturer\ComplaintsController as LecturerComplaintsController;
use App\Http\Controllers\Lecturer\LecturerMarksController;
use App\Http\Controllers\Lecturer\LecturerOfferingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:lecturer'])
    ->prefix('teaching')
    ->name('teaching.')
    ->group(function () {
        Route::get('/', [LecturerOfferingController::class, 'index'])->name('index');
        Route::get('/{offering}/marks', [LecturerMarksController::class, 'edit'])->name('marks.edit');
        Route::post('/{offering}/marks', [LecturerMarksController::class, 'save'])->name('marks.save');
        Route::post('/{offering}/marks/import', [LecturerMarksController::class, 'import'])->name('marks.import');
        Route::post('/{offering}/submit', [LecturerMarksController::class, 'submit'])->name('marks.submit');

        Route::name('complaints.')->group(function () {
            Route::get('/complaints', [LecturerComplaintsController::class, 'index'])->name('index');
            Route::get('/complaints/{complaint}', [LecturerComplaintsController::class, 'show'])->name('show');
            Route::patch('/complaints/{complaint}', [LecturerComplaintsController::class, 'update'])->name('update');
        });
    });
