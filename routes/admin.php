<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::inertia('/', 'admin/dashboard')->name('dashboard');

        // Sprint 1 entity CRUDs will be wired here:
        // Route::resource('programmes', Admin\ProgrammeController::class);
        // Route::resource('semesters', Admin\SemesterController::class);
        // Route::resource('units', Admin\UnitController::class);
        // Route::resource('users', Admin\UserController::class);
        // Route::resource('students', Admin\StudentController::class);
        // Route::resource('unit-offerings', Admin\UnitOfferingController::class);
        // Route::resource('enrollments', Admin\EnrollmentController::class);
    });
