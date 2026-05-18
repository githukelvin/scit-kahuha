<?php

use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\NotificationsController;
use App\Http\Controllers\Admin\ProgrammeController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\UnitOfferingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::inertia('/', 'admin/dashboard')->name('dashboard');

        $only = ['index', 'store', 'update', 'destroy'];
        Route::resource('programmes', ProgrammeController::class)->only($only);
        Route::resource('semesters', SemesterController::class)->only($only);
        Route::resource('units', UnitController::class)->only($only);
        Route::resource('users', UserController::class)->only($only);
        Route::resource('students', StudentController::class)->only($only);
        Route::resource('unit-offerings', UnitOfferingController::class)->only($only);
        Route::resource('enrollments', EnrollmentController::class)->only($only);

        Route::get('notifications', [NotificationsController::class, 'index'])
            ->name('notifications.index');
    });
