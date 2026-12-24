<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\CompanyUnitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\HrisController;
use App\Http\Controllers\HrisOperationsController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PosPreOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\TransactionCategoryController;
use Illuminate\Support\Facades\Route;

/*
LOGIN
*/
Route::domain('mobile.gardensystem.web.id')->group(function () {
    Route::redirect('/', '/login');
    Route::get('/login', [EmployeePortalController::class, 'login']);
    Route::post('/login', [EmployeePortalController::class, 'authenticate']);
});

Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->name('authenticate');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('mobile')->name('mobile.')->group(function () {
    Route::get('/login', [EmployeePortalController::class, 'login'])->name('login');
    Route::post('/login', [EmployeePortalController::class, 'authenticate'])->name('authenticate');

    Route::middleware('employeeportal')->group(function () {
        Route::get('/', [EmployeePortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [EmployeePortalController::class, 'logout'])->name('logout');
        Route::get('/presensi', [EmployeePortalController::class, 'attendance'])->name('attendance');
        Route::post('/presensi/masuk', [EmployeePortalController::class, 'checkIn'])->name('attendance.check-in');
        Route::post('/presensi/pulang', [EmployeePortalController::class, 'checkOut'])->name('attendance.check-out');
        Route::get('/izin', [EmployeePortalController::class, 'leaveRequests'])->name('leave-requests');
        Route::post('/izin', [EmployeePortalController::class, 'storeLeaveRequest'])->name('leave-requests.store');
        Route::get('/pre-order', [EmployeePortalController::class, 'preOrders'])->name('preorders');
        Route::get('/slip-gaji', [EmployeePortalController::class, 'payroll'])->name('payroll');
        Route::get('/slip-gaji/{payroll}', [EmployeePortalController::class, 'payrollSlip'])->name('payroll.slip');
    });
});

/*
PROTECTED
*/
Route::middleware(['checklogin', 'companyunit', 'menuaccess'])->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('main');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/ubah-password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::post('/ubah-password', [AuthController::class, 'updatePassword'])->name('password.update');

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
    Route::get('/hutang', [ModuleController::class, 'purchaseDebts'])->name('purchases.debts');
    Route::post('/hutang/{purchase}/pelunasan', [ModuleController::class, 'payPurchaseDebt'])->name('purchases.debts.pay');
    Route::get('/pengeluaran', [ModuleController::class, 'expenses'])->name('expenses.index');
    Route::post('/pengeluaran', [ModuleController::class, 'storeExpense'])->name('expenses.store');
    Route::get('/master/kategori-transaksi', [TransactionCategoryController::class, 'index'])->name('transaction-categories.index');
    Route::post('/master/kategori-transaksi', [TransactionCategoryController::class, 'store'])->name('transaction-categories.store');
    Route::post('/master/kategori-transaksi/{transactionCategory}', [TransactionCategoryController::class, 'update'])->name('transaction-categories.update');
    Route::delete('/master/kategori-transaksi/{transactionCategory}', [TransactionCategoryController::class, 'destroy'])->name('transaction-categories.destroy');
    Route::get('/mutasi-stok', [ModuleController::class, 'stockMovements'])->name('inventory.movements');
    Route::post('/mutasi-stok', [ModuleController::class, 'storeStockMovement'])->name('inventory.movements.store');
    Route::get('/stok-opname', [ModuleController::class, 'stockOpnames'])->name('stock-opnames.index');
    Route::post('/stok-opname', [ModuleController::class, 'storeStockOpname'])->name('stock-opnames.store');
    Route::get('/aset', [AssetController::class, 'index'])->name('assets.index');
    Route::get('/aset/tambah', [AssetController::class, 'create'])->name('assets.create');
    Route::post('/aset', [AssetController::class, 'store'])->name('assets.store');
    Route::get('/aset/nomor-nota', [AssetController::class, 'generateNotaNumber'])->name('assets.generate-nota');

    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
    Route::get('/pos/drafts', [PosController::class, 'drafts'])->name('pos.drafts.index');
    Route::post('/pos/drafts', [PosController::class, 'storeDraft'])->name('pos.drafts.store');
    Route::delete('/pos/drafts/{draft}', [PosController::class, 'destroyDraft'])->name('pos.drafts.destroy');
    Route::get('/riwayat-transaksi', [PosController::class, 'history'])->name('pos.history');
    Route::get('/riwayat-transaksi/{sale}/edit', [PosController::class, 'editSale'])->name('pos.history.edit');
    Route::put('/riwayat-transaksi/{sale}', [PosController::class, 'updateSale'])->name('pos.history.update');
    Route::get('/pos/{sale}/nota', [PosController::class, 'receipt'])->name('pos.receipt');
    Route::get('/pos/{sale}/nota/pdf', [PosController::class, 'receiptPdf'])->name('pos.receipt.pdf');
    Route::get('/pre-order', [PosPreOrderController::class, 'index'])->name('preorders.index');
    Route::get('/pre-order/create', [PosPreOrderController::class, 'create'])->name('preorders.create');
    Route::post('/pre-order/notifikasi/dibaca', [PosPreOrderController::class, 'markNotificationsRead'])->name('preorders.notifications.read');
    Route::post('/pre-order', [PosPreOrderController::class, 'store'])->name('preorders.store');
    Route::get('/pre-order/{preOrder}/edit', [PosPreOrderController::class, 'edit'])->name('preorders.edit');
    Route::put('/pre-order/{preOrder}', [PosPreOrderController::class, 'update'])->name('preorders.update');
    Route::get('/pre-order/{preOrder}/nota', [PosPreOrderController::class, 'receipt'])->name('preorders.receipt');
    Route::post('/pre-order/{preOrder}/status', [PosPreOrderController::class, 'updateStatus'])->name('preorders.status');
    Route::get('/laporan', [ModuleController::class, 'reports'])->name('reports.index');
    Route::get('/laporan/harian', [ReportController::class, 'daily'])->name('reports.daily');
    Route::get('/laporan/bulanan', [ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('/laporan/penjualan', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/laporan/transaksi', [ReportController::class, 'transactions'])->name('reports.transactions');
    Route::get('/laporan/persediaan', [ReportController::class, 'inventory'])->name('reports.inventory');
    Route::get('/laporan/keuangan', [ReportController::class, 'financial'])->name('reports.financial');
    Route::get('/laporan/kasir', [ReportController::class, 'cashiers'])->name('reports.cashiers');
    Route::get('/laporan/pelanggan', [ReportController::class, 'customers'])->name('reports.customers');
    Route::get('/laporan/pembelian', [ModuleController::class, 'purchaseReport'])->name('reports.purchases');

    Route::prefix('hris')->name('hris.')->group(function () {
        Route::get('/pegawai', [HrisController::class, 'employees'])->name('employees.index');
        Route::post('/pegawai', [HrisController::class, 'storeEmployee'])->name('employees.store');
        Route::post('/pegawai/{employee}', [HrisController::class, 'updateEmployee'])->name('employees.update');
        Route::delete('/pegawai/{employee}', [HrisController::class, 'destroyEmployee'])->name('employees.destroy');
        Route::get('/jam-kerja', [HrisOperationsController::class, 'workHours'])->name('work-hours.index');
        Route::post('/jam-kerja', [HrisOperationsController::class, 'storeShift'])->name('work-hours.store');
        Route::post('/jam-kerja/{workShift}', [HrisOperationsController::class, 'updateShift'])->name('work-hours.update');
        Route::delete('/jam-kerja/{workShift}', [HrisOperationsController::class, 'destroyShift'])->name('work-hours.destroy');
        Route::get('/absensi', [HrisController::class, 'attendance'])->name('attendance.index');
        Route::get('/absensi/data', [HrisController::class, 'attendanceData'])->name('attendance.data');
        Route::get('/jadwal-kerja', [HrisOperationsController::class, 'schedules'])->name('schedules.index');
        Route::post('/jadwal-kerja', [HrisOperationsController::class, 'saveSchedule'])->name('schedules.store');
        Route::get('/pengajuan-izin', [HrisOperationsController::class, 'leaveRequests'])->name('leave-requests.index');
        Route::post('/pengajuan-izin', [HrisOperationsController::class, 'storeLeaveRequest'])->name('leave-requests.store');
        Route::post('/pengajuan-izin/{leaveRequest}/review', [HrisOperationsController::class, 'reviewLeaveRequest'])->name('leave-requests.review');
        Route::delete('/pengajuan-izin/{leaveRequest}', [HrisOperationsController::class, 'destroyLeaveRequest'])->name('leave-requests.destroy');
        Route::get('/master-gaji', [HrisOperationsController::class, 'salaryMasters'])->name('salary-masters.index');
        Route::post('/master-gaji', [HrisOperationsController::class, 'storeSalaryMaster'])->name('salary-masters.store');
        Route::post('/master-gaji/{salaryMaster}', [HrisOperationsController::class, 'updateSalaryMaster'])->name('salary-masters.update');
        Route::delete('/master-gaji/{salaryMaster}', [HrisOperationsController::class, 'destroySalaryMaster'])->name('salary-masters.destroy');
        Route::get('/payroll', [HrisOperationsController::class, 'payroll'])->name('payroll.index');
        Route::post('/payroll/generate', [HrisOperationsController::class, 'generatePayroll'])->name('payroll.generate');
        Route::post('/payroll/{payroll}/update', [HrisOperationsController::class, 'updatePayroll'])->name('payroll.update');
        Route::post('/payroll/{payroll}/status', [HrisOperationsController::class, 'updatePayrollStatus'])->name('payroll.status');
        Route::get('/bonus', [HrisOperationsController::class, 'bonuses'])->name('bonuses.index');
        Route::post('/bonus', [HrisOperationsController::class, 'storeBonus'])->name('bonuses.store');
        Route::post('/bonus/{bonus}', [HrisOperationsController::class, 'updateBonus'])->name('bonuses.update');
        Route::delete('/bonus/{bonus}', [HrisOperationsController::class, 'destroyBonus'])->name('bonuses.destroy');
    });

    Route::middleware('systemadmin')->group(function () {
        Route::get('/company-units', [CompanyUnitController::class, 'index'])->name('company-units.index');
        Route::post('/company-units', [CompanyUnitController::class, 'store'])->name('company-units.store');
        Route::post('/company-units/{companyUnit}/update', [CompanyUnitController::class, 'update'])->name('company-units.update');
        Route::post('/company-units/switch', [CompanyUnitController::class, 'switch'])->name('company-units.switch');
        Route::post('/users', [CompanyUnitController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/update', [CompanyUnitController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{user}/unit', [CompanyUnitController::class, 'assignUser'])->name('users.assign');
        Route::post('/users/{user}/system-admin', [CompanyUnitController::class, 'setSystemAdmin'])->name('users.system-admin');
        Route::post('/users/{user}/roles', [CompanyUnitController::class, 'syncUserRoles'])->name('users.roles');
        Route::get('/master/roles', [RoleManagementController::class, 'index'])->name('roles.index');
        Route::post('/master/roles', [RoleManagementController::class, 'store'])->name('roles.store');
        Route::post('/master/roles/{role}', [RoleManagementController::class, 'update'])->name('roles.update');
        Route::delete('/master/roles/{role}', [RoleManagementController::class, 'destroy'])->name('roles.destroy');
        Route::get('/master/role-menus', [RoleManagementController::class, 'menus'])->name('role-menus.index');
        Route::post('/master/role-menus/{role}', [RoleManagementController::class, 'updateMenus'])->name('role-menus.update');
    });

});
