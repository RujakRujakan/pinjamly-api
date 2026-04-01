<?php

use App\Http\Controllers\Api\V1\AlatController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\KategoriController;
use App\Http\Controllers\Api\V1\LaporanController;
use App\Http\Controllers\Api\V1\LogAktifitasController;
use App\Http\Controllers\Api\V1\PeminjamanController;
use App\Http\Controllers\Api\V1\PengembalianController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // --- Public routes ---
    Route::post('/auth/login', [AuthController::class, 'login']);

    // --- Authenticated routes ---
    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        // Admin only
        Route::middleware('role:admin')->group(function () {
            Route::apiResource('users', UserController::class);
            Route::apiResource('kategoris', KategoriController::class)->except(['index', 'show']);
            Route::apiResource('alats', AlatController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('peminjamans', PeminjamanController::class)->only(['update', 'destroy']);
            Route::apiResource('pengembalians', PengembalianController::class)->only(['update', 'destroy']);
            Route::get('/log-aktifitas', [LogAktifitasController::class, 'index']);
            Route::get('/log-aktifitas/{logAktifitas}', [LogAktifitasController::class, 'show']);
            Route::get('/laporan/peminjaman', [LaporanController::class, 'peminjaman']);
            Route::get('/laporan/pengembalian', [LaporanController::class, 'pengembalian']);
            Route::get('/laporan/denda', [LaporanController::class, 'denda']);
        });

        // Petugas only
        Route::middleware('role:petugas')->group(function () {
            Route::patch('/peminjamans/{peminjaman}/approve', [PeminjamanController::class, 'approve']);
            Route::patch('/peminjamans/{peminjaman}/reject', [PeminjamanController::class, 'reject']);
            Route::apiResource('pengembalians', PengembalianController::class)->only(['index', 'show', 'store']);
        });

        // Peminjam only
        Route::middleware('role:peminjam')->group(function () {
            Route::post('/peminjamans', [PeminjamanController::class, 'store']);
        });

        // Shared: admin + petugas can read kategoris
        Route::middleware('role:admin,petugas')->group(function () {
            Route::apiResource('kategoris', KategoriController::class)->only(['index', 'show']);
        });

        // Shared: admin + petugas + peminjam can read alats
        Route::middleware('role:admin,petugas,peminjam')->group(function () {
            Route::apiResource('alats', AlatController::class)->only(['index', 'show']);
            Route::get('/peminjamans', [PeminjamanController::class, 'index']);
            Route::get('/peminjamans/{peminjaman}', [PeminjamanController::class, 'show']);
        });

        // Laporan: admin + petugas
        Route::middleware('role:admin,petugas')->group(function () {
            Route::get('/laporan/peminjaman', [LaporanController::class, 'peminjaman']);
            Route::get('/laporan/pengembalian', [LaporanController::class, 'pengembalian']);
            Route::get('/laporan/denda', [LaporanController::class, 'denda']);
        });
    });
});
