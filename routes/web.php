<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;

// ...existing code...

// Route untuk halaman distribusi personel
Route::get('/admin/distribusi-personel', [AdminController::class, 'distribusiPersonel'])->name('admin.distribusiPersonel');

// Route untuk halaman export Excel
Route::get('/admin/export-personel', [AdminController::class, 'exportPersonelPage'])->name('admin.exportPersonelPage');
Route::post('/admin/export-personel-excel', [AdminController::class, 'exportPersonelExcel'])->name('admin.exportPersonelExcel');

// Route untuk clear cache
Route::get('/admin/clear-cache', [AdminController::class, 'clearCache'])->name('admin.clearCache');

// ...existing code...