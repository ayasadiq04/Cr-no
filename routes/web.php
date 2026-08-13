<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminCreneauController;
use App\Http\Controllers\Admin\AdminRendezVousController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CreneauController;
use App\Http\Controllers\RendezVousController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/creneaux', [CreneauController::class, 'index'])->name('creneaux.index');
Route::get('/creneaux/{creneau}', [CreneauController::class, 'show'])->name('creneaux.show');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/mon-espace', [ClientController::class, 'dashboard'])->name('client.dashboard');
    Route::get('/mes-rendez-vous', [RendezVousController::class, 'index'])->name('rendez-vous.index');
    Route::post('/rendez-vous', [RendezVousController::class, 'store'])->name('rendez-vous.store');
    Route::delete('/rendez-vous/{rendezVous}', [RendezVousController::class, 'destroy'])->name('rendez-vous.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/creneaux', [AdminCreneauController::class, 'index'])->name('creneaux.index');
        Route::get('/creneaux/create', [AdminCreneauController::class, 'create'])->name('creneaux.create');
        Route::post('/creneaux', [AdminCreneauController::class, 'store'])->name('creneaux.store');
        Route::get('/creneaux/{creneau}/edit', [AdminCreneauController::class, 'edit'])->name('creneaux.edit');
        Route::put('/creneaux/{creneau}', [AdminCreneauController::class, 'update'])->name('creneaux.update');
        Route::delete('/creneaux/{creneau}', [AdminCreneauController::class, 'destroy'])->name('creneaux.destroy');
        Route::get('/rendez-vous', [AdminRendezVousController::class, 'index'])->name('rendez-vous.index');
    });
