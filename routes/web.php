<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ChartController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CommodityController;
use App\Http\Controllers\Admin\MarketController;
use App\Http\Controllers\Admin\ReasonTemplateController;
use App\Http\Controllers\Admin\ReferencePriceController;
use App\Http\Controllers\Admin\ThresholdController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmergencyMarketController;
use App\Http\Controllers\JenisController;
use App\Http\Controllers\ManualPriceController;
use App\Http\Controllers\MonthlyReportController;
use App\Http\Controllers\OrgStructureController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockRecordController;
use Illuminate\Support\Facades\Route;

Route::get('/struktur-foto/{orgMember}', [OrgStructureController::class, 'photo'])->name('struktur.foto');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'storeForgotPassword'])
        ->middleware('throttle:5,1')
        ->name('password.email');
});

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/asisten/tanya', [ChatbotController::class, 'ask'])
        ->middleware('throttle:30,1')
        ->name('asisten.tanya');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profil.show');
    Route::post('/profil/biodata', [ProfileController::class, 'updateProfile'])->name('profil.update');
    Route::post('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/jenis', [JenisController::class, 'set'])->name('jenis.set');
    Route::get('/grafik', [ChartController::class, 'index'])->name('grafik.index');
    Route::get('/grafik/bulanan-banding', [ChartController::class, 'bulananBanding'])->name('grafik.bulanan-banding');
    Route::get('/grafik/selisih-telur', [ChartController::class, 'selisihTelur'])
        ->middleware('role:admin,pimpinan')->name('grafik.selisih-telur');
    Route::get('/peringatan', [AlertController::class, 'index'])->name('peringatan.index');
    Route::post('/peringatan/{priceAlert}/alasan', [AlertController::class, 'storeReason'])
        ->middleware('role:admin,enumerator')
        ->name('peringatan.alasan.store');
    Route::delete('/peringatan/alasan/{alertReason}', [AlertController::class, 'destroyReason'])
        ->middleware('role:admin,enumerator')
        ->name('peringatan.alasan.destroy');
    Route::get('/perbandingan-metode', [ComparisonController::class, 'index'])->name('perbandingan.index');
    Route::get('/stok', [StockRecordController::class, 'index'])->name('stok.index');
    Route::post('/stok', [StockRecordController::class, 'store'])
        ->middleware('role:admin,enumerator')->name('stok.store');
    Route::post('/stok/komoditas', [StockRecordController::class, 'updateCommodities'])
        ->middleware('role:admin')->name('stok.komoditas');
    Route::get('/import/riwayat', [ImportController::class, 'index'])
        ->middleware('role:admin,enumerator,pimpinan')->name('import.index');
    Route::get('/arsip', [ArchiveController::class, 'index'])->name('arsip.index');
    Route::get('/arsip/ekspor', [ArchiveController::class, 'exportExcel'])->name('arsip.ekspor');
    Route::get('/laporan-bulanan', [MonthlyReportController::class, 'index'])->name('laporan.bulanan');
    Route::get('/laporan-bulanan/ekspor', [MonthlyReportController::class, 'exportExcel'])->name('laporan.bulanan.ekspor');

    Route::middleware('role:admin,pimpinan')->prefix('struktur-organisasi')->name('struktur.')->group(function () {
        Route::get('/', [OrgStructureController::class, 'index'])->name('index');
        Route::post('/', [OrgStructureController::class, 'store'])->name('store');
        Route::put('/{orgMember}', [OrgStructureController::class, 'update'])->name('update');
        Route::delete('/{orgMember}', [OrgStructureController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('role:admin,enumerator')->group(function () {
        Route::get('/harga-manual', [ManualPriceController::class, 'create'])->name('harga-manual.create');
        Route::post('/harga-manual', [ManualPriceController::class, 'store'])->name('harga-manual.store');
    });

    Route::middleware('role:enumerator')->prefix('bantuan-pasar')->name('bantuan-pasar.')->group(function () {
        Route::post('/aktifkan', [EmergencyMarketController::class, 'activate'])->name('activate');
        Route::post('/akhiri', [EmergencyMarketController::class, 'deactivate'])->name('deactivate');
    });

    Route::middleware('role:admin,enumerator')->prefix('import')->name('import.')->group(function () {
        Route::get('/', [ImportController::class, 'create'])->name('create');
        Route::post('/preview', [ImportController::class, 'preview'])->name('preview');
        Route::post('/simpan', [ImportController::class, 'store'])->name('store');
        Route::post('/batal', [ImportController::class, 'batal'])->name('batal');
        Route::post('/{import}/batalkan', [ImportController::class, 'undo'])->name('undo');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('markets', MarketController::class)->except('show');
    Route::resource('commodities', CommodityController::class)->except('show');
    Route::resource('reason-templates', ReasonTemplateController::class)->except('show');
    Route::resource('users', UserController::class)->except('show');
    Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::post('password-resets/{resetRequest}/tolak', [UserController::class, 'dismissResetRequest'])->name('users.reset-dismiss');
    Route::get('ambang', [ThresholdController::class, 'index'])->name('ambang.index');
    Route::post('ambang', [ThresholdController::class, 'update'])->name('ambang.update');
    Route::get('acuan', [ReferencePriceController::class, 'index'])->name('acuan.index');
    Route::post('acuan', [ReferencePriceController::class, 'store'])->name('acuan.store');
    Route::delete('acuan/{referencePrice}', [ReferencePriceController::class, 'destroy'])->name('acuan.destroy');
    Route::get('log-aktivitas', [ActivityLogController::class, 'index'])->name('log.index');
    Route::post('log-aktivitas/rapikan', [ActivityLogController::class, 'rapikan'])->name('log.rapikan');
    Route::delete('log-aktivitas/arsip', [ActivityLogController::class, 'kosongkanArsip'])->name('log.arsip.kosongkan');
    });
    
    });