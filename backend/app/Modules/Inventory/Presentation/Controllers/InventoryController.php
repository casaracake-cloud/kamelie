<?php

namespace App\Modules\Inventory\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Application\UseCases\ReceiveStockUseCase;
use App\Modules\Inventory\Application\UseCases\IssueStockUseCase;
use App\Modules\Inventory\Application\UseCases\TransferStockUseCase;
use App\Modules\Inventory\Infrastructure\Models\StockLevelModel;
use App\Modules\Inventory\Infrastructure\Models\StockMovementModel;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;
use App\Modules\Catalog\Infrastructure\Models\VariantModel;
use App\Modules\Organization\Infrastructure\Models\BranchModel;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;
use App\Modules\Inventory\Domain\ValueObjects\MovementType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    public function __construct(
        private ReceiveStockUseCase $receiveUseCase,
        private IssueStockUseCase $issueUseCase,
        private TransferStockUseCase $transferUseCase
    ) {}

    public function getStockLevels(Request $request)
    {
        // For the UI, we return the projection
        $tenant = $request->attributes->get('tenantUser');
        $levels = StockLevelModel::query()
            ->whereHas('warehouse.branch', fn ($query) => $query->where('company_id', $tenant->company_id))
            ->with(['variant.product.baseUnit', 'variant.product.category', 'warehouse'])
            ->paginate(20);
        return response()->json($levels);
    }

    public function getKardex(Request $request)
    {
        // For the UI, return the immutable kardex
        $tenant = $request->attributes->get('tenantUser');
        $movements = StockMovementModel::query()
            ->whereHas('warehouse.branch', fn ($query) => $query->where('company_id', $tenant->company_id))
            ->orderBy('created_at', 'desc')
            ->paginate(50);
        return response()->json($movements);
    }

    /** Products and warehouses that may receive stock, including products at zero stock. */
    public function getReceivableItems(Request $request)
    {
        $tenant = $request->attributes->get('tenantUser');

        $products = ProductModel::query()
            ->where('company_id', $tenant->company_id)
            ->with(['baseUnit', 'category', 'variants'])
            ->orderBy('name')
            ->get();

        $warehouses = WarehouseModel::query()
            ->whereHas('branch', fn ($query) => $query->where('company_id', $tenant->company_id))
            ->orderBy('name')
            ->get(['id', 'name', 'branch_id']);

        // Companies imported from a previous installation can lack organization
        // records. Stock reception must still be possible on day one.
        if ($warehouses->isEmpty()) {
            $branch = BranchModel::query()
                ->where('company_id', $tenant->company_id)
                ->orderBy('created_at')
                ->first();

            if (!$branch) {
                $branch = BranchModel::create([
                    'id' => (string) Str::uuid(),
                    'company_id' => $tenant->company_id,
                    'name' => 'Sucursal principal',
                ]);
            }

            $warehouse = WarehouseModel::firstOrCreate(
                ['branch_id' => $branch->id, 'name' => 'AlmacÃ©n principal'],
                ['id' => (string) Str::uuid()]
            );
            $warehouses = collect([$warehouse]);
        }

        return response()->json([
            'products' => $products,
            'warehouses' => $warehouses,
        ]);
    }

    public function receiveStock(Request $request)
    {
        $data = $request->validate([
            'warehouse_id' => 'required|uuid',
            'variant_id' => 'required|uuid',
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'required|numeric|min:0',
            'type' => 'nullable|string',
            'reference_type' => 'required|string',
            'reference_id' => 'required|uuid',
            'reference_number' => 'required|string'
        ]);

        $tenant = $request->attributes->get('tenantUser');

        $warehouseIsAllowed = WarehouseModel::query()
            ->whereKey($data['warehouse_id'])
            ->whereHas('branch', fn ($query) => $query->where('company_id', $tenant->company_id))
            ->exists();
        $variantIsAllowed = VariantModel::query()
            ->whereKey($data['variant_id'])
            ->whereHas('product', fn ($query) => $query->where('company_id', $tenant->company_id))
            ->exists();

        abort_unless($warehouseIsAllowed && $variantIsAllowed, 422, 'El producto o almacÃ©n no pertenece a la empresa activa.');

        DB::transaction(function () use ($data) {
            $this->receiveUseCase->execute(
                $data['warehouse_id'],
                $data['variant_id'],
                $data['quantity'],
                $data['unit_cost'],
                MovementType::STOCK_ADJUSTMENT,
                $data['reference_type'],
                $data['reference_id'],
                $data['reference_number']
            );
        });

        return response()->json(['message' => 'Stock received successfully']);
    }

    public function issueStock(Request $request)
    {
        $data = $request->validate([
            'warehouse_id' => 'required|uuid',
            'variant_id' => 'required|uuid',
            'quantity' => 'required|numeric|min:0.01',
            'type' => 'required|string',
            'reference_type' => 'required|string',
            'reference_id' => 'required|uuid',
            'reference_number' => 'required|string'
        ]);

        DB::transaction(function () use ($data) {
            $this->issueUseCase->execute(
                $data['warehouse_id'],
                $data['variant_id'],
                $data['quantity'],
                $data['type'],
                $data['reference_type'],
                $data['reference_id'],
                $data['reference_number']
            );
        });

        return response()->json(['message' => 'Stock issued successfully']);
    }

    public function transferStock(Request $request)
    {
        $data = $request->validate([
            'from_warehouse_id' => 'required|uuid',
            'to_warehouse_id' => 'required|uuid',
            'variant_id' => 'required|uuid',
            'quantity' => 'required|numeric|min:0.01',
            'reference_type' => 'required|string',
            'reference_id' => 'required|uuid',
            'reference_number' => 'required|string'
        ]);

        $transferId = null;
        DB::transaction(function () use ($data, &$transferId) {
            $transferId = $this->transferUseCase->execute(
                $data['from_warehouse_id'],
                $data['to_warehouse_id'],
                $data['variant_id'],
                $data['quantity'],
                $data['reference_type'],
                $data['reference_id'],
                $data['reference_number']
            );
        });

        return response()->json(['message' => 'Stock transferred successfully', 'transfer_id' => $transferId]);
    }
}

