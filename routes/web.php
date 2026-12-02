<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PrintQueueController as AdminPrintQueueController;
use App\Http\Controllers\Admin\PrintRateController as AdminPrintRateController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| USER — 13 halaman
|--------------------------------------------------------------------------
*/

// Toko
Route::get('/', [ProductController::class, 'beranda'])->name('beranda');
Route::get('/katalog', [ProductController::class, 'index'])->name('katalog');
Route::get('/katalog/{slug}', [ProductController::class, 'show'])->name('produk.detail');
Route::get('/stok', [ProductController::class, 'stok'])->middleware('throttle:120,1')->name('stok'); // stok live
Route::get('/layanan-cetak', [PrintController::class, 'create'])->name('cetak');
// Membaca berkas di server → hanya untuk yang login (mengajukan cetak juga wajib login)
Route::post('/layanan-cetak/hitung-halaman', [PrintController::class, 'hitungHalaman'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('cetak.hitung-halaman');
Route::view('/tanya-ai', 'pages.user.chatbot')->name('chatbot');

// Alur belanja (wajib login; checkout wajib email terverifikasi)
Route::middleware('auth')->group(function () {
    Route::get('/keranjang', [CartController::class, 'index'])->name('keranjang');
    Route::post('/keranjang', [CartController::class, 'store'])->name('keranjang.store');
    Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->name('keranjang.update');
    Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('keranjang.destroy');
    Route::delete('/keranjang/cetak/{printJob}', [CartController::class, 'destroyCetak'])->name('keranjang.cetak.destroy');
    Route::post('/layanan-cetak', [PrintController::class, 'store'])->name('cetak.store');

    Route::middleware('verified')->group(function () {
        Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    });

    Route::get('/nota/{order}', [NotaController::class, 'show'])->name('nota');
    Route::get('/nota/{order}/bukti', [NotaController::class, 'bukti'])->name('nota.bukti');
    Route::get('/nota/{order}/pdf', [NotaController::class, 'pdf'])->middleware('throttle:20,1')->name('nota.pdf');
    Route::post('/nota/{order}/bukti', [CheckoutController::class, 'unggahUlang'])
        ->middleware('throttle:10,1')
        ->name('nota.unggah-ulang');
});

// Akun (wajib login)
Route::middleware('auth')->group(function () {
    Route::get('/akun', [AccountController::class, 'index'])->name('akun');
    Route::put('/akun/profil', [AccountController::class, 'updateProfil'])->name('akun.profil');
    Route::put('/akun/sandi', [AccountController::class, 'updateSandi'])->name('akun.sandi');
    Route::put('/akun/notifikasi', [AccountController::class, 'updateNotifikasi'])->name('akun.notifikasi');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Verifikasi email
    Route::get('/email/verifikasi', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verifikasi/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verifikasi/kirim-ulang', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:3,1')
        ->name('verification.send');
});

// Auth (hanya untuk tamu)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
    Route::get('/lupa-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

/*
|--------------------------------------------------------------------------
| AI CHATBOT — endpoint untuk halaman Tanya AI (SDD M-04)
|--------------------------------------------------------------------------
| Publik (guest boleh tanya-tanya). Keranjang & cetak dari chat tetap lewat
| endpoint /keranjang & /layanan-cetak yang wajib login.
*/
Route::prefix('chatbot')->name('chatbot.')->group(function () {
    Route::get('/history', [ChatbotController::class, 'history'])->name('history');
    Route::post('/message', [ChatbotController::class, 'send'])->middleware('throttle:20,1')->name('message');
    Route::post('/reset', [ChatbotController::class, 'reset'])->middleware('throttle:10,1')->name('reset');
    Route::post('/lampiran', [ChatbotController::class, 'attachment'])->middleware('throttle:10,1')->name('lampiran');
    Route::post('/sessions/{token}/open', [ChatbotController::class, 'open'])
        ->middleware(['auth', 'throttle:20,1'])
        ->whereUuid('token')
        ->name('open');
});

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
        Route::get('/cek-order/{kode}', [AdminDashboardController::class, 'cekOrder'])->name('cek-order');
        Route::get('/live', [AdminDashboardController::class, 'live'])->name('live');
        Route::get('/rekap', [AdminDashboardController::class, 'rekap'])->middleware('throttle:10,1')->name('rekap');
        Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('pesanan');
        Route::get('/pesanan/terbaru', [AdminOrderController::class, 'terbaru'])->name('pesanan.terbaru');
        Route::post('/pesanan/{order}/verifikasi', [AdminOrderController::class, 'verifikasi'])->name('pesanan.verifikasi');
        Route::post('/pesanan/{order}/tolak', [AdminOrderController::class, 'tolak'])->name('pesanan.tolak');
        Route::patch('/pesanan/{order}/status', [AdminOrderController::class, 'ubahStatus'])->name('pesanan.status');
        Route::get('/pesanan/{order}/bukti', [NotaController::class, 'bukti'])->name('pesanan.bukti');
        Route::get('/cetak/{printJob}/unduh', [AdminOrderController::class, 'unduhCetak'])->name('cetak.unduh');
        Route::get('/pesanan-cetak', [AdminPrintQueueController::class, 'index'])->name('cetak');
        Route::patch('/pesanan-cetak/{printJob}', [AdminPrintQueueController::class, 'ubahStatus'])->name('cetak.status');
        Route::get('/produk', [AdminProductController::class, 'index'])->name('produk');
        Route::post('/produk', [AdminProductController::class, 'store'])->name('produk.store');
        Route::put('/produk/{product}', [AdminProductController::class, 'update'])->name('produk.update');
        Route::delete('/produk/{product}', [AdminProductController::class, 'destroy'])->name('produk.destroy');
        Route::get('/kategori', [AdminCategoryController::class, 'index'])->name('kategori');
        Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{category}', [AdminCategoryController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{category}', [AdminCategoryController::class, 'destroy'])->name('kategori.destroy');
        Route::get('/tarif-cetak', [AdminPrintRateController::class, 'edit'])->name('tarif');
        Route::put('/tarif-cetak', [AdminPrintRateController::class, 'update'])->name('tarif.update');
        Route::post('/qris', [AdminPrintRateController::class, 'updateQris'])->name('qris.update');
        Route::patch('/produk/{product}/best', [AdminProductController::class, 'toggleBest'])->name('produk.best');
    });
});
