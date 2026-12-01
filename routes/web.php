<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailLogController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ScannerAccessController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\TicketCheckController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('event', [EventController::class, 'index'])->name('events.index');
Route::get('events', [EventController::class, 'index'])->name('events.index.alias');
Route::get('event/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('events/{event:slug}', [EventController::class, 'show'])->name('events.show.slug');
Route::get('kategori', [CategoryController::class, 'index'])->name('categories.index');
Route::get('kategori/{category}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('kalender', [CalendarController::class, 'index'])->name('calendar.index');
Route::get('informasi', [InformationController::class, 'index'])->name('information.index');
Route::get('artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('artikel/{article}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('tentang', fn () => view('public.about'))->name('about');
Route::get('kontak', [ContactController::class, 'index'])->name('contact');
Route::post('kontak', [ContactController::class, 'store'])->middleware('throttle:6,1')->name('contact.store');
Route::get('kontak-kami', [ContactController::class, 'index'])->name('school.contact');

Route::get('event/{event}/daftar', [RegistrationController::class, 'create'])->name('registration.create');
Route::post('event/{event}/daftar', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('registration.store');
Route::get('register-event/{event:slug}', [RegistrationController::class, 'create'])->name('registration.create.slug');
Route::post('register-event/{event:slug}', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('registration.store.slug');
Route::get('pendaftaran-berhasil', [RegistrationController::class, 'success'])->name('registration.success');
Route::get('cek-tiket', [TicketCheckController::class, 'index'])->name('tickets.check');
Route::post('cek-tiket', [TicketCheckController::class, 'verify'])->middleware('throttle:6,1')->name('tickets.verify');
Route::post('cek-tiket/unduh', [TicketCheckController::class, 'download'])->middleware('throttle:3,1')->name('tickets.download');
Route::get('checkout/{payment}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('checkout/{payment}/simulate', [CheckoutController::class, 'simulate'])
    ->middleware('throttle:10,1')
    ->name('checkout.simulate');
Route::post('checkout/{payment}/retry', [CheckoutController::class, 'retry'])
    ->middleware('throttle:6,1')
    ->name('checkout.retry');

Route::post('s/scan', [ScannerController::class, 'scan'])->middleware('throttle:60,1')->name('scanner.scan');
Route::get('s/{token}', [ScannerController::class, 'show'])->name('scanner.show');
Route::get('scan/{token}', [ScannerController::class, 'show'])->name('scanner.access');

Route::get('dashboard', function () {
    $user = request()->user();

    return redirect()->route($user?->is_admin ? 'admin.dashboard' : 'home');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'can:admin'])->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.alias');

    Route::resource('events', App\Http\Controllers\Admin\EventController::class)->except(['show']);
    Route::get('events/{event}/lihat', [App\Http\Controllers\Admin\EventController::class, 'show'])->name('events.show');
    Route::post('events/{event}/publish', [App\Http\Controllers\Admin\EventController::class, 'publish'])->name('events.publish');
    Route::post('events/{event}/unpublish', [App\Http\Controllers\Admin\EventController::class, 'unpublish'])->name('events.unpublish');

    Route::resource('categories', App\Http\Controllers\Admin\CategoryController::class)->except(['show']);
    Route::resource('registrations', App\Http\Controllers\Admin\RegistrationController::class)->only(['index', 'show', 'update']);
    Route::post('registrations/{registration}/resend', [App\Http\Controllers\Admin\RegistrationController::class, 'resend'])->name('registrations.resend');

    Route::resource('tickets', TicketController::class)->only(['index', 'show']);
    Route::resource('payments', PaymentController::class)->only(['index', 'show']);
    Route::post('tickets/{ticket}/cancel', [TicketController::class, 'cancel'])->name('tickets.cancel');
    Route::post('tickets/{ticket}/activate', [TicketController::class, 'activate'])->name('tickets.activate');
    Route::post('tickets/{ticket}/resend', [TicketController::class, 'resend'])->name('tickets.resend');

    Route::resource('scanner-accesses', ScannerAccessController::class)
        ->parameters(['scanner-accesses' => 'access'])
        ->only(['index', 'store', 'show', 'destroy']);
    Route::post('scanner-accesses/{access}/activate', [ScannerAccessController::class, 'activate'])
        ->name('scanner-accesses.activate');
    Route::get('attendances', [AttendanceController::class, 'index'])->name('attendances.index');

    Route::post('certificates', [CertificateController::class, 'store'])->name('certificates.store');
    Route::resource('certificates', CertificateController::class)->only(['index', 'show', 'update']);
    Route::get('certificates/{certificate}/download', [CertificateController::class, 'download'])->name('certificates.download');
    Route::post('certificates/{certificate}/issue', [CertificateController::class, 'issue'])->name('certificates.issue');
    Route::post('certificates/{certificate}/resend', [CertificateController::class, 'resend'])->name('certificates.resend');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
    Route::get('reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

    Route::resource('articles', App\Http\Controllers\Admin\ArticleController::class)->except(['show']);
    Route::resource('faqs', FaqController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('galleries', GalleryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('email-logs', [EmailLogController::class, 'index'])->name('email-logs.index');
    Route::post('email-logs/{log}/retry', [EmailLogController::class, 'retry'])->name('email-logs.retry');
    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});

require __DIR__.'/settings.php';
