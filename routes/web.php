<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MechanicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/setup', [AuthController::class, 'showSetup'])->name('setup');
    Route::post('/setup', [AuthController::class, 'setup'])->name('setup.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    })->name('home');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/pengajuan', [ServiceRequestController::class, 'index'])->name('pengajuan');

    Route::get('/stock', [StockMovementController::class, 'index'])->name('stock');
    Route::get('/stock/movements', [StockMovementController::class, 'index'])->name('stock-movements.index');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}/export/{format}', [ReportController::class, 'export'])
        ->where('report', 'stock-movements|service-requests|work-orders')
        ->where('format', 'csv|pdf')
        ->name('reports.export');
    Route::get('/reports/{report}', [ReportController::class, 'show'])
        ->where('report', 'stock-movements|service-requests|work-orders')
        ->name('reports.show');

    Route::middleware('role:admin')->group(function () {
        Route::get('/pengajuan/create', [ServiceRequestController::class, 'create'])->name('pengajuan.create');
        Route::post('/pengajuan', [ServiceRequestController::class, 'store'])->name('pengajuan.store');
        Route::get('/pengajuan/{serviceRequest}/edit', [ServiceRequestController::class, 'edit'])->name('pengajuan.edit');
        Route::put('/pengajuan/{serviceRequest}', [ServiceRequestController::class, 'update'])->name('pengajuan.update');
        Route::post('/pengajuan/{serviceRequest}/ajukan', [ServiceRequestController::class, 'submitDraft'])->name('pengajuan.submit');
        Route::delete('/pengajuan/{serviceRequest}', [ServiceRequestController::class, 'destroy'])->name('pengajuan.destroy');
    });

    Route::get('/pengajuan/{serviceRequest}/lampiran/{attachment}/preview', [ServiceRequestController::class, 'previewAttachment'])
        ->whereNumber('attachment')
        ->name('pengajuan.attachments.preview');
    Route::get('/pengajuan/{serviceRequest}/lampiran/{attachment}', [ServiceRequestController::class, 'downloadAttachment'])
        ->whereNumber('attachment')
        ->name('pengajuan.attachments.download');
    Route::get('/pengajuan/{serviceRequest}', [ServiceRequestController::class, 'show'])->name('pengajuan.show');

    Route::middleware('role:accounting')->post(
        '/pengajuan/{serviceRequest}/keputusan',
        [ServiceRequestController::class, 'decide'],
    )->name('pengajuan.decide');

    Route::middleware('role:admin')->group(function () {
        Route::resource('work_orders', WorkOrderController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::get('/items', [ItemController::class, 'index'])->name('items.index');
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
        Route::post('/items/{item}/units', [ItemController::class, 'storeUnits'])->name('items.units.store');
        Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

        Route::post('/stock/movements', [StockMovementController::class, 'store'])->name('stock-movements.store');
        Route::get('/stock/movements/{movement}/edit', [StockMovementController::class, 'edit'])->name('stock-movements.edit');
        Route::put('/stock/movements/{movement}', [StockMovementController::class, 'update'])->name('stock-movements.update');
        Route::delete('/stock/movements/{movement}', [StockMovementController::class, 'destroy'])->name('stock-movements.destroy');

        Route::resource('vehicles', VehicleController::class)->except('show');
        Route::resource('mechanics', MechanicController::class)->except('show');
        Route::resource('users', UserController::class)->except('show');
    });
});
