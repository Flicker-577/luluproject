<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AcademicGroupController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', fn () => view('welcome'))->name('login');

Route::prefix('backend')->withoutMiddleware([PreventRequestForgery::class])->name('backend.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('guest')->name('register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('guest')->name('login');
    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/groups', [AcademicGroupController::class, 'index'])->name('groups.index');

    Route::middleware('auth')->group(function () {
        Route::get('/user', [AuthController::class, 'user'])->name('user');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
        Route::post('/groups', [AcademicGroupController::class, 'store'])->name('groups.store');
        Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');
        Route::get('/admin/dashboard', [DashboardController::class, 'admin'])->name('admin.dashboard');
        Route::get('/student/dashboard', [DashboardController::class, 'student'])->name('student.dashboard');
    });
});

Route::view('/{any}', 'welcome')->where('any', '.*');
