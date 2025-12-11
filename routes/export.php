<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PersonelExportController;

// Routes untuk export data personel
Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/export/personel-count', [PersonelExportController::class, 'index'])
         ->name('admin.export.personel-count.index');
    Route::post('/export/personel-count', [PersonelExportController::class, 'exportPersonelCount'])
         ->name('admin.export.personel-count');
});