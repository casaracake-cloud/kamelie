<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Organization\Presentation\Controllers\CompanyController;
use App\Modules\Authorization\Presentation\Controllers\AuthorizationController;
use App\Modules\Users\Presentation\Controllers\UserController;
use App\Modules\Audit\Presentation\Controllers\AuditLogController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Endpoints protegidos para la gestión empresarial.
| Todos requieren autenticación (middleware 'auth:sanctum').
|
*/

// ── Web Store (Public) ─────────────────────────────────
Route::prefix('v1/store')->group(function () {
    Route::get('/catalog', [\App\Http\Controllers\Api\V1\StoreController::class, 'catalog']);
    Route::get('/products', [\App\Http\Controllers\Api\V1\StoreController::class, 'index']);
    Route::get('/product/{id}', [\App\Http\Controllers\Api\V1\StoreController::class, 'show']);
    Route::post('/shipping-quote', [\App\Http\Controllers\Api\V1\StoreController::class, 'shippingQuote']);
    Route::post('/checkout', [\App\Http\Controllers\Api\V1\StoreController::class, 'checkout']);
});

// ── Store Feedback Portal (Public) ─────────────────────
Route::prefix('public/store')->group(function () {
    Route::get('/staff', [\App\Modules\HR\Presentation\Controllers\HREmployeeController::class, 'getPublicStaff']);
    Route::post('/feedback', [\App\Modules\HR\Presentation\Controllers\HREmployeeController::class, 'submitFeedback'])->middleware('throttle:store-feedback');
});

Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    // ── Organization ───────────────────────────────────────
    Route::get('/companies', [CompanyController::class, 'index'])->middleware('permission:companies.view');
    Route::post('/companies', [CompanyController::class, 'store'])->middleware('permission:companies.create');

    // ── HR / Personal ─────────────────────────────────────────
    Route::get('/hr/employees', [\App\Modules\HR\Presentation\Controllers\HREmployeeController::class, 'index'])->middleware('permission:users.view');
    Route::post('/hr/employees', [\App\Modules\HR\Presentation\Controllers\HREmployeeController::class, 'store'])->middleware('permission:users.create');
    Route::put('/hr/my-profile', [\App\Modules\HR\Presentation\Controllers\HREmployeeController::class, 'updateMyProfile'])->middleware('permission:attendance.self');
    Route::post('/hr/employees/{userId}/qr', [\App\Modules\HR\Presentation\Controllers\HREmployeeController::class, 'generateQr'])->middleware('permission:users.update');
    
    Route::get('/hr/attendance', [\App\Modules\HR\Presentation\Controllers\HRAttendanceController::class, 'index'])->middleware('permission:attendance.view');
    Route::get('/hr/attendance-sites', [\App\Modules\HR\Presentation\Controllers\AttendanceSiteController::class, 'index'])->middleware('permission:attendance.view');
    Route::post('/hr/attendance-sites', [\App\Modules\HR\Presentation\Controllers\AttendanceSiteController::class, 'store'])->middleware('permission:attendance.view');
    Route::post('/hr/attendance/check-in', [\App\Modules\HR\Presentation\Controllers\HRAttendanceController::class, 'checkIn'])->middleware('permission:attendance.self');
    
    Route::get('/hr/tasks', [\App\Modules\HR\Presentation\Controllers\HRTaskController::class, 'index'])->middleware('permission:tasks.view');
    Route::post('/hr/tasks', [\App\Modules\HR\Presentation\Controllers\HRTaskController::class, 'store'])->middleware('permission:tasks.manage');
    Route::post('/production-centers', [\App\Modules\Organization\Presentation\Controllers\ProductionCenterController::class, 'store']);
    Route::post('/point-of-sales', [\App\Modules\Organization\Presentation\Controllers\PointOfSaleController::class, 'store']);
    Route::post('/cash-registers', [\App\Modules\Organization\Presentation\Controllers\CashRegisterController::class, 'store']);

    // ── Authorization ──────────────────────────────────────
    Route::get('/roles', [AuthorizationController::class, 'indexRoles'])->middleware('permission:roles.view');
    Route::post('/roles', [AuthorizationController::class, 'storeRole'])->middleware('permission:roles.create');
    Route::get('/permissions', [AuthorizationController::class, 'indexPermissions'])->middleware('permission:roles.view');

    // ── Users ──────────────────────────────────────────────
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create');
    Route::patch('/users/{id}/role', [UserController::class, 'changeRole'])->middleware('permission:users.update');

    // ── Dashboard Metrics ──────────────────────────────────
    Route::get('/dashboard/metrics', [\App\Modules\Reports\Presentation\Controllers\DashboardController::class, 'getKpis'])->middleware('permission:dashboard.view');

    // ── Audit Logs ─────────────────────────────────────────
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');

    // ── Catalog ────────────────────────────────────────────
    Route::get('/products', [\App\Modules\Catalog\Presentation\Controllers\ProductController::class, 'index'])->middleware('permission:catalog.view');
    Route::post('/products', [\App\Modules\Catalog\Presentation\Controllers\ProductController::class, 'store'])->middleware('permission:catalog.manage');
    Route::put('/products/{id}', [\App\Modules\Catalog\Presentation\Controllers\ProductController::class, 'update'])->middleware('permission:catalog.manage');
    Route::get('/categories', [\App\Modules\Catalog\Presentation\Controllers\CategoryController::class, 'index'])->middleware('permission:catalog.view');
    Route::get('/brands', [\App\Modules\Catalog\Presentation\Controllers\BrandController::class, 'index'])->middleware('permission:catalog.view');
    Route::get('/units', [\App\Modules\Catalog\Presentation\Controllers\UnitController::class, 'index'])->middleware('permission:catalog.view');
    Route::get('/variants', [\App\Modules\Catalog\Presentation\Controllers\VariantController::class, 'index'])->middleware('permission:catalog.view');
    Route::get('/price-lists', [\App\Modules\Catalog\Presentation\Controllers\PriceListController::class, 'index'])->middleware('permission:catalog.view');

    Route::post('/categories', [\App\Modules\Catalog\Presentation\Controllers\CategoryController::class, 'store'])->middleware('permission:catalog.manage');
    Route::put('/categories/{id}', [\App\Modules\Catalog\Presentation\Controllers\CategoryController::class, 'update'])->middleware('permission:catalog.manage');
    Route::post('/brands', [\App\Modules\Catalog\Presentation\Controllers\BrandController::class, 'store'])->middleware('permission:catalog.manage');
    Route::put('/brands/{id}', [\App\Modules\Catalog\Presentation\Controllers\BrandController::class, 'update'])->middleware('permission:catalog.manage');
    Route::post('/units', [\App\Modules\Catalog\Presentation\Controllers\UnitController::class, 'store'])->middleware('permission:catalog.manage');
    Route::post('/variants', [\App\Modules\Catalog\Presentation\Controllers\VariantController::class, 'store'])->middleware('permission:catalog.manage');
    Route::post('/price-lists', [\App\Modules\Catalog\Presentation\Controllers\PriceListController::class, 'store'])->middleware('permission:catalog.manage');

    // ── Customers & Suppliers ──────────────────────────────
    Route::post('/customers', [\App\Modules\Customers\Presentation\Controllers\CustomerController::class, 'store'])->middleware('permission:customers.manage');
    Route::get('/suppliers', [\App\Modules\Suppliers\Presentation\Controllers\SupplierController::class, 'index'])->middleware('permission:suppliers.view');
    Route::post('/suppliers', [\App\Modules\Suppliers\Presentation\Controllers\SupplierController::class, 'store'])->middleware('permission:suppliers.manage');

    // ── Inventory ──────────────────────────────────────────
    Route::prefix('inventory')->group(function () {
        Route::get('/levels', [\App\Modules\Inventory\Presentation\Controllers\InventoryController::class, 'getStockLevels'])->middleware('permission:inventory.view');
        Route::get('/kardex', [\App\Modules\Inventory\Presentation\Controllers\InventoryController::class, 'getKardex'])->middleware('permission:inventory.view');
        Route::get('/receivable-items', [\App\Modules\Inventory\Presentation\Controllers\InventoryController::class, 'getReceivableItems'])->middleware('permission:inventory.view');
        Route::post('/receive', [\App\Modules\Inventory\Presentation\Controllers\InventoryController::class, 'receiveStock'])->middleware('permission:inventory.receive');
        Route::post('/issue', [\App\Modules\Inventory\Presentation\Controllers\InventoryController::class, 'issueStock'])->middleware('permission:inventory.issue');
        Route::post('/transfer', [\App\Modules\Inventory\Presentation\Controllers\InventoryController::class, 'transferStock'])->middleware('permission:inventory.transfer');
    });

    // ── Purchasing ─────────────────────────────────────────
    Route::prefix('purchasing')->middleware('permission:purchasing.view,purchasing.manage')->group(function () {
        Route::get('/orders', [\App\Modules\Purchasing\Presentation\Controllers\PurchasingController::class, 'getOrders']);
        Route::post('/orders', [\App\Modules\Purchasing\Presentation\Controllers\PurchasingController::class, 'createOrder']);
        Route::post('/orders/{id}/issue', [\App\Modules\Purchasing\Presentation\Controllers\PurchasingController::class, 'issueOrder']);
        
        Route::get('/receipts', [\App\Modules\Purchasing\Presentation\Controllers\PurchasingController::class, 'getReceipts']);
        Route::post('/receipts', [\App\Modules\Purchasing\Presentation\Controllers\PurchasingController::class, 'createReceipt']);
        Route::post('/receipts/{id}/confirm', [\App\Modules\Purchasing\Presentation\Controllers\PurchasingController::class, 'confirmReceipt']);
    });

    // ── Sales ──────────────────────────────────────────────
    Route::prefix('sales')->middleware('permission:sales.view,sales.manage')->group(function () {
        Route::get('/orders', [\App\Modules\Sales\Presentation\Controllers\SalesController::class, 'getOrders']);
        Route::post('/orders', [\App\Modules\Sales\Presentation\Controllers\SalesController::class, 'createOrder']);
        Route::post('/orders/{id}/confirm', [\App\Modules\Sales\Presentation\Controllers\SalesController::class, 'confirmOrder']);
        Route::post('/orders/{id}/cancel', [\App\Modules\Sales\Presentation\Controllers\SalesController::class, 'cancelOrder']);
        
        Route::get('/shipments', [\App\Modules\Sales\Presentation\Controllers\SalesController::class, 'getShipments']);
        Route::post('/shipments', [\App\Modules\Sales\Presentation\Controllers\SalesController::class, 'createShipment']);
        Route::post('/shipments/{id}/confirm', [\App\Modules\Sales\Presentation\Controllers\SalesController::class, 'confirmShipment']);
    });

    // ── Cash Management ────────────────────────────────────
    Route::prefix('cash')->middleware('permission:cash.view,cash.manage')->group(function () {
        Route::get('/sessions', [\App\Modules\CashManagement\Presentation\Controllers\CashManagementController::class, 'getSessions']);
        Route::get('/sessions/{id}', [\App\Modules\CashManagement\Presentation\Controllers\CashManagementController::class, 'getSessionDetails']);
        Route::post('/sessions', [\App\Modules\CashManagement\Presentation\Controllers\CashManagementController::class, 'openSession']);
        Route::post('/sessions/{id}/close', [\App\Modules\CashManagement\Presentation\Controllers\CashManagementController::class, 'closeSession']);
        
        Route::post('/sessions/{id}/count', [\App\Modules\CashManagement\Presentation\Controllers\CashManagementController::class, 'performCount']);
        Route::post('/sessions/{id}/income', [\App\Modules\CashManagement\Presentation\Controllers\CashManagementController::class, 'registerIncome']);
        Route::post('/sessions/{id}/expense', [\App\Modules\CashManagement\Presentation\Controllers\CashManagementController::class, 'registerExpense']);
    });

    // ── Production ─────────────────────────────────────────
    Route::prefix('production')->group(function () {
        Route::get('/warehouses', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'getWarehouses'])->middleware('permission:production.view,pos.bake');
        Route::get('/raw-materials', [\App\Modules\Production\Presentation\Controllers\RawMaterialController::class, 'index'])->middleware('permission:production.view');
        Route::post('/raw-materials', [\App\Modules\Production\Presentation\Controllers\RawMaterialController::class, 'store'])->middleware('permission:catalog.manage');

        Route::get('/boms', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'getBoms'])->middleware('permission:production.view');
        Route::get('/boms/{id}/requirements', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'getBomRequirements'])->middleware('permission:production.view');
        Route::post('/boms', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'createBom'])->middleware('permission:production.recipes_manage');
        Route::put('/boms/{id}', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'updateBom'])->middleware('permission:production.recipes_manage');
        Route::delete('/boms/{id}', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'deleteBom'])->middleware('permission:production.recipes_manage');
        Route::post('/boms/{id}/activate', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'activateBom'])->middleware('permission:production.recipes_manage');

        Route::get('/orders', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'getMos'])->middleware('permission:production.view');
        Route::post('/orders', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'createMo'])->middleware('permission:production.orders_manage');
        Route::post('/orders/{id}/confirm', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'confirmMo'])->middleware('permission:production.orders_manage');
        Route::post('/orders/{id}/start', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'startMo'])->middleware('permission:production.orders_manage');
        Route::post('/orders/{id}/complete', [\App\Modules\Production\Presentation\Controllers\ProductionController::class, 'completeMo'])->middleware('permission:production.orders_manage');
    });

    // ── CRM (Customer Relationship) ────────────────────────
    Route::prefix('crm')->middleware('permission:crm.view,crm.manage')->group(function () {
        Route::get('/profiles', [\App\Modules\CustomerRelationship\Presentation\Controllers\CustomerProfileController::class, 'getProfiles']);
        Route::post('/profiles', [\App\Modules\CustomerRelationship\Presentation\Controllers\CustomerProfileController::class, 'createProfile']);
        Route::post('/profiles/{id}/preferences', [\App\Modules\CustomerRelationship\Presentation\Controllers\CustomerProfileController::class, 'addPreference']);
        Route::post('/profiles/{id}/tags', [\App\Modules\CustomerRelationship\Presentation\Controllers\CustomerProfileController::class, 'addTag']);
        Route::post('/trigger-sale-stats', [\App\Modules\CustomerRelationship\Presentation\Controllers\CustomerProfileController::class, 'triggerRecalculate']);
    });

    // ── Reports & Dashboards ──────────────────────────────
    Route::prefix('dashboard')->middleware('permission:dashboard.view')->group(function () {
        Route::get('/kpis', [\App\Modules\Reports\Presentation\Controllers\DashboardController::class, 'getKpis']);
    });
    
    Route::prefix('reports')->middleware('permission:reports.view')->group(function () {
        Route::get('/sales', [\App\Modules\Reports\Presentation\Controllers\ReportsController::class, 'getSales']);
    });
    
    // ── Workflow & Automation ─────────────────────────────
    Route::prefix('workflows')->middleware('permission:workflows.view,workflows.manage')->group(function () {
        Route::get('/', [\App\Modules\Workflow\Presentation\Controllers\WorkflowController::class, 'index']);
    });
    
    // ── AI Assistant ─────────────────────────────────────
    Route::prefix('ai')->middleware('permission:ai.use')->group(function () {
        Route::post('/chat', [\App\Modules\AiAssistant\Presentation\Controllers\AiChatController::class, 'sendMessage']);
        Route::get('/chat/{sessionId}', [\App\Modules\AiAssistant\Presentation\Controllers\AiChatController::class, 'getHistory']);
    });
    
    // ── Finance (CxC / CxP) ──────────────────────────────
    Route::prefix('finance')->middleware('permission:finance.view,finance.manage')->group(function () {
        Route::get('/receivables', [\App\Modules\Finance\Presentation\Controllers\ReceivablesController::class, 'index']);
        Route::post('/receivables/{id}/pay', [\App\Modules\Finance\Presentation\Controllers\ReceivablesController::class, 'applyPayment']);
    });
});

// ── POS (Punto de Venta Retail) — PROTEGIDO con auth:sanctum ─────────
// Rutas bajo /api/pos/... (sin prefijo v1, por compatibilidad con el frontend)
// REQUIEREN autenticación. Sin sesión activa retornan 401 Unauthorized.
Route::middleware('auth:sanctum')->prefix('pos')->group(function () {
    Route::get('/products', [\App\Modules\POS\Presentation\Controllers\PosController::class, 'getProducts'])->middleware('permission:pos.access');
    Route::get('/web-orders', [\App\Modules\POS\Presentation\Controllers\PosController::class, 'getWebOrders'])->middleware('permission:pos.access');
    Route::get('/bake-products', [\App\Modules\POS\Presentation\Controllers\PosBakeController::class, 'bakeProducts'])->middleware('permission:production.orders_manage,pos.bake');
    Route::get('/cake-portion-products', [\App\Modules\POS\Presentation\Controllers\PosCakePortionController::class, 'portionProducts'])->middleware('permission:pos.sell');
    Route::get('/customers/search', [\App\Modules\Customers\Presentation\Controllers\CustomerController::class, 'searchPos'])->middleware('permission:pos.customer_search');
    Route::post('/tickets', [\App\Modules\POS\Presentation\Controllers\PosController::class, 'createTicket'])->middleware('permission:pos.sell');
    Route::get('/tickets', [\App\Modules\POS\Presentation\Controllers\PosController::class, 'getTickets'])->middleware('permission:pos.access');
    Route::post('/tickets/{id}/void', [\App\Modules\POS\Presentation\Controllers\PosController::class, 'voidTicket'])->middleware('permission:pos.void');
    Route::post('/tickets/{id}/add-items', [\App\Modules\POS\Presentation\Controllers\PosController::class, 'addItems'])->middleware('permission:pos.sell');
    Route::post('/quick-bake', [\App\Modules\POS\Presentation\Controllers\PosBakeController::class, 'quickBake'])->middleware('permission:production.orders_manage,pos.bake');
    Route::post('/cut-cake', [\App\Modules\POS\Presentation\Controllers\PosCakePortionController::class, 'cutCake'])->middleware('permission:pos.sell');
});
