<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Buyer\OrderController as BuyerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
| BAB 2 (Routing). Rute dibagi menjadi 3 sisi:
|   1. GUEST  : siapa saja, tanpa login
|   2. BUYER  : wajib login dengan peran buyer
|   3. ADMIN  : wajib login dengan peran admin (middleware isAdmin, BAB 7 & 9)
*/

// ===== 1. Sisi GUEST (publik) =====
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/galeri', [HomeController::class, 'galeri'])->name('galeri');
Route::get('/mobil/{car}', [HomeController::class, 'show'])->name('cars.show'); // {car} = slug (BAB 12)
Route::get('/admin/orders/export', [Admin\OrderController::class, 'export'])->name('admin.orders.export');

// Halaman login & daftar hanya untuk yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

// ===== Semua user yang sudah login =====
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notifikasi/baca-semua', [DashboardController::class, 'bacaSemua'])->name('notifikasi.baca');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// ===== 2. Sisi BUYER =====
Route::middleware(['auth', 'isBuyer'])->prefix('saya')->name('buyer.')->group(function () {
    Route::get('/pesanan', [BuyerOrderController::class, 'index'])->name('orders.index');
    Route::post('/mobil/{car}/pesan', [BuyerOrderController::class, 'store'])->name('orders.store');
    Route::delete('/pesanan/{order}', [BuyerOrderController::class, 'destroy'])->name('orders.destroy');
});

// ===== 3. Sisi ADMIN =====
Route::middleware(['auth', 'isAdmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('brands', Admin\BrandController::class)->except('show');

    // Rute khusus diletakkan SEBELUM resource agar tidak tertangkap {car}
    Route::get('cars/template', [Admin\CarController::class, 'template'])->name('cars.template');
    Route::post('cars/import', [Admin\CarController::class, 'import'])->name('cars.import');
    Route::post('cars/{car}/photos', [Admin\CarController::class, 'storePhotos'])->name('cars.photos.store');
    Route::delete('photos/{photo}', [Admin\CarController::class, 'destroyPhoto'])->name('photos.destroy');
    Route::resource('cars', Admin\CarController::class)->except('show');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::put('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
    Route::get('orders/{order}/ktp', [Admin\OrderController::class, 'document'])->name('orders.document');

    Route::resource('users', Admin\UserController::class)->except('show');
});
