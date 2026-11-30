<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserShiftController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/pos');

// ---------- Authentication ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

// ---------- Everything else needs a signed-in, active user ----------
Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ----- Register / transaction (Admin + Cashier) -----
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/operator', [PosController::class, 'switchOperator'])->name('pos.operator');
    Route::post('/pos/checkout', [CheckoutController::class, 'store'])->name('pos.checkout');
    Route::get('/pos/checkout', fn () => redirect()->route('pos.index'));

    Route::prefix('pos/cart')->name('pos.cart.')->controller(CartController::class)->group(function () {
        Route::post('scan', 'scan')->name('scan');
        Route::post('add/{product}', 'add')->name('add')->whereNumber('product');
        Route::post('qty/{product}/{delta}', 'adjust')->name('adjust')->whereNumber('product')->where('delta', '-1|1');
        Route::post('line/{product}/void', 'removeLine')->name('line.void')->whereNumber('product');
        Route::post('void', 'voidTransaction')->name('void');
        Route::post('numpad/{key}', 'numpad')->name('numpad')->where('key', '[0-9]{1,2}|BACK|CLEAR');
        Route::post('tender/{amount}', 'tender')->name('tender')->where('amount', 'EXACT|[0-9]+');
        Route::post('vat', 'toggleVat')->name('vat');
        Route::post('discount', 'setDiscount')->name('discount');
        Route::post('discount/clear', 'clearDiscount')->name('discount.clear');
        Route::post('payment/{method}', 'paymentMethod')->name('payment')->where('method', '[a-z]+');
    });

    // ----- Master data -----
    Route::resource('products', ProductController::class)->except('show');
    Route::resource('categories', CategoryController::class)->except(['create', 'show']);

    // ----- Inventory -----
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
    Route::post('/inventory/restock-low', [InventoryController::class, 'restockLow'])->name('inventory.restock-low');
    Route::post('/inventory/{product}/restock', [InventoryController::class, 'restock'])->name('inventory.restock')->whereNumber('product');

    // ----- Sales / transactions history -----
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show')->whereNumber('sale');
    Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void')->whereNumber('sale');

    // ----- Reports & audit trail (Admin) -----
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show')->where('report', 'sales|inventory');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');

    // ----- Staff Shift Clock-In / Clock-Out & Logs -----
    Route::get('/shift-logs', [UserShiftController::class, 'logs'])->name('shifts.logs');
    Route::post('/users/{user}/clock-in', [UserShiftController::class, 'clockIn'])->name('users.clock-in')->whereNumber('user');
    Route::post('/users/{user}/clock-out', [UserShiftController::class, 'clockOut'])->name('users.clock-out')->whereNumber('user');

    // ----- User management (Admin) -----
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle')->whereNumber('user');
});