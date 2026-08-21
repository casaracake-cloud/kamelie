<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Modules\Organization\Infrastructure\Models\CompanyModel;
use App\Modules\Organization\Infrastructure\Models\BranchModel;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;
use App\Modules\Organization\Infrastructure\Models\PointOfSaleModel;
use App\Modules\Organization\Infrastructure\Models\ProductionCenterModel;
use Inertia\Inertia;

class PageController extends Controller
{
    // Auth
    public function authLogin() { return Inertia::render('Auth/Login'); }
    public function authRegister() { return Inertia::render('Auth/Register'); }

    // Dashboard & Generales
    public function dashboard() { return Inertia::render('Dashboard'); }
    public function reportsSales() { return Inertia::render('Reports/Sales'); }
    public function workflows() { return Inertia::render('Workflows/Index'); }
    public function aiChat() { return Inertia::render('Ai/Chat'); }
    public function organization(Request $request) {
        $user      = $request->user()?->user;
        $companyId = $user?->company_id;
        $company   = $companyId ? CompanyModel::find($companyId) : CompanyModel::first();
        $branches  = $company ? BranchModel::where('company_id', $company->id)->get() : collect();

        $branchData = $branches->map(function ($branch) {
            return [
                'id'                 => $branch->id,
                'name'               => $branch->name,
                'warehouses'         => WarehouseModel::where('branch_id', $branch->id)->get(['id','name'])->toArray(),
                'production_centers' => ProductionCenterModel::where('branch_id', $branch->id)->get(['id','name'])->toArray(),
                'points_of_sale'     => PointOfSaleModel::where('branch_id', $branch->id)->get(['id','name'])->toArray(),
            ];
        });

        return Inertia::render('Organization/Index', [
            'company'  => $company,
            'branches' => $branchData,
        ]);
    }

    public function organizationUpdate(Request $request) {
        $request->validate([
            'name'           => 'required|string|max:255',
            'tax_identifier' => 'nullable|string|max:100',
        ]);
        $user      = $request->user()?->user;
        $companyId = $user?->company_id;
        $company   = $companyId ? CompanyModel::find($companyId) : CompanyModel::first();
        if ($company) {
            $company->update([
                'name'           => $request->name,
                'tax_identifier' => $request->tax_identifier,
            ]);
        }
        return back()->with('success', 'Empresa actualizada correctamente.');
    }
    
    // Nuevas Landing Pages
    public function personasIndex(Request $request) {
        $user = $request->user()?->user;
        $companyId = $user ? $user->company_id : null;
        
        $totalCustomers = $companyId ? \App\Modules\Customers\Infrastructure\Models\CustomerModel::where('company_id', $companyId)->count() : 0;
        $totalSuppliers = $companyId ? \App\Modules\Suppliers\Infrastructure\Models\SupplierModel::where('company_id', $companyId)->count() : 0;
        $vipCustomers = $companyId ? \App\Modules\Customers\Infrastructure\Models\CustomerModel::where('company_id', $companyId)
            ->whereHas('loyaltyAccount', function($q) {
                $q->whereIn('tier', ['Gold', 'Platinum'])->orWhere('points_balance', '>', 500);
            })->count() : 0;

        return Inertia::render('Personas/Index', [
            'kpis' => [
                'total_customers' => $totalCustomers,
                'vip_customers' => $vipCustomers,
                'total_suppliers' => $totalSuppliers,
            ]
        ]);
    }
    public function productosIndex(Request $request) {
        $user = $request->user()?->user;
        $companyId = $user ? $user->company_id : null;
        
        $totalProducts = $companyId ? \App\Modules\Catalog\Infrastructure\Models\ProductModel::where('company_id', $companyId)->count() : 0;
        $totalCategories = $companyId ? \App\Modules\Catalog\Infrastructure\Models\CategoryModel::where('company_id', $companyId)->count() : 0;
        $lowStock = 0; // Pending inventory_levels table

        return Inertia::render('Productos/Index', [
            'kpis' => [
                'total_products' => $totalProducts,
                'low_stock' => $lowStock,
                'total_categories' => $totalCategories,
            ]
        ]);
    }
    public function comprasIndex(Request $request) {
        $user = $request->user()?->user;
        $companyId = $user ? $user->company_id : null;
        
        $ordenesAbiertas = $companyId ? \App\Modules\Purchasing\Infrastructure\Models\PurchaseOrderModel::where('company_id', $companyId)
            ->whereIn('status', ['Pending', 'Draft', 'Processing', 'pending', 'draft'])
            ->count() : 0;
            
        $recepcionesPendientes = $companyId ? \App\Modules\Purchasing\Infrastructure\Models\PurchaseReceiptModel::where('company_id', $companyId)
            ->whereIn('status', ['Pending', 'pending', 'In Transit', 'in_transit'])
            ->count() : 0;
            
        $totalCompradoMes = $companyId ? \App\Modules\Purchasing\Infrastructure\Models\PurchaseOrderModel::where('company_id', $companyId)
            ->whereMonth('created_at', \Carbon\Carbon::now()->month)
            ->whereYear('created_at', \Carbon\Carbon::now()->year)
            ->sum('total_amount') : 0;

        return Inertia::render('Compras/Index', [
            'kpis' => [
                'ordenes_abiertas' => $ordenesAbiertas,
                'recepciones_pendientes' => $recepcionesPendientes,
                'total_comprado_mes' => $totalCompradoMes,
            ]
        ]);
    }
    public function produccionIndex(Request $request) {
        $user = $request->user()?->user;
        $companyId = $user ? $user->company_id : null;
        
        $ordenesActivas = $companyId ? \App\Modules\Production\Infrastructure\Models\ManufacturingOrderModel::where('company_id', $companyId)
            ->whereIn('status', ['Draft', 'Confirmed', 'In Progress', 'draft', 'confirmed', 'in_progress'])
            ->count() : 0;
            
        $produccionDia = $companyId ? \App\Modules\Production\Infrastructure\Models\ManufacturingOrderModel::where('company_id', $companyId)
            ->whereDate('scheduled_date', \Carbon\Carbon::today())
            ->sum('planned_quantity') : 0;
            
        $recetasTotales = $companyId ? \App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel::where('company_id', $companyId)
            ->count() : 0;

        return Inertia::render('Produccion/Index', [
            'kpis' => [
                'ordenes_activas' => $ordenesActivas,
                'produccion_dia' => $produccionDia,
                'recetas_totales' => $recetasTotales,
            ]
        ]);
    }
    public function finanzasIndex(Request $request) {
        $user = $request->user()?->user;
        $companyId = $user ? $user->company_id : null;
        
        $cajasAbiertas = $companyId ? \App\Modules\CashManagement\Infrastructure\Models\CashSessionModel::where('company_id', $companyId)
            ->whereIn('status', ['Open', 'open', 'Abierta'])
            ->count() : 0;
            
        $sessionIds = $companyId ? \App\Modules\CashManagement\Infrastructure\Models\CashSessionModel::where('company_id', $companyId)->pluck('id') : [];
        
        $ingresosHoy = empty($sessionIds) ? 0 : \App\Modules\CashManagement\Infrastructure\Models\CashMovementModel::whereIn('cash_session_id', $sessionIds)
            ->whereDate('created_at', \Carbon\Carbon::today())
            ->whereIn('movement_type', ['In', 'in', 'Ingreso', 'Income', 'Sale'])
            ->sum('amount');
            
        $egresosHoy = empty($sessionIds) ? 0 : \App\Modules\CashManagement\Infrastructure\Models\CashMovementModel::whereIn('cash_session_id', $sessionIds)
            ->whereDate('created_at', \Carbon\Carbon::today())
            ->whereIn('movement_type', ['Out', 'out', 'Egreso', 'Expense', 'Payment'])
            ->sum('amount');

        return Inertia::render('Finanzas/Index', [
            'kpis' => [
                'cajas_abiertas' => $cajasAbiertas,
                'ingresos_hoy' => $ingresosHoy,
                'egresos_hoy' => $egresosHoy,
            ]
        ]);
    }
    
    // POS
    public function pos() { return Inertia::render('POS/Index'); }

    // Catálogo
    public function catalogIndex() { return Inertia::render('Catalog/Index'); }
    public function catalogProducts() { return Inertia::render('Catalog/Products/Index'); }
    public function catalogCategories() { return Inertia::render('Catalog/Categories/Index'); }
    public function catalogBrands() { return Inertia::render('Catalog/Brands/Index'); }
    public function catalogUnits() { return Inertia::render('Catalog/Units/Index'); }
    public function catalogPriceLists() { return Inertia::render('Catalog/PriceLists/Index'); }

    // Producción
    public function productionRawMaterials() { return Inertia::render('Production/RawMaterials/Index'); }
    public function productionRecipes() { return Inertia::render('Production/Recipes/Index'); }
    public function productionOrders() { return Inertia::render('Production/Orders/Index'); }
    public function productionOrdersCreate() { return Inertia::render('Production/Orders/Create'); }

    // Recursos Humanos
    public function hrAttendance() { return Inertia::render('HR/Attendance/Index'); }
    public function hrTasks() { return Inertia::render('HR/Tasks/Index'); }
    public function publicFeedback() { return Inertia::render('Public/StoreFeedback'); }

    // Inventario y Proveedores
    public function suppliers() { return Inertia::render('Suppliers/Index'); }
    public function inventoryKardex() { return Inertia::render('Inventory/Kardex'); }
    public function inventoryStock() { return Inertia::render('Inventory/Stock'); }

    // Compras
    public function purchasingOrders() { return Inertia::render('Purchasing/Orders'); }
    public function purchasingOrdersCreate() { return Inertia::render('Purchasing/Orders/Create'); }
    public function purchasingReceipts() { return Inertia::render('Purchasing/Receipts'); }

    // Caja
    public function cashSessions() { return Inertia::render('CashManagement/Sessions'); }
    public function cashSessionDetails() { return Inertia::render('CashManagement/SessionDetails'); }

    // Tienda Web (Pública)
    public function storeCatalog() { return Inertia::render('Store/Catalog'); }
    public function storeProduct($id) { return Inertia::render('Store/ProductDetail', ['id' => $id]); }
    public function storeCart() { return Inertia::render('Store/Cart'); }
    public function storeCheckout() { return Inertia::render('Store/Checkout'); }
    public function storeSuccess(Request $request) {
        $companyId = \App\Modules\Organization\Infrastructure\Models\CompanyModel::query()->orderBy('created_at')->value('id');
        $whatsappNumber = $companyId
            ? \Illuminate\Support\Facades\DB::table('storefront_settings')->where('company_id', $companyId)->value('whatsapp_number')
            : null;

        return Inertia::render('Store/Success', [
            'order_id' => $request->query('order_id'),
            'whatsapp_number' => $whatsappNumber,
        ]);
    }
}
