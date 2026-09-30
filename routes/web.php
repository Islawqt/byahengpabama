<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public — landing page
Route::get('/', function () {
    return view('welcome');
})->name('welcome');

// Public — passenger tracking view, no login required
Route::get('/passenger', function () {
    return view('passenger');
})->name('passenger');

// Protected — Line Inspector checkpoint reporting
Route::get('/inspector', function () {
    return view('inspector');
})->middleware(['auth'])->name('inspector');

// Protected — Admin dashboard
Route::get('/admin', function () {
    return view('admin');
})->middleware(['auth'])->name('admin');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';