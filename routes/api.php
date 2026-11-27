<?php

use App\Http\Controllers\Api\BusController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\FareController;
use App\Http\Controllers\Api\InfoController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Middleware\ApiLocale;
use Illuminate\Support\Facades\Route;

/*
 * The mobile app's API (docs/mobile-api.md). Read-only for passengers, no
 * login, no cookies; every answer is JSON. Language: ?lang=en|fil|ceb.
 */
Route::prefix('v1')->name('api.')->middleware(['throttle:api', ApiLocale::class])->group(function () {
    Route::get('/app', [InfoController::class, 'app'])->name('app');
    Route::get('/routes', [InfoController::class, 'routes'])->name('routes');
    Route::get('/routes/{route}/road', [InfoController::class, 'road'])->whereNumber('route')->name('routes.road');
    Route::get('/buses', [BusController::class, 'index'])->name('buses');
    Route::get('/fares', [FareController::class, 'show'])->name('fares');
    Route::get('/fares/matrix', [FareController::class, 'matrix'])->name('fares.matrix');
    Route::get('/news', [NewsController::class, 'index'])->name('news');
    Route::get('/news/{announcement}', [NewsController::class, 'show'])->whereNumber('announcement')->name('news.show');
    Route::get('/complaints/categories', [ComplaintController::class, 'categories'])->name('complaints.categories');
    Route::post('/complaints', [ComplaintController::class, 'store'])->middleware('throttle:complaints')->name('complaints.store');
    Route::get('/complaints/{ticket}', [ComplaintController::class, 'show'])->name('complaints.show');
});
