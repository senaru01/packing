<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DeliveryHeaderController;
use App\Http\Controllers\DeliveryReportController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\PackingController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\WeighingController;
use App\Http\Controllers\WeighingPartController;
use App\Http\Controllers\WeighingReportController;
use App\Http\Controllers\WorkstationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // Operator memilih 1 menu kerja setelah login (ganti menu = logout)
    Route::get('/pilih-menu', [WorkstationController::class, 'create'])->name('workstation.select');
    Route::post('/pilih-menu', [WorkstationController::class, 'store'])->name('workstation.store');
});

Route::middleware(['auth', 'workstation'])->group(function () {

    // Semua level: Operator, Admin, Super Admin
    Route::get('/', [PackingController::class, 'index'])->name('packing.index');
    Route::get('/packing/{line}', [PackingController::class, 'index'])->name('packing.line');
    Route::post('/packing/scan', [PackingController::class, 'scan'])->name('packing.scan');
    Route::post('/packing/unlock', [PackingController::class, 'unlock'])->middleware('throttle:10,1')->name('packing.unlock');
    Route::post('/packing/{log}/special-tag', [PackingController::class, 'specialTag'])->name('packing.special-tag');

    Route::get('/label/{log}', [LabelController::class, 'main'])->name('label.main');
    Route::get('/label/{log}/special/{tag}', [LabelController::class, 'special'])->name('label.special');

    // Pengiriman export 7L: kanban header → kanban child vs label stok 7L
    Route::get('/delivery-7l', [DeliveryController::class, 'index'])->name('delivery.index');
    Route::post('/delivery-7l/header', [DeliveryController::class, 'header'])->name('delivery.header');
    Route::post('/delivery-7l/unlock', [DeliveryController::class, 'unlock'])->middleware('throttle:10,1')->name('delivery.unlock');
    Route::post('/delivery-7l/{delivery}/kanban', [DeliveryController::class, 'kanban'])->name('delivery.kanban');
    Route::post('/delivery-7l/{delivery}/scan', [DeliveryController::class, 'scan'])->name('delivery.scan');
    Route::post('/delivery-7l/{delivery}/complete', [DeliveryController::class, 'complete'])->name('delivery.complete');
    Route::get('/delivery-7l/label/{item}', [DeliveryController::class, 'label'])->name('delivery.label');
    Route::get('/delivery-7l/{delivery}/label', [DeliveryController::class, 'headerLabel'])->name('delivery.header-label');

    // Timbang TMMIN: scan kanban + label internal → timbang → hitung manual bila tidak standar
    Route::get('/timbang', [WeighingController::class, 'index'])->name('weighing.index');
    Route::post('/timbang/scan', [WeighingController::class, 'scan'])->name('weighing.scan');
    Route::post('/timbang/unlock', [WeighingController::class, 'unlock'])->middleware('throttle:10,1')->name('weighing.unlock');
    Route::post('/timbang/{log}/weigh', [WeighingController::class, 'weigh'])->name('weighing.weigh');
    Route::post('/timbang/{log}/manual-count', [WeighingController::class, 'manualCount'])->name('weighing.manual-count');

    // Admin & Super Admin
    Route::middleware('can:view-report')->group(function () {
        Route::get('/report', [ReportController::class, 'index'])->name('report.index');
        Route::get('/report/export', [ReportController::class, 'export'])->name('report.export');
        Route::get('/report/export-operators', [ReportController::class, 'exportOperators'])->name('report.export-operators');
        Route::get('/stock-7l', [StockController::class, 'index'])->name('stock.index');
        Route::get('/report-7l', [DeliveryReportController::class, 'index'])->name('report-7l.index');
        Route::get('/report-7l/export', [DeliveryReportController::class, 'export'])->name('report-7l.export');
        Route::get('/summary', [SummaryController::class, 'index'])->name('summary.index');
        Route::get('/report-timbang', [WeighingReportController::class, 'index'])->name('weighing-report.index');
        Route::get('/report-timbang/export', [WeighingReportController::class, 'export'])->name('weighing-report.export');
        Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
        Route::get('/tracking/{log}', [TrackingController::class, 'show'])->name('tracking.show');
    });

    Route::resource('parts', PartController::class)->except('show')->middleware('can:manage-parts');
    Route::put('/delivery-header-settings', [DeliveryHeaderController::class, 'updateSettings'])->middleware('can:manage-parts')->name('delivery-headers.settings');
    Route::resource('weighing-parts', WeighingPartController::class)->except('show', 'destroy')->middleware('can:manage-parts');
    Route::resource('delivery-headers', DeliveryHeaderController::class)->except('show', 'destroy')->middleware('can:manage-parts');

    // Super Admin saja
    Route::resource('operators', OperatorController::class)->except('show', 'destroy')->middleware('can:manage-users');
});
