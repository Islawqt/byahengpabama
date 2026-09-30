<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\BusController;
use App\Http\Controllers\Admin\CheckpointController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FareScheduleController;
use App\Http\Controllers\Admin\RouteController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\InspectorController;
use App\Http\Controllers\PassengerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StyleguideController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public — landing page
Route::get('/', WelcomeController::class)->name('welcome');

// Public — passenger tracking view, no login required
Route::get('/passenger', PassengerController::class)->name('passenger');

// Local only — the design system reference.
Route::get('/styleguide', StyleguideController::class)->name('styleguide');

// After login, send each user to the screen for their role.
Route::get('/dashboard', function (Request $request) {
    return redirect()->route($request->user()->isAdmin() ? 'admin' : 'inspector');
})->middleware('auth')->name('dashboard');

// Protected — Line Inspector checkpoint reporting (admins may report too)
Route::middleware(['auth', 'role:inspector,admin'])->group(function () {
    Route::get('/inspector', [InspectorController::class, 'create'])->name('inspector');
    Route::post('/inspector/reports', [InspectorController::class, 'store'])->name('inspector.reports.store');
});

// Protected — Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', DashboardController::class)->name('admin');

    Route::get('/buses', [BusController::class, 'index'])->name('admin.buses.index');
    Route::post('/buses', [BusController::class, 'store'])->name('admin.buses.store');
    Route::patch('/buses/{bus}', [BusController::class, 'update'])->name('admin.buses.update');

    Route::get('/routes', [RouteController::class, 'index'])->name('admin.routes');
    Route::post('/routes', [RouteController::class, 'store'])->name('admin.routes.store');
    Route::put('/routes/{route}/stops', [RouteController::class, 'updateStops'])->name('admin.routes.stops');
    Route::post('/checkpoints', [CheckpointController::class, 'store'])->name('admin.checkpoints.store');
    Route::patch('/checkpoints/{checkpoint}', [CheckpointController::class, 'update'])->name('admin.checkpoints.update');
    Route::post('/fares', [FareScheduleController::class, 'store'])->name('admin.fares.store');
    Route::delete('/fares/{fareSchedule}', [FareScheduleController::class, 'destroy'])->name('admin.fares.destroy');

    Route::get('/accounts', [AccountController::class, 'index'])->name('admin.accounts.index');
    Route::post('/accounts', [AccountController::class, 'store'])->name('admin.accounts.store');
    Route::delete('/accounts/{user}', [AccountController::class, 'destroy'])->name('admin.accounts.destroy');
    Route::put('/accounts/{user}/password', [AccountController::class, 'resetPassword'])->name('admin.accounts.password');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('admin.settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('admin.settings.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
