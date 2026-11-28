<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\KtpLinkController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\PrivateFileController;
use Illuminate\Support\Facades\Route;

/*
| Alur pelanggan (PRD §4):
| katalog → keranjang → (S&K) → checkout per jenis → WhatsApp admin
| → pesanan saya / detail → upload KTP saat pengambilan → nota
*/

// Publik
Route::controller(CatalogController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/katalog', 'katalog')->name('katalog');
    Route::get('/katalog/item/{slug}', 'itemDetail')->name('item.detail');
    Route::get('/paket', 'paket')->name('paket');
    Route::get('/paket/{slug}', 'paketDetail')->name('paket.detail');
});

// Cek pesanan publik (PRD §4.6)
Route::get('/cek-pesanan', [OrderTrackingController::class, 'show'])->name('cek-pesanan');
Route::post('/cek-pesanan', [OrderTrackingController::class, 'search'])
    ->middleware('throttle:order-tracking')
    ->name('cek-pesanan.search');

// Auth (tamu)
// Unggah KTP dari QR di kasir (walk-in, tanpa login). Tautan bertanda tangan, berlaku 30 menit.
Route::middleware('signed')->controller(KtpLinkController::class)->group(function () {
    Route::get('/ktp/{order:order_no}', 'show')->name('ktp.link');
    Route::post('/ktp/{order:order_no}', 'store')->middleware('throttle:10,1')->name('ktp.link.store');
});

// Nota yang dikirim ke WhatsApp pelanggan (walk-in sering tanpa akun). Bertanda tangan, berlaku 30 hari.
Route::get('/nota/{order:order_no}', [OrderController::class, 'nota'])
    ->middleware(['signed', 'throttle:30,1'])
    ->name('nota.link');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.post');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Keranjang & promo
    Route::controller(CartController::class)->group(function () {
        Route::get('/cart', 'index')->name('cart');
        Route::post('/cart/add', 'add')->middleware('throttle:30,1')->name('cart.add');
        Route::post('/cart/remove', 'remove')->middleware('throttle:30,1')->name('cart.remove');
        Route::post('/cart/clear', 'clear')->middleware('throttle:10,1')->name('cart.clear');
        Route::post('/cart/promo/apply', 'applyPromo')->middleware('throttle:15,1')->name('cart.promo.apply');
        Route::post('/cart/promo/remove', 'removePromo')->middleware('throttle:15,1')->name('cart.promo.remove');
    });

    // Checkout (satu order per jenis)
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout/process', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.process');

    // Pesanan milik pelanggan — dibatasi OrderPolicy
    Route::get('/pesanan-saya', [OrderController::class, 'index'])->name('pesanan-saya');
    Route::get('/pesanan/{order:order_no}', [OrderController::class, 'show'])->can('view', 'order')->name('pesanan.detail');
    Route::get('/pesanan/{order:order_no}/nota', [OrderController::class, 'nota'])->can('view', 'order')->name('order.nota');
    Route::post('/pesanan/{order:order_no}/upload-ktp', [OrderController::class, 'uploadKtp'])
        ->middleware('throttle:10,1')
        ->name('order.upload-ktp');

    // File privat (KTP & bukti bayar) — hanya owner/admin
    Route::middleware('role:owner|admin')->prefix('internal/files')->group(function () {
        Route::get('/ktp/{identityDocument}', [PrivateFileController::class, 'ktp'])->name('admin.view-ktp');
        Route::get('/proof/{payment}', [PrivateFileController::class, 'paymentProof'])->name('admin.view-proof');
    });
});
