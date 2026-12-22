<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ConcertAdminController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\InvitationAdminController;
use App\Http\Controllers\Admin\InvitationTemplateController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\PopupController;
use App\Http\Controllers\Admin\TicketAdminController;
use App\Http\Controllers\Admin\VenueController;
use App\Http\Controllers\ConcertController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ConcertController::class, 'show'])->name('home');
Route::get('/icon.svg', [ConcertController::class, 'icon'])->name('icon');

Route::get('/favicon.ico', [ConcertController::class, 'favicon']);
Route::get('/bahasa/{lang}', [ConcertController::class, 'language'])->whereIn('lang', ['id', 'en'])->name('language');

Route::get('/tiket', [TicketController::class, 'show'])->name('tickets.show');
Route::post('/tiket', [TicketController::class, 'store'])->name('tickets.store')->middleware('throttle:10,1');
Route::post('/tiket/midtrans/notifikasi', [TicketController::class, 'notify'])->name('tickets.notify')->middleware('throttle:120,1');
Route::get('/tiket/{code}', [TicketController::class, 'order'])->name('tickets.order')->where('code', 'TKT-[A-Z0-9]+')->middleware('throttle:60,1');
Route::post('/tiket/{code}/bayar', [TicketController::class, 'pay'])->name('tickets.pay')->where('code', 'TKT-[A-Z0-9]+')->middleware('throttle:20,1');
Route::post('/tiket/{code}/batalkan', [TicketController::class, 'cancel'])->name('tickets.cancel')->where('code', 'TKT-[A-Z0-9]+')->middleware('throttle:10,1');

Route::get('/u/{slug}', [InvitationController::class, 'show'])->name('invitations.show')->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1');
Route::get('/u/{slug}/qr/{code}.png', [InvitationController::class, 'qr'])->name('invitations.qr')->where(['slug' => '[a-z0-9-]+', 'code' => '[A-Za-z0-9]{6,20}'])->middleware('throttle:60,1');
Route::post('/u/{slug}/konfirmasi', [InvitationController::class, 'rsvp'])->name('invitations.rsvp')->where('slug', '[a-z0-9-]+')->middleware('throttle:20,1');

Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin/lupa-password')->group(function () {
    Route::get('/', [PasswordResetController::class, 'showRequest'])->name('forgot');
    Route::post('/', [PasswordResetController::class, 'sendCode'])->name('forgot.send')->middleware('throttle:5,10');
    Route::get('/kode', [PasswordResetController::class, 'showCode'])->name('forgot.code');
    Route::post('/kode', [PasswordResetController::class, 'reset'])->name('forgot.reset')->middleware('throttle:10,10');
    Route::post('/kirim-ulang', [PasswordResetController::class, 'resend'])->name('forgot.resend')->middleware('throttle:5,10');
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [EventController::class, 'index'])->name('events');
    Route::post('/event', [EventController::class, 'store'])->name('events.store');

    Route::get('/event/{concert}', [ConcertAdminController::class, 'edit'])->name('edit');
    Route::post('/event/{concert}/simpan', [ConcertAdminController::class, 'update'])->name('update');
    Route::get('/event/{concert}/pratinjau', [ConcertAdminController::class, 'preview'])->name('preview');
    Route::get('/event/{concert}/booklet', [ConcertAdminController::class, 'bookletSettings'])->name('booklet');
    Route::post('/event/{concert}/booklet', [ConcertAdminController::class, 'bookletSave'])->name('booklet.save');
    Route::get('/event/{concert}/booklet/lihat', [ConcertAdminController::class, 'booklet'])->name('booklet.view');
    Route::post('/event/{concert}/booklet/lihat', [ConcertAdminController::class, 'bookletPreview'])->name('booklet.preview');
    Route::post('/event/{concert}/tayangkan', [EventController::class, 'publish'])->name('publish');
    Route::post('/event/{concert}/hentikan', [EventController::class, 'unpublish'])->name('unpublish');
    Route::get('/qr.{format}', [EventController::class, 'qr'])->whereIn('format', ['svg', 'png'])->name('qr');
    Route::post('/event/{concert}/hapus', [EventController::class, 'destroy'])->name('destroy');
    Route::post('/event/{concert}/riwayat/{revision}/pulihkan', [ConcertAdminController::class, 'restore'])->name('restore');

    Route::post('/upload', [ConcertAdminController::class, 'upload'])->name('upload');
    Route::post('/tema', [ConcertAdminController::class, 'saveTheme'])->name('themes.store');
    Route::post('/tema/{id}/hapus', [ConcertAdminController::class, 'deleteTheme'])->name('themes.destroy')->where('id', 'my-[a-z0-9]+');

    Route::get('/denah', [VenueController::class, 'index'])->name('venues');
    Route::post('/denah', [VenueController::class, 'store'])->name('venues.store');
    Route::get('/denah/{venue}', [VenueController::class, 'edit'])->name('venues.edit');
    Route::post('/denah/{venue}', [VenueController::class, 'update'])->name('venues.update');
    Route::post('/denah/{venue}/duplikat', [VenueController::class, 'duplicate'])->name('venues.duplicate');
    Route::post('/denah/{venue}/hapus', [VenueController::class, 'destroy'])->name('venues.destroy');

    Route::get('/event/{concert}/tiket', [TicketAdminController::class, 'show'])->name('tickets');
    Route::post('/event/{concert}/tiket', [TicketAdminController::class, 'update'])->name('tickets.update');
    Route::post('/event/{concert}/tiket/denah', [TicketAdminController::class, 'applyVenue'])->name('tickets.venue');
    Route::get('/event/{concert}/tiket/unduh', [TicketAdminController::class, 'export'])->name('tickets.export');
    Route::post('/event/{concert}/tiket/hapus-pesanan', [TicketAdminController::class, 'destroyOrders'])->name('tickets.destroy-orders');
    Route::post('/event/{concert}/pesanan/{order}/hapus', [TicketAdminController::class, 'destroyOrder'])->name('orders.destroy');
    Route::get('/event/{concert}/checkin', [TicketAdminController::class, 'checkin'])->name('checkin');
    Route::post('/event/{concert}/checkin', [TicketAdminController::class, 'scan'])->name('checkin.scan');
    Route::post('/pesanan/{order}/batalkan', [TicketAdminController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order}/kirim-ulang', [TicketAdminController::class, 'resend'])->name('orders.resend');

    Route::get('/event/{concert}/undangan', [InvitationAdminController::class, 'index'])->name('invitations');
    Route::post('/event/{concert}/undangan', [InvitationAdminController::class, 'save'])->name('invitations.save');
    Route::get('/event/{concert}/undangan/unduh', [InvitationAdminController::class, 'export'])->name('invitations.export');
    Route::post('/undangan/{invitation}', [InvitationAdminController::class, 'update'])->name('invitations.update');
    Route::get('/undangan/{invitation}/kursi', [InvitationAdminController::class, 'seats'])->name('invitations.seats');
    Route::post('/undangan/{invitation}/kursi', [InvitationAdminController::class, 'saveSeats'])->name('invitations.seats.save');
    Route::post('/undangan/{invitation}/hapus', [InvitationAdminController::class, 'destroy'])->name('invitations.destroy');

    Route::post('/template-undangan/{template}/hapus', [InvitationTemplateController::class, 'destroy'])->name('invitation-templates.destroy');

    Route::get('/iklan', [PopupController::class, 'show'])->name('popup');
    Route::post('/iklan', [PopupController::class, 'update'])->name('popup.update');
    Route::post('/iklan/contoh', [PopupController::class, 'preview'])->name('popup.preview');
    Route::get('/iklan/contoh/{template}', [PopupController::class, 'thumb'])->name('popup.thumb');

    Route::get('/akun', [AccountController::class, 'show'])->name('account');
    Route::post('/akun', [AccountController::class, 'update'])->name('account.update');
});
