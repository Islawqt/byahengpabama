<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AnnouncementCategoryController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BusController;
use App\Http\Controllers\Admin\BusProblemController;
use App\Http\Controllers\Admin\CheckpointController;
use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\FareScheduleController;
use App\Http\Controllers\Admin\ReportCheckController;
use App\Http\Controllers\Admin\RouteController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Api\GpsController;
use App\Http\Controllers\AppController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\FareController;
use App\Http\Controllers\HelperController;
use App\Http\Controllers\InspectorController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PassengerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoadLineController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StyleguideController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public — landing page
Route::get('/', WelcomeController::class)->name('welcome');

// For search engines (Google Search Console).
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SitemapController::class, 'llms'])->name('llms');

// Public — bulletin board
Route::get('/fares', FareController::class)->name('fares');

// Live GPS: the tracker page for a bus's phone, and where devices send points.
Route::view('/tracker', 'tracker')->name('tracker');
Route::prefix('gps')->middleware('throttle:120,1')->group(function () {
    Route::get('/me', [GpsController::class, 'me'])->name('gps.me');
    Route::post('/points', [GpsController::class, 'store'])->name('gps.points');
});
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/terms', 'terms')->name('terms');
Route::view('/padala', 'padala')->name('padala');
// Lost something?: report an item left on a bus and get a ticket.
Route::get('/lost', [\App\Http\Controllers\LostItemController::class, 'create'])->name('lost.create');
Route::post('/lost', [\App\Http\Controllers\LostItemController::class, 'store'])->middleware('throttle:complaints')->name('lost.store');
Route::get('/lost/sent', [\App\Http\Controllers\LostItemController::class, 'sent'])->name('lost.sent');
Route::get('/app', [AppController::class, 'show'])->name('app');
Route::get('/.well-known/assetlinks.json', [AppController::class, 'assetLinks'])->name('assetlinks');
Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');

// Public — passenger tracking view, no login required
Route::get('/passenger', PassengerController::class)->name('passenger');
Route::get('/passenger/road/{route}', RoadLineController::class)->name('passenger.road');

// Ally, the chat helper: rule-based chat. Questions the rules miss can
// be sorted by AI (Groq) when an admin turns that on in Settings.
Route::prefix('helper')->name('helper.')->middleware('throttle:helper')->group(function () {
    Route::get('/info', [HelperController::class, 'info'])->name('info');
    Route::get('/buses', [HelperController::class, 'buses'])->name('buses');
    Route::get('/complaints/{ticket}', [HelperController::class, 'complaint'])->name('complaints.show');
    // The chat's words in another language, when the passenger writes in it.
    Route::get('/text/{locale}', [HelperController::class, 'text'])->whereIn('locale', ['en', 'fil', 'ceb'])->name('text');
    // A fresh form token, for a page the phone opened from its saved copy.
    Route::get('/token', [HelperController::class, 'token'])->name('token');
    Route::post('/understand', [HelperController::class, 'understand'])->middleware('throttle:understand')->name('understand');
    Route::post('/complaints', [HelperController::class, 'storeComplaint'])->middleware('throttle:complaints')->name('complaints.store');
});

// EN | TL | BIS switch, remembered per device.
Route::get('/lang/{locale}', LanguageController::class)->where('locale', 'en|fil|ceb')->name('language');

// Local only — the design system reference.
Route::get('/styleguide', StyleguideController::class)->name('styleguide');

// After login, send each user to the screen for their role.
Route::get('/dashboard', function (Request $request) {
    return redirect()->route($request->user()->isAdmin() ? 'admin' : 'inspector');
})->middleware('auth')->name('dashboard');

// Protected — Line Inspector checkpoint reporting (admins may report too)
Route::middleware(['auth', 'role:inspector,admin'])->group(function () {
    Route::get('/inspector', [InspectorController::class, 'create'])->name('inspector');
    Route::post('/inspector/reports', [InspectorController::class, 'store'])->middleware('throttle:inspector')->name('inspector.reports.store');
    Route::delete('/inspector/reports/{report}', [InspectorController::class, 'undo'])->middleware('throttle:inspector')->name('inspector.reports.undo');
    Route::post('/inspector/problems', [InspectorController::class, 'problem'])->middleware('throttle:inspector')->name('inspector.problems.store');
});

// Protected — Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', DashboardController::class)->name('admin');

    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('admin.analytics');
    Route::get('/updates', [\App\Http\Controllers\Admin\UpdatesController::class, 'index'])->middleware('throttle:30,1')->name('admin.updates');
    Route::post('/forward', \App\Http\Controllers\Admin\ForwardController::class)->middleware('throttle:60,1')->name('admin.forward');
    Route::post('/updates/seen', [\App\Http\Controllers\Admin\UpdatesController::class, 'seen'])->middleware('throttle:30,1')->name('admin.updates.seen');
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('admin.complaints.index');
    Route::get('/lost-items', [\App\Http\Controllers\Admin\LostItemController::class, 'index'])->name('admin.lost.index');
    Route::patch('/lost-items/{lostItem}', [\App\Http\Controllers\Admin\LostItemController::class, 'update'])->name('admin.lost.update');
    Route::patch('/complaints/{complaint}', [ComplaintController::class, 'update'])->name('admin.complaints.update');
    Route::get('/analytics/report', [AnalyticsController::class, 'download'])->middleware('throttle:20,1')->name('admin.analytics.download');
    Route::get('/buses', [BusController::class, 'index'])->name('admin.buses.index');
    Route::post('/buses', [BusController::class, 'store'])->name('admin.buses.store');
    Route::patch('/buses/{bus}', [BusController::class, 'update'])->name('admin.buses.update');
    Route::get('/buses/qr', [BusController::class, 'qr'])->name('admin.buses.qr');
    Route::patch('/reports/{report}/keep', [ReportCheckController::class, 'keep'])->name('admin.reports.keep');
    Route::delete('/reports/{report}', [ReportCheckController::class, 'void'])->name('admin.reports.void');
    Route::patch('/problems/{problem}/resolve', [BusProblemController::class, 'resolve'])->name('admin.problems.resolve');

    Route::get('/routes', [RouteController::class, 'index'])->name('admin.routes');
    Route::post('/routes', [RouteController::class, 'store'])->name('admin.routes.store');
    Route::put('/routes/{route}/stops', [RouteController::class, 'updateStops'])->name('admin.routes.stops');
    Route::post('/routes/{route}/road-line', [RouteController::class, 'refreshRoadLine'])->middleware('throttle:10,1')->name('admin.routes.road-line');
    Route::post('/checkpoints', [CheckpointController::class, 'store'])->name('admin.checkpoints.store');
    Route::patch('/checkpoints/{checkpoint}', [CheckpointController::class, 'update'])->name('admin.checkpoints.update');
    Route::post('/fares', [FareScheduleController::class, 'store'])->name('admin.fares.store');
    Route::delete('/fares/{fareSchedule}', [FareScheduleController::class, 'destroy'])->name('admin.fares.destroy');

    Route::get('/accounts', [AccountController::class, 'index'])->name('admin.accounts.index');
    Route::post('/accounts', [AccountController::class, 'store'])->name('admin.accounts.store');
    Route::delete('/accounts/{user}', [AccountController::class, 'destroy'])->name('admin.accounts.destroy');
    Route::put('/accounts/{user}/password', [AccountController::class, 'resetPassword'])->name('admin.accounts.password');

    Route::get('/bulletins/categories', [AnnouncementCategoryController::class, 'index'])->name('admin.categories.index');
    Route::post('/bulletins/categories', [AnnouncementCategoryController::class, 'store'])->name('admin.categories.store');
    Route::patch('/bulletins/categories/{category}/default', [AnnouncementCategoryController::class, 'makeDefault'])->name('admin.categories.default');
    Route::delete('/bulletins/categories/{category}', [AnnouncementCategoryController::class, 'destroy'])->name('admin.categories.destroy');
    Route::get('/bulletins', [AdminAnnouncementController::class, 'index'])->name('admin.announcements.index');
    Route::get('/bulletins/new', [AdminAnnouncementController::class, 'create'])->name('admin.announcements.create');
    Route::post('/bulletins', [AdminAnnouncementController::class, 'store'])->name('admin.announcements.store');
    Route::get('/bulletins/{announcement}/edit', [AdminAnnouncementController::class, 'edit'])->name('admin.announcements.edit');
    Route::put('/bulletins/{announcement}', [AdminAnnouncementController::class, 'update'])->name('admin.announcements.update');
    Route::patch('/bulletins/{announcement}/pin', [AdminAnnouncementController::class, 'pin'])->name('admin.announcements.pin');
    Route::patch('/bulletins/{announcement}/unpublish', [AdminAnnouncementController::class, 'unpublish'])->name('admin.announcements.unpublish');
    Route::delete('/bulletins/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('admin.announcements.destroy');

    Route::get('/activity', ActivityController::class)->name('admin.activity');
    Route::get('/devices', [DeviceController::class, 'index'])->name('admin.devices');
    Route::post('/devices', [DeviceController::class, 'store'])->name('admin.devices.store');
    Route::patch('/devices/{device}', [DeviceController::class, 'update'])->name('admin.devices.update');
    Route::post('/devices/{device}/key', [DeviceController::class, 'key'])->name('admin.devices.key');
    Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('admin.devices.destroy');
    Route::get('/backups', [BackupController::class, 'index'])->name('admin.backups');
    Route::post('/backups', [BackupController::class, 'store'])->middleware('throttle:5,10')->name('admin.backups.store');
    Route::get('/backups/{file}', [BackupController::class, 'download'])->where('file', '[A-Za-z0-9_.-]+')->middleware('throttle:20,10')->name('admin.backups.download');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('admin.settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('admin.settings.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/avatar', [AvatarController::class, 'store'])->middleware('throttle:10,1')->name('profile.avatar');
    Route::delete('/profile/avatar', [AvatarController::class, 'destroy'])->name('profile.avatar.destroy');
    Route::get('/avatar/{user}', [AvatarController::class, 'show'])->name('avatar');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // No self-deletion: an admin removes accounts on the Accounts page, so a
    // report never loses the name of who sent it.
});

require __DIR__.'/auth.php';
