<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Identity\Presentation\Controllers\IdentityController;
use App\Modules\CustomerPortal\Presentation\Controllers\CustomerPortalController;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Controllers\Web\HRWebController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\StorefrontController;

Route::get('/', function () {
    return redirect('/login');
});

Route::get('/login', [PageController::class, 'authLogin'])->name('login');
Route::post('/login', [IdentityController::class, 'login']);

Route::get('/register', [PageController::class, 'authRegister'])->name('register');

Route::post('/register', [IdentityController::class, 'register']);

Route::middleware('auth')->group(function () {
    Route::post('/logout', [IdentityController::class, 'logout'])->name('logout');
    
    Route::get('/dashboard', [PageController::class, 'dashboard'])->middleware('permission:dashboard.view')->name('dashboard');
    
    // Landing Pages de Áreas de Negocio
    Route::get('/personas', [PageController::class, 'personasIndex'])->middleware('permission:customers.manage')->name('personas.index');
    Route::get('/productos', [PageController::class, 'productosIndex'])->middleware('permission:inventory.view')->name('productos.index');
    Route::get('/compras', [PageController::class, 'comprasIndex'])->middleware('permission:purchasing.view')->name('compras.index');
    Route::get('/produccion', [PageController::class, 'produccionIndex'])->middleware('permission:production.view')->name('produccion.index');
    Route::get('/finanzas', [PageController::class, 'finanzasIndex'])->middleware('permission:finance.view')->name('finanzas.index');
    
    // Sidebar: Inteligencia
    Route::get('/reports/sales', [PageController::class, 'reportsSales'])->middleware('permission:reports.view')->name('reports.sales');
    Route::get('/workflows', [PageController::class, 'workflows'])->middleware('permission:workflows.view')->name('workflows.index');
    Route::get('/ai-assistant', [PageController::class, 'aiChat'])->middleware('permission:ai.use')->name('ai.chat');

    Route::get('/settings/users',  [UserWebController::class, 'index'])->middleware('permission:users.view')->name('settings.users');
    Route::post('/settings/users', [UserWebController::class, 'store'])->middleware('permission:users.create')->name('settings.users.store');
    Route::put('/settings/users/{userId}/password', [UserWebController::class, 'updatePassword'])->middleware('permission:users.update')->name('settings.users.password');

    
    // --- HR / Staff Routes ---
    Route::get('/hr/employees',              [HRWebController::class, 'employees'])->middleware('permission:attendance.view')->name('hr.employees');
    Route::get('/hr/payroll',                [HRWebController::class, 'payroll'])->middleware('permission:attendance.view')->name('hr.payroll');
    Route::put('/hr/payroll/{userId}/profile', [HRWebController::class, 'updatePayrollProfile'])->middleware('permission:attendance.view')->name('hr.payroll.profile');
    Route::post('/hr/payroll/{userId}/pay',  [HRWebController::class, 'payPayroll'])->middleware('permission:finance.manage')->name('hr.payroll.pay');
    Route::delete('/hr/payroll/reset',       [HRWebController::class, 'resetPayrollPeriod'])->middleware('permission:finance.manage')->name('hr.payroll.reset');
    Route::get('/staff/my-profile',          [HRWebController::class, 'myProfile'])->middleware('permission:attendance.self')->name('hr.my-profile');
    Route::post('/staff/tasks/{taskId}/complete', [HRWebController::class, 'completeTask'])->middleware('permission:tasks.complete');
    Route::post('/hr/tasks/{id}/complete',   [HRWebController::class, 'completeTask'])->middleware('permission:tasks.complete');


    // --- Asistencia ---
    Route::get('/attendance/scan',    [\App\Http\Controllers\AttendanceController::class, 'showScanner'])->middleware('permission:attendance.self')->name('attendance.scan');
    Route::post('/attendance/clock',  [\App\Http\Controllers\AttendanceController::class, 'processClock'])->middleware('permission:attendance.self');
    Route::post('/attendance/manual', [HRWebController::class, 'storeManualAttendance'])->middleware('permission:attendance.view');

    Route::post('/hr/payments', [HRWebController::class, 'storePayment'])->middleware('permission:finance.manage');
    Route::post('/hr/tasks',    [HRWebController::class, 'storeTask'])->middleware('permission:tasks.manage');

    
    Route::get('/settings/company', [PageController::class, 'organization'])->middleware('permission:organization.manage')->name('settings.company');
    Route::get('/organization', [PageController::class, 'organization'])->middleware('permission:organization.manage')->name('organization.index');
    Route::post('/organization/update', [PageController::class, 'organizationUpdate'])->middleware('permission:organization.manage')->name('organization.update');
    Route::get('/storefront', [StorefrontController::class, 'edit'])->middleware('permission:organization.manage')->name('storefront.settings');
    Route::put('/storefront', [StorefrontController::class, 'update'])->middleware('permission:organization.manage')->name('storefront.settings.update');

        // --- POS ---
        Route::get('/pos', [PageController::class, 'pos'])->middleware('permission:pos.access')->name('pos.index');

    Route::prefix('catalog')->middleware('permission:catalog.view')->group(function () {
        Route::get('/', [PageController::class, 'catalogIndex'])->name('catalog.index');
        Route::get('/products', [PageController::class, 'catalogProducts'])->name('catalog.products.index');
        Route::get('/categories', [PageController::class, 'catalogCategories'])->name('catalog.categories.index');
        Route::get('/brands', [PageController::class, 'catalogBrands'])->name('catalog.brands.index');
        Route::get('/units', [PageController::class, 'catalogUnits'])->name('catalog.units.index');
        Route::get('/price-lists', [PageController::class, 'catalogPriceLists'])->name('catalog.pricelists.index');
    });

    Route::get('/customers', [\App\Modules\Customers\Presentation\Controllers\CustomerController::class, 'index'])->middleware('permission:customers.view')->name('customers.index');
    Route::post('/customers', [\App\Modules\Customers\Presentation\Controllers\CustomerController::class, 'store'])->middleware('permission:customers.manage')->name('customers.store');
    Route::put('/customers/{id}', [\App\Modules\Customers\Presentation\Controllers\CustomerController::class, 'update'])->middleware('permission:customers.manage')->name('customers.update');
    Route::patch('/customers/{id}/toggle-status', [\App\Modules\Customers\Presentation\Controllers\CustomerController::class, 'toggleStatus'])->middleware('permission:customers.manage')->name('customers.toggle-status');
    Route::delete('/customers/{id}', [\App\Modules\Customers\Presentation\Controllers\CustomerController::class, 'destroy'])->middleware('permission:customers.manage')->name('customers.destroy');

    Route::prefix('production')->middleware('permission:production.view')->group(function () {
        Route::get('/raw-materials', [PageController::class, 'productionRawMaterials'])->name('production.raw-materials.index');
        Route::get('/recipes', [PageController::class, 'productionRecipes'])->name('production.recipes.index');
        Route::get('/orders', [PageController::class, 'productionOrders'])->name('production.orders.index');
        Route::get('/orders/create', [PageController::class, 'productionOrdersCreate'])->name('production.orders.create');
    });

    Route::prefix('hr')->middleware('permission:attendance.view')->group(function () {
        Route::get('/attendance', [PageController::class, 'hrAttendance'])->name('hr.attendance.index');
        Route::get('/tasks', [PageController::class, 'hrTasks'])->name('hr.tasks.index');
    });


    Route::prefix('loyalty')->middleware('permission:loyalty.manage')->group(function () {
        Route::get('/settings', [\App\Modules\Loyalty\Presentation\Controllers\LoyaltyAdminController::class, 'settings'])->name('loyalty.settings');
        Route::post('/settings', [\App\Modules\Loyalty\Presentation\Controllers\LoyaltyAdminController::class, 'updateSettings'])->name('loyalty.settings.update');
        
        Route::get('/rules', [\App\Modules\Loyalty\Presentation\Controllers\LoyaltyAdminController::class, 'rules'])->name('loyalty.rules');
        Route::post('/rules', [\App\Modules\Loyalty\Presentation\Controllers\LoyaltyAdminController::class, 'storeRule'])->name('loyalty.rules.store');
        Route::delete('/rules/{id}', [\App\Modules\Loyalty\Presentation\Controllers\LoyaltyAdminController::class, 'destroyRule'])->name('loyalty.rules.destroy');
        
        Route::get('/accounts', [\App\Modules\Loyalty\Presentation\Controllers\LoyaltyAdminController::class, 'accounts'])->name('loyalty.accounts');
        Route::post('/accounts/{id}/adjust', [\App\Modules\Loyalty\Presentation\Controllers\LoyaltyAdminController::class, 'adjustPoints'])->name('loyalty.accounts.adjust');
        Route::post('/accounts/{id}/redeem', [\App\Modules\Loyalty\Presentation\Controllers\LoyaltyAdminController::class, 'redeemPoints'])->middleware('permission:loyalty.redeem')->name('loyalty.accounts.redeem');
    });

    Route::get('/suppliers', [PageController::class, 'suppliers'])->middleware('permission:suppliers.view')->name('suppliers.index');

    Route::prefix('inventory')->middleware('permission:inventory.view')->group(function () {
        Route::get('/kardex', [PageController::class, 'inventoryKardex'])->name('inventory.kardex');
        Route::get('/stock', [PageController::class, 'inventoryStock'])->name('inventory.stock');
    });

    Route::prefix('purchasing')->middleware('permission:purchasing.view')->group(function () {
        Route::get('/orders', [PageController::class, 'purchasingOrders'])->name('purchasing.orders');
        Route::get('/orders/create', [PageController::class, 'purchasingOrdersCreate'])->name('purchasing.orders.create');
        Route::get('/receipts', [PageController::class, 'purchasingReceipts'])->name('purchasing.receipts');
    });



    Route::prefix('cash')->middleware('permission:cash.view')->group(function () {
        Route::get('/sessions', [PageController::class, 'cashSessions'])->name('cash.sessions');
        Route::get('/sessions/{id}', [PageController::class, 'cashSessionDetails'])->name('cash.session_details');
    });
});

// Customer Portal Routes (Public / Customer Auth)

// Store Feedback Portal (Public)
Route::get('/feedback', [PageController::class, 'publicFeedback'])->name('public.feedback');

Route::prefix('mi-cuenta')->group(function () {
    Route::get('/registro', [CustomerPortalController::class, 'showRegister'])->name('customer.register.view');
    Route::post('/registro', [CustomerPortalController::class, 'register'])->name('customer.register');
    
    Route::get('/login', [CustomerPortalController::class, 'showLogin'])->name('customer.login.view');
    Route::post('/login', [CustomerPortalController::class, 'login'])->name('customer.login');
    Route::post('/logout', [CustomerPortalController::class, 'logout'])->name('customer.logout');

    Route::middleware('auth:customer')->group(function () {
        Route::get('/', [CustomerPortalController::class, 'dashboard'])->name('customer.dashboard');
    });
});

// Web Store Routes (Public)
Route::prefix('tienda')->group(function () {
    Route::get('/', [PageController::class, 'storeCatalog'])->name('store.catalog');
    Route::get('/producto/{id}', [PageController::class, 'storeProduct'])->name('store.product');
    Route::get('/carrito', [PageController::class, 'storeCart'])->name('store.cart');
    Route::get('/checkout', [PageController::class, 'storeCheckout'])->name('store.checkout');
    Route::get('/success', [PageController::class, 'storeSuccess'])->name('store.success');
});
