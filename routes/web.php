<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// Halaman masuk dan pendaftaran hanya tersedia bagi pengunjung yang belum login.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Halaman kasir dan API profil memerlukan sesi pengguna yang valid.
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::view('/', 'beranda')->middleware('auth');

Route::middleware('auth')->prefix('api')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    Route::get('/kategori', [KategoriController::class, 'index']);
    Route::get('/kategori/{kategori}', [KategoriController::class, 'show']);
    // Perubahan kategori hanya boleh dilakukan oleh admin.
    Route::middleware('admin')->group(function () {
        Route::post('/kategori', [KategoriController::class, 'store']);
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update']);
        Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy']);
    });

    Route::get('/produk', [ProdukController::class, 'index']);
    // Pengelolaan produk dan ekspor stok dibatasi untuk admin.
    Route::middleware('admin')->group(function () {
        Route::get('/produk/export', [ProdukController::class, 'export']);
        Route::post('/produk', [ProdukController::class, 'store']);
        Route::put('/produk/{produk}', [ProdukController::class, 'update']);
        Route::delete('/produk/{produk}', [ProdukController::class, 'destroy']);
    });

    Route::get('/transaksi', [TransaksiController::class, 'index']);
    // Laporan hanya tersedia untuk admin; kasir tidak dapat membuat transaksi sebagai admin.
    Route::middleware('admin')->group(function () {
        Route::get('/transaksi/export', [TransaksiController::class, 'export']);
        Route::get('/transaksi/export/pdf', [TransaksiController::class, 'exportPdf']);
    });
    Route::post('/transaksi', [TransaksiController::class, 'store'])->middleware('kasir');
});
