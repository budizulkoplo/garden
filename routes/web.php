<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyUnitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PosPreOrderController;
use App\Http\Controllers\ProductController;

/*
LOGIN
*/
Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->name('authenticate');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

/*
PROTECTED
*/
Route::middleware(['checklogin', 'companyunit'])->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('main');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/master-customer', [ModuleController::class, 'customers'])->name('customers.index');
    Route::post('/master-customer', [ModuleController::class, 'storeCustomer'])->name('customers.store');
    Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
    Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
    Route::post('/produk/{product}/update', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/produk/{product}/stok', [ProductController::class, 'adjustStock'])->name('products.stock');

    Route::get('/bahan-baku', [ModuleController::class, 'ingredients'])->name('ingredients.index');
    Route::post('/bahan-baku', [ModuleController::class, 'storeIngredient'])->name('ingredients.store');
    Route::post('/bahan-baku/{ingredient}/update', [ModuleController::class, 'updateIngredient'])->name('ingredients.update');
    Route::delete('/bahan-baku/{ingredient}', [ModuleController::class, 'destroyIngredient'])->name('ingredients.destroy');
    Route::get('/belanja-stok', [ModuleController::class, 'purchases'])->name('purchases.index');
    Route::post('/belanja-stok', [ModuleController::class, 'storePurchase'])->name('purchases.store');
    Route::get('/mutasi-stok', [ModuleController::class, 'stockMovements'])->name('inventory.movements');
    Route::post('/mutasi-stok', [ModuleController::class, 'storeStockMovement'])->name('inventory.movements.store');
    Route::get('/stok-opname', [ModuleController::class, 'stockOpnames'])->name('stock-opnames.index');
    Route::post('/stok-opname', [ModuleController::class, 'storeStockOpname'])->name('stock-opnames.store');

    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
    Route::get('/pos/{sale}/nota', [PosController::class, 'receipt'])->name('pos.receipt');
    Route::get('/pre-order', [PosPreOrderController::class, 'index'])->name('preorders.index');
    Route::post('/pre-order', [PosPreOrderController::class, 'store'])->name('preorders.store');
    Route::post('/pre-order/{preOrder}/status', [PosPreOrderController::class, 'updateStatus'])->name('preorders.status');
    Route::get('/laporan', [ModuleController::class, 'reports'])->name('reports.index');
    Route::get('/laporan/penjualan', [PosController::class, 'reports'])->name('reports.sales');
    Route::get('/laporan/persediaan', [ModuleController::class, 'inventoryReport'])->name('reports.inventory');
    Route::get('/laporan/pembelian', [ModuleController::class, 'purchaseReport'])->name('reports.purchases');

    Route::middleware('systemadmin')->group(function () {
        Route::get('/company-units', [CompanyUnitController::class, 'index'])->name('company-units.index');
        Route::post('/company-units', [CompanyUnitController::class, 'store'])->name('company-units.store');
        Route::post('/company-units/{companyUnit}/update', [CompanyUnitController::class, 'update'])->name('company-units.update');
        Route::post('/company-units/switch', [CompanyUnitController::class, 'switch'])->name('company-units.switch');
        Route::post('/users', [CompanyUnitController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/unit', [CompanyUnitController::class, 'assignUser'])->name('users.assign');
        Route::post('/users/{user}/system-admin', [CompanyUnitController::class, 'setSystemAdmin'])->name('users.system-admin');
    });

});
