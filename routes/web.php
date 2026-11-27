<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MasterdataImportController;
use App\Http\Controllers\MechanicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/setup', [AuthController::class, 'showSetup'])->name('setup');
    Route::post('/setup', [AuthController::class, 'setup'])->middleware('throttle:3,1')->name('setup.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', EnsureUserIsActive::class, 'throttle:mutations'])->group(function () {
    Route::get('/api/masterdata/{entity}/template', [MasterdataImportController::class, 'template'])
        ->middleware(['throttle:exports', 'permission:vehicles.create|items.create|mechanics.create|drivers.create'])
        ->name('masterdata.template');
    Route::post('/api/masterdata/{entity}/import', [MasterdataImportController::class, 'store'])
        ->middleware(['throttle:import', 'permission:vehicles.create|items.create|mechanics.create|drivers.create'])
        ->name('masterdata.import');
    Route::get('/', fn () => redirect()->route('dashboard'))->name('home');
    Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('/pengajuan', [ServiceRequestController::class, 'index'])->middleware('permission:service-requests.view')->name('pengajuan');
    Route::get('/stock', [StockMovementController::class, 'index'])->middleware('permission:stock-movements.view')->name('stock');
    Route::get('/stock/movements', [StockMovementController::class, 'index'])->middleware('permission:stock-movements.view')->name('stock-movements.index');
    Route::get('/stock/returns', [StockMovementController::class, 'returns'])->middleware('permission:stock-movements.view')->name('stock-returns.index');
    Route::get('/stock/returns/work-orders/{workOrder}/items', [StockMovementController::class, 'returnableItems'])
        ->middleware('permission:stock-movements.view')->name('stock-returns.work-order-items');
    Route::post('/stock/returns', [StockMovementController::class, 'storeReturn'])->middleware('permission:stock-movements.create')->name('stock-returns.store');

    Route::get('/reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/reports/{report}/export/{format}', [ReportController::class, 'export'])
        ->where('report', 'stock-movements|service-requests|work-orders')->where('format', 'csv|pdf|xlsx')
        ->middleware(['throttle:exports', 'permission:reports.export'])->name('reports.export');
    Route::get('/reports/work-orders/{workOrder}/attachments/{attachment}', [ReportController::class, 'workOrderAttachment'])
        ->middleware('permission:reports.view')->name('reports.work-order-attachment');
    Route::get('/reports/{report}/detail/{record}', [ReportController::class, 'detail'])
        ->where('report', 'stock-movements|service-requests|work-orders')
        ->middleware('permission:reports.view')->name('reports.detail');
    Route::get('/reports/{report}', [ReportController::class, 'show'])
        ->where('report', 'stock-movements|service-requests|work-orders')->middleware('permission:reports.view')->name('reports.show');

    Route::get('/pengajuan/create', [ServiceRequestController::class, 'create'])->middleware('permission:service-requests.create')->name('pengajuan.create');
    Route::get('/pengajuan/vehicle-details/{vehicle}', [ServiceRequestController::class, 'vehicleDetails'])
        ->middleware('permission:service-requests.create|service-requests.update')->name('pengajuan.vehicle-details');
    Route::post('/pengajuan', [ServiceRequestController::class, 'store'])->middleware('permission:service-requests.create')->name('pengajuan.store');
    Route::get('/pengajuan/{serviceRequest}/edit', [ServiceRequestController::class, 'edit'])->middleware('permission:service-requests.update')->name('pengajuan.edit');
    Route::put('/pengajuan/{serviceRequest}', [ServiceRequestController::class, 'update'])->middleware('permission:service-requests.update')->name('pengajuan.update');
    Route::post('/pengajuan/{serviceRequest}/cancel', [ServiceRequestController::class, 'cancel'])->middleware('permission:service-requests.cancel')->name('pengajuan.cancel');
    Route::get('/pengajuan/{serviceRequest}', [ServiceRequestController::class, 'show'])->middleware('permission:service-requests.view')->name('pengajuan.show');

    Route::get('/work-orders', [WorkOrderController::class, 'index'])->middleware('permission:work-orders.view')->name('work_orders.index');
    Route::post('/work-orders', [WorkOrderController::class, 'store'])->middleware(['throttle:uploads', 'permission:work-orders.create'])->name('work_orders.store');
    Route::put('/work-orders/{work_order}', [WorkOrderController::class, 'update'])->middleware(['throttle:uploads', 'permission:work-orders.update'])->name('work_orders.update');
    Route::post('/work-orders/{work_order}/cancel', [WorkOrderController::class, 'cancel'])->middleware('permission:work-orders.cancel')->name('work_orders.cancel');
    Route::get('/work-orders/service-requests/{serviceRequest}/details', [WorkOrderController::class, 'serviceRequestDetails'])
        ->middleware('permission:work-orders.create')->name('work_orders.service-request-details');
    Route::get('/work-orders/items/{item}/serials', [WorkOrderController::class, 'itemSerials'])
        ->middleware('permission:work-orders.create')->name('work_orders.item-serials');
    Route::get('/approvals', [ApprovalController::class, 'index'])->middleware('permission:approvals.view')->name('approvals.index');
    Route::get('/approvals/pending-summary', [ApprovalController::class, 'pendingSummary'])
        ->middleware('permission:approvals.view')->name('approvals.pending-summary');
    Route::get('/approvals/{workOrder}/attachments/{attachment}', [ApprovalController::class, 'attachment'])
        ->middleware('permission:approvals.view')->whereNumber('attachment')->name('approvals.attachment');
    Route::post('/approvals/{workOrder}/decision', [ApprovalController::class, 'decide'])
        ->middleware(['throttle:approvals', 'permission:approvals.approve'])->name('approvals.decide');

    Route::get('/items', [ItemController::class, 'index'])->middleware('permission:items.view')->name('items.index');
    Route::post('/items', [ItemController::class, 'store'])->middleware('permission:items.create')->name('items.store');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->middleware('permission:items.update')->name('items.edit');
    Route::post('/items/{item}/units', [ItemController::class, 'storeUnits'])->middleware('permission:items.update')->name('items.units.store');
    Route::put('/items/{item}', [ItemController::class, 'update'])->middleware('permission:items.update')->name('items.update');
    Route::patch('/items/{item}/active', [ItemController::class, 'toggleActive'])->middleware('permission:items.update')->name('items.toggle-active');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->middleware('permission:items.delete')->name('items.destroy');

    Route::get('/vehicles', [VehicleController::class, 'index'])->middleware('permission:vehicles.view')->name('vehicles.index');
    Route::get('/vehicles/create', [VehicleController::class, 'create'])->middleware('permission:vehicles.create')->name('vehicles.create');
    Route::post('/vehicles', [VehicleController::class, 'store'])->middleware('permission:vehicles.create')->name('vehicles.store');
    Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->middleware('permission:vehicles.update')->name('vehicles.edit');
    Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->middleware('permission:vehicles.update')->name('vehicles.update');
    Route::patch('/vehicles/{vehicle}/active', [VehicleController::class, 'toggleActive'])->middleware('permission:vehicles.update')->name('vehicles.toggle-active');
    Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->middleware('permission:vehicles.delete')->name('vehicles.destroy');
    Route::get('/mechanics', [MechanicController::class, 'index'])->middleware('permission:mechanics.view')->name('mechanics.index');
    Route::get('/mechanics/create', [MechanicController::class, 'create'])->middleware('permission:mechanics.create')->name('mechanics.create');
    Route::post('/mechanics', [MechanicController::class, 'store'])->middleware('permission:mechanics.create')->name('mechanics.store');
    Route::get('/mechanics/{mechanic}/edit', [MechanicController::class, 'edit'])->middleware('permission:mechanics.update')->name('mechanics.edit');
    Route::put('/mechanics/{mechanic}', [MechanicController::class, 'update'])->middleware('permission:mechanics.update')->name('mechanics.update');
    Route::patch('/mechanics/{mechanic}/active', [MechanicController::class, 'toggleActive'])->middleware('permission:mechanics.update')->name('mechanics.toggle-active');
    Route::delete('/mechanics/{mechanic}', [MechanicController::class, 'destroy'])->middleware('permission:mechanics.delete')->name('mechanics.destroy');
    Route::get('/drivers', [DriverController::class, 'index'])->middleware('permission:drivers.view')->name('drivers.index');
    Route::post('/drivers', [DriverController::class, 'store'])->middleware('permission:drivers.create')->name('drivers.store');
    Route::put('/drivers/{driver}', [DriverController::class, 'update'])->middleware('permission:drivers.update')->name('drivers.update');
    Route::patch('/drivers/{driver}/active', [DriverController::class, 'toggleActive'])->middleware('permission:drivers.update')->name('drivers.toggle-active');
    Route::delete('/drivers/{driver}', [DriverController::class, 'destroy'])->middleware('permission:drivers.delete')->name('drivers.destroy');
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->middleware('permission:users.create')->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.update')->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.update')->name('users.update');
    Route::patch('/users/{user}/active', [UserController::class, 'toggleActive'])->middleware('permission:users.update')->name('users.toggle-active');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');
    Route::get('/permission-matrix', [UserController::class, 'permissions'])->middleware('permission:roles.manage')->name('permissions.index');
    Route::put('/permission-matrix/{role}', [UserController::class, 'updatePermissions'])->middleware('permission:roles.manage')->name('permissions.update');
});
