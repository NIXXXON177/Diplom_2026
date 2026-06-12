<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Organization\DashboardController as OrgDashboardController;
use App\Http\Controllers\Organization\AdRequestController as OrgAdRequestController;
use App\Http\Controllers\Organization\EventRequestController as OrgEventRequestController;
use App\Http\Controllers\Organization\PaymentController as OrgPaymentController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\ScreenBookingController;
use App\Http\Controllers\Admin\ScreenController as AdminScreenController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\ZoneBookingController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PlaylistController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\MapController as AdminMapController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\EventController as SiteEventController;
use App\Http\Controllers\InternalToolController;
use App\Http\Controllers\Organization\SearchController as OrgSearchController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;

Route::get('/test-mail', function () {
    try {
        Mail::raw('Тестовое письмо из системы ТРЦ Европейский. Почта настроена и работает!', function ($message) {
            $message->to('nichola.kudryashov@yandex.ru')
                    ->subject('Тест почты - ТРЦ Европейский');
        });
        return '✅ Письмо отправлено! Проверьте почту: nichola.kudryashov@yandex.ru';
    } catch (\Exception $e) {
        return '❌ Ошибка: ' . $e->getMessage() . '<br><br>Проверьте логи: storage/logs/laravel.log';
    }
});

Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::get('/register', [RegisterController::class, 'showRegister'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Восстановление пароля
Route::get('/password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/password/reset/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/password/reset', [ForgotPasswordController::class, 'reset'])->name('password.update');

Route::view('/', 'home')->name('site.home');

Route::get('/events', [SiteEventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [SiteEventController::class, 'show'])->name('events.show');

// Публичный каталог карты экранов и гостевые формы заявок (используются в шаблонах
// home/about/events/index/screens). Контроллеры — App\Http\Controllers\* (верхний уровень).
Route::get('/screens/map', [\App\Http\Controllers\ScreenController::class, 'map'])->name('screens.map');

Route::get('/ad-request', [\App\Http\Controllers\AdRequestController::class, 'create'])->name('ad-request.create');
Route::post('/ad-request', [\App\Http\Controllers\AdRequestController::class, 'store'])->name('ad-request.store');
Route::get('/event-request', [\App\Http\Controllers\EventRequestController::class, 'create'])->name('event-request.create');
Route::post('/event-request', [\App\Http\Controllers\EventRequestController::class, 'store'])->name('event-request.store');

Route::prefix('organization')->middleware(['auth', 'organization'])->name('organization.')->group(function () {
    Route::get('/', OrgDashboardController::class)->name('dashboard');

    Route::get('ad-requests', [OrgAdRequestController::class, 'index'])->name('ad-requests.index');
    Route::get('ad-requests/create', [OrgAdRequestController::class, 'create'])->name('ad-requests.create');
    Route::get('ad-requests/screen-bookings/{screen}', [OrgAdRequestController::class, 'screenBookings'])->name('ad-requests.screen-bookings');
    Route::post('ad-requests', [OrgAdRequestController::class, 'store'])->name('ad-requests.store');
    Route::get('ad-requests/{screenBooking}', [OrgAdRequestController::class, 'show'])->name('ad-requests.show');

    Route::get('event-requests', [OrgEventRequestController::class, 'index'])->name('event-requests.index');
    Route::get('event-requests/create', [OrgEventRequestController::class, 'create'])->name('event-requests.create');
    Route::post('event-requests', [OrgEventRequestController::class, 'store'])->name('event-requests.store');
    Route::get('event-requests/{zoneBooking}', [OrgEventRequestController::class, 'show'])->name('event-requests.show');

    Route::get('payments', [OrgPaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}', [OrgPaymentController::class, 'show'])->name('payments.show');
    Route::post('payments/{payment}/process', [OrgPaymentController::class, 'process'])->name('payments.process');
    Route::post('payments/{payment}/simulate', [OrgPaymentController::class, 'simulate'])->name('payments.simulate');

    Route::get('search', [OrgSearchController::class, 'index'])->name('search.index');
});

Route::get('/admin', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin', [AuthController::class, 'login']);
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');
Route::middleware(['auth', 'internal.staff'])->group(function () {
    Route::get('/dashboard', [InternalToolController::class, 'dashboard'])->name('dashboard');
    Route::get('/screens', [InternalToolController::class, 'screensIndex'])->name('screens.index');
    Route::get('/screens/{screen}', [InternalToolController::class, 'screensShow'])->name('screens.show');

    Route::get('/zones', [InternalToolController::class, 'zonesIndex'])->name('zones.index');
    Route::get('/zones/create', [InternalToolController::class, 'zonesCreate'])->name('zones.create');
    Route::get('/zones/{zone}', [InternalToolController::class, 'zonesShow'])->name('zones.show');
    Route::get('/zones/{zone}/edit', [InternalToolController::class, 'zonesEdit'])->name('zones.edit');

    Route::get('/videos', [InternalToolController::class, 'videosIndex'])->name('videos.index');
    Route::get('/videos/{mediaFile}', [InternalToolController::class, 'videosShow'])->name('videos.show');
    Route::get('/videos/{mediaFile}/stream', [InternalToolController::class, 'videosStream'])->name('videos.stream');
    Route::post('/videos/import', [InternalToolController::class, 'videosImport'])->name('videos.import');

    Route::get('/playlists', [InternalToolController::class, 'playlistsIndex'])->name('playlists.index');
    Route::get('/playlists/{playlist}/edit', [InternalToolController::class, 'playlistsEdit'])->name('playlists.edit');
    Route::patch('/playlists/{playlist}/reorder', [InternalToolController::class, 'playlistsReorder'])->name('playlists.reorder');
    Route::post('/playlists/{playlist}/items', [InternalToolController::class, 'playlistsAddItem'])->name('playlists.items.store');

    Route::get('/schedules', [InternalToolController::class, 'schedulesIndex'])->name('schedules.index');
    Route::get('/schedules/create', [InternalToolController::class, 'schedulesCreate'])->name('schedules.create');
    Route::post('/schedules', [InternalToolController::class, 'schedulesStore'])->name('schedules.store');
    Route::get('/schedules/{scheduleSlot}/edit', [InternalToolController::class, 'schedulesEdit'])->name('schedules.edit');
    Route::put('/schedules/{scheduleSlot}', [InternalToolController::class, 'schedulesUpdate'])->name('schedules.update');
    Route::delete('/schedules/{scheduleSlot}', [InternalToolController::class, 'schedulesDestroy'])->name('schedules.destroy');

    Route::get('/logs', [InternalToolController::class, 'logsIndex'])->name('logs.index');
    Route::post('/logs', [InternalToolController::class, 'logsStore'])->name('logs.store');
    Route::get('/logs/export', [InternalToolController::class, 'logsExport'])->name('logs.export');
    Route::get('/map', [MapController::class, 'index'])->name('map.index');
    Route::patch('/screens/{screen}/position', [AdminScreenController::class, 'updatePosition'])->name('screens.position');
});

Route::redirect('/home', '/dashboard', 302);

Route::prefix('admin')->middleware(['auth', 'admin'])->name('admin.')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('events', AdminEventController::class)->except('show');

    Route::get('screens', [AdminScreenController::class, 'index'])->name('screens.index');
    Route::get('screens/{screen}/edit', [AdminScreenController::class, 'edit'])->name('screens.edit');
    Route::put('screens/{screen}', [AdminScreenController::class, 'update'])->name('screens.update');
    Route::patch('screens/{screen}/position', [AdminScreenController::class, 'updatePosition'])->name('screens.position');

    Route::get('media', [MediaController::class, 'index'])->name('media.index');
    Route::get('media/{mediaFile}', [MediaController::class, 'show'])->name('media.show');
    Route::get('media/{mediaFile}/stream', [MediaController::class, 'stream'])->name('media.stream');
    Route::post('media/import-folder', [MediaController::class, 'importFromFolder'])->name('media.import-folder');
    Route::post('media/{mediaFile}/approve', [MediaController::class, 'approve'])->name('media.approve');
    Route::post('media/{mediaFile}/reject', [MediaController::class, 'reject'])->name('media.reject');

    Route::get('playlists/airtime', [PlaylistController::class, 'airtimeMatrix'])->name('playlists.airtime');
    Route::get('playlists/{screen}/export-montage', [PlaylistController::class, 'exportMontage'])->name('playlists.export-montage');
    Route::get('playlists/{screen}/print', [PlaylistController::class, 'printPlaylist'])->name('playlists.print');
    Route::post('playlists/{screen}/ack-montage', [PlaylistController::class, 'acknowledgeMontage'])->name('playlists.ack-montage');
    Route::post('playlists/{screen}/import-names', [PlaylistController::class, 'importNames'])->name('playlists.import-names');
    Route::get('playlists', [PlaylistController::class, 'index'])->name('playlists.index');
    Route::get('playlists/{screen}', [PlaylistController::class, 'show'])->name('playlists.show');
    Route::get('map', [AdminMapController::class, 'index'])->name('map.index');

    Route::get('screen-bookings', [ScreenBookingController::class, 'index'])->name('screen-bookings.index');
    Route::post('screen-bookings/{screenBooking}/status', [ScreenBookingController::class, 'updateStatus'])->name('screen-bookings.update-status');

    Route::get('zone-bookings', [ZoneBookingController::class, 'index'])->name('zone-bookings.index');
    Route::post('zone-bookings/{zoneBooking}/status', [ZoneBookingController::class, 'updateStatus'])->name('zone-bookings.update-status');

    Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');

    Route::get('search', [\App\Http\Controllers\Admin\SearchController::class, 'index'])->name('search.index');

    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('analytics/bookings', [AnalyticsController::class, 'bookings'])->name('analytics.bookings');
    Route::get('analytics/revenue', [AnalyticsController::class, 'revenue'])->name('analytics.revenue');
    Route::get('analytics/screens', [AnalyticsController::class, 'screens'])->name('analytics.screens');
    Route::get('analytics/tenants', [AnalyticsController::class, 'tenants'])->name('analytics.tenants');
    Route::get('analytics/media', [AnalyticsController::class, 'media'])->name('analytics.media');

    Route::get('reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('reports/bookings', [ReportsController::class, 'bookings'])->name('reports.bookings');
    Route::get('reports/financial', [ReportsController::class, 'financial'])->name('reports.financial');
    Route::get('reports/events', [ReportsController::class, 'events'])->name('reports.events');
    Route::get('reports/export', [ReportsController::class, 'export'])->name('reports.export');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('payments/{payment}/status', [PaymentController::class, 'updateStatus'])->name('payments.update-status');
    Route::post('payments/create-for-booking', [PaymentController::class, 'createForBooking'])->name('payments.create-for-booking');


    Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
    Route::get('activity-log/{activity}', [ActivityLogController::class, 'show'])->name('activity-log.show');
    Route::get('activity-log/export/csv', [ActivityLogController::class, 'export'])->name('activity-log.export');
});
