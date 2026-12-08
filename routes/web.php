<?php

use App\Http\Controllers\ConfiguracaoEstufaController;
use App\Http\Controllers\DispositivoController;
use App\Http\Controllers\LeituraController;
use App\Http\Controllers\LogSistemaController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [LeituraController::class, 'dashboard'])->name('dashboard');
    Route::patch('/dashboard/intervalo', [ConfiguracaoEstufaController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('dashboard.intervalo.update');
    Route::get('/index', [LeituraController::class, 'index'])->name('temperatura.index');
    Route::get('/logs', [LogSistemaController::class, 'index'])->name('log.index');
});

Route::get('/dispositivo/create', [DispositivoController::class, 'store'])->name('dispositivo.create');
Route::get('/dispositivo', [DispositivoController::class, 'index'])->name('dispositivo.index');

require __DIR__ . '/auth.php';
