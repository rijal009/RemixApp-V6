<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatabaseController;
use App\Http\Controllers\UserRoleController;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth'])->group(function () {
    // Akses lihat & ekspor tersedia untuk Admin, Operator, dan Viewer
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/barangs', [BarangController::class, 'index'])->name('barangs.index');
    Route::get('/riwayat-perubahan', [BarangController::class, 'history'])->name('barangs.history');
    Route::get('/barangs/export/csv', [BarangController::class, 'exportCsv'])->name('barangs.exportCsv');
    Route::get('/barangs/check-sn', [BarangController::class, 'checkSn'])->name('barangs.checkSn');

    // Akses tambah, ubah, dan pembaruan status hanya untuk Admin & Operator
    Route::middleware(EnsureUserRole::class . ':admin,operator')->group(function () {
        Route::get('/barangs/create', [BarangController::class, 'create'])->name('barangs.create');
        Route::post('/barangs', [BarangController::class, 'store'])->name('barangs.store');
        Route::get('/barangs/{barang}/edit', [BarangController::class, 'edit'])->name('barangs.edit');
        Route::put('/barangs/{barang}', [BarangController::class, 'update'])->name('barangs.update');
        Route::patch('/barangs/{barang}', [BarangController::class, 'update']);
        Route::patch('/barangs/{barang}/status', [BarangController::class, 'updateStatus'])->name('barangs.updateStatus');
    });

    Route::get('/barangs/{barang}', [BarangController::class, 'show'])->name('barangs.show');

    // Akses hapus barang, kelola level pengguna, dan pemeliharaan database khusus Admin
    Route::middleware(EnsureUserRole::class . ':admin')->group(function () {
        Route::delete('/barangs/{barang}', [BarangController::class, 'destroy'])->name('barangs.destroy');
        Route::get('/users', [UserRoleController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [UserRoleController::class, 'updateRole'])->name('users.updateRole');
        Route::patch('/users/{user}/status', [UserRoleController::class, 'toggleStatus'])->name('users.toggleStatus');
        Route::delete('/users/{user}', [UserRoleController::class, 'destroy'])->name('users.destroy');

        Route::get('/database', [DatabaseController::class, 'index'])->name('database.index');
        Route::get('/database/backup', [DatabaseController::class, 'backup'])->name('database.backup');
        Route::post('/database/restore', [DatabaseController::class, 'restore'])->name('database.restore');
        Route::post('/database/format', [DatabaseController::class, 'format'])->name('database.format');
    });
});
