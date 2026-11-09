<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| USER — 13 halaman
|--------------------------------------------------------------------------
*/

// Toko
Route::view('/', 'pages.user.beranda')->name('beranda');
Route::view('/katalog', 'pages.user.katalog')->name('katalog');
Route::view('/katalog/{slug}', 'pages.user.detail-produk')->name('produk.detail');
Route::view('/layanan-cetak', 'pages.user.form-cetak')->name('cetak');
Route::view('/tanya-ai', 'pages.user.chatbot')->name('chatbot');

// Alur belanja
Route::view('/keranjang', 'pages.user.keranjang')->name('keranjang');
Route::view('/checkout', 'pages.user.pembayaran')->name('checkout');
Route::view('/nota', 'pages.user.nota')->name('nota');

// Akun
Route::view('/akun', 'pages.user.dashboard')->name('akun');

// Auth
Route::view('/login', 'pages.user.sign-in')->name('login');
Route::view('/register', 'pages.user.sign-up')->name('register');
Route::view('/lupa-password', 'pages.user.forgot-password')->name('password.request');
Route::view('/reset-password', 'pages.user.reset-password')->name('password.reset');

/*
|--------------------------------------------------------------------------
| ADMIN — 5 halaman  (URL: /admin/...)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    // Guest-only: login page
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');
    });

    Route::post('/logout', [AdminAuthController::class, 'logout'])
        ->middleware('auth')
        ->name('logout');

    // Protected admin pages
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::view('/pesanan', 'pages.admin.pesanan')->name('pesanan');
        Route::view('/pesanan-cetak', 'pages.admin.pesanan-cetak')->name('cetak');
        Route::view('/produk', 'pages.admin.produk')->name('produk');
    });
});
