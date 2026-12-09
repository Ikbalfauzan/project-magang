<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ArchivedReklameController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReklameController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::get('/', [ReklameController::class, 'index'])->name('reklames.dashboard');
    Route::get('/reklames/suggest', [ReklameController::class, 'suggest'])->name('reklames.suggest');
    Route::get('/reklames/search', [ReklameController::class, 'search'])->name('reklames.search');
    Route::post('/reklames/sync', [ReklameController::class, 'sync'])->name('reklames.sync');
    Route::post('/reklames/import/preview', [ReklameController::class, 'previewImport'])->name('reklames.import.preview');
    Route::post('/reklames/import/store', [ReklameController::class, 'storeImport'])->name('reklames.import.store');
    Route::post('/reklames', [ReklameController::class, 'store'])->name('reklames.store');
    Route::post('/reklames/{reklame}/photo', [ReklameController::class, 'uploadPhoto'])->name('reklames.photo.upload');
    Route::delete('/reklames/{reklame}/photo', [ReklameController::class, 'deletePhoto'])->name('reklames.photo.delete');
    Route::delete('/reklames/{reklame}', [ReklameController::class, 'destroy'])->name('reklames.destroy');
});

Route::middleware(['auth', 'approved', 'super_admin'])->group(function (): void {
    Route::get('/users', [UserManagementController::class, 'index'])->name('admin.users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('admin.users.store');
    Route::patch('/users/{user}/approve', [UserManagementController::class, 'approve'])->name('admin.users.approve');
    Route::patch('/users/{user}/reject', [UserManagementController::class, 'reject'])->name('admin.users.reject');
    Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('admin.users.role');
    Route::patch('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('admin.users.reset-password');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('admin.users.destroy');

    Route::get('/archived-reklames', [ArchivedReklameController::class, 'index'])->name('admin.archived-reklames.index');
    Route::patch('/archived-reklames/{reklame}/restore', [ArchivedReklameController::class, 'restore'])->name('admin.archived-reklames.restore');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity-logs');
});
