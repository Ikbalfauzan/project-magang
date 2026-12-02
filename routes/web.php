<?php

use App\Http\Controllers\ReklameController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ReklameController::class, 'index'])->name('reklames.dashboard');
Route::get('/reklames/suggest', [ReklameController::class, 'suggest'])->name('reklames.suggest');
Route::get('/reklames/search', [ReklameController::class, 'search'])->name('reklames.search');
Route::post('/reklames/sync', [ReklameController::class, 'sync'])->name('reklames.sync');
Route::post('/reklames', [ReklameController::class, 'store'])->name('reklames.store');
Route::post('/reklames/{reklame}/photo', [ReklameController::class, 'uploadPhoto'])->name('reklames.photo.upload');
Route::delete('/reklames/{reklame}/photo', [ReklameController::class, 'deletePhoto'])->name('reklames.photo.delete');
Route::delete('/reklames/{reklame}', [ReklameController::class, 'destroy'])->name('reklames.destroy');
