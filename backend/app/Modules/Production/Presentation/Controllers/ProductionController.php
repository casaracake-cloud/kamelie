<?php

namespace App\Modules\Production\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Production\Application\UseCases\CreateBillOfMaterialsUseCase;
use App\Modules\Production\Application\UseCases\ActivateBillOfMaterialsUseCase;
use App\Modules\Production\Application\UseCases\CreateManufacturingOrderUseCase;
use App\Modules\Production\Application\UseCases\ConfirmManufacturingOrderUseCase;
use App\Modules\Production\Application\UseCases\StartManufacturingOrderUseCase;
use App\Modules\Production\Application\UseCases\CompleteManufacturingOrderUseCase;
use App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel;
use App\Modules\Production\Infrastructure\Models\BomComponentModel;
use App\Modules\Production\Infrastructure\Models\ManufacturingOrderModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;
use App\Modules\Catalog\Infrastructure\Models\VariantModel;
use App\Modules\Inventory\Infrastructure\Models\StockLevelModel;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;

class ProductionController extends Controller
{
    public function __construct(
        private CreateBillOfMaterialsUseCase $createBom,
        private ActivateBillOfMaterialsUseCase $activateBom,
        private CreateManufacturingOrderUseCase $createMo,
        private ConfirmManufacturingOrderUseCase $confirmMo,
        private StartManufacturingOrderUseCase $startMo,
        private CompleteManufacturingOrderUseCase $completeMo
    ) {}

    // ── BOM ──────────────────────────────────────────────
    public function getBoms(Request $request)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        $perPage = min(max((int) $request->query('per_page', 100), 1), 100);
        $boms = BillOfMaterialsModel::with(['product.baseUnit', 'components.product.baseUnit'])
            ->where('company_id', $companyId)
            ->where('status', '!=', \App\Modules\Production\Domain\ValueObjects\BomStatus::ARCHIVED)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $boms->getCollection()->each(function (BillOfMaterialsModel $bom): void {
            $totalCost = 0.0;
            foreach ($bom->components as $component) {
                $variantIds = \App\Modules\Catalog\Infrastructure\Models\VariantModel::where('product_id', $component->product_id)->pluck('id');
                $unitCost = (float) \App\Modules\Inventory\Infrastructure\Models\StockLevelModel::whereIn('variant_id', $variantIds)->avg('average_unit_cost');
                $component->setAttribute('unit_cost', $unitCost);
                $component->setAttribute('line_cost', $unitCost * (float) $component->quantity);
                $totalCost += $unitCost * (float) $component->quantity;
            }

            $bom->setAttribute('estimated_total_cost', $totalCost);
            $bom->setAttribute('estimated_unit_cost', $totalCost / max((float) $bom->base_quantity, 0.0001));
        });
        return response()->json($boms);
    }

    /** Preview the exact materials required for a requested output quantity. */
    public function getBomRequirements(Request $request, string $id)
    {
        $data = $request->validate(['quantity' => 'required|numeric|min:0.01']);
        $companyId = $request->attributes->get('tenantUser')->company_id;
        $bom = BillOfMaterialsModel::with(['product.baseUnit', 'components.product.baseUnit'])
            ->where('company_id', $companyId)
            ->findOrFail($id);
        $ratio = (float) $data['quantity'] / (float) $bom->base_quantity;

        $components = $bom->components->map(function (BomComponentModel $component) use ($ratio) {
            $variantIds = VariantModel::where('product_id', $component->product_id)->pluck('id');
            $levels = StockLevelModel::whereIn('variant_id', $variantIds)->get();
            $onHand = (float) $levels->sum('quantity_on_hand');
            $unitCost = $onHand > 0
                ? (float) $levels->sum(fn (StockLevelModel $level) => $level->quantity_on_hand * $level->average_unit_cost) / $onHand
                : 0.0;

            return [
                'product_id' => $component->product_id,
                'name' => $component->product?->name,
                'usage' => $component->usage,
                'unit' => $component->product?->baseUnit?->abbreviation,
                'quantity_required' => round((float) $component->quantity * $ratio, 4),
                'available_quantity' => (float) $levels->sum(fn (StockLevelModel $level) => $level->quantity_on_hand - $level->quantity_reserved),
                'unit_cost' => $unitCost,
                'line_cost' => round((float) $component->quantity * $ratio * $unitCost, 4),
            ];
        });

        return response()->json([
            'bom_id' => $bom->id,
            'product' => $bom->product,
            'planned_quantity' => (float) $data['quantity'],
            'components' => $components,
            'estimated_total_cost' => round((float) $components->sum('line_cost'), 4),
        ]);
    }

    public function createBom(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|uuid',
            'reference' => 'nullable|string|max:100',
            'base_quantity' => 'required|numeric|min:0.01',
            'output_type' => 'nullable|string|in:SemiFinished,FinishedGood',
            'production_category' => 'nullable|string|in:Masas,Toppings y rellenos,Galletas,Brownies,Bizcochuelos,Tortas,Otros',
            'components' => 'required|array|min:1',
            'components.*.product_id' => 'required|uuid',
            'components.*.quantity' => 'required|numeric|min:0.01',
            'components.*.usage' => 'nullable|string|max:100',
            'image_url' => 'nullable|string'
        ]);
        
        $companyId = $request->attributes->get('tenantUser')->company_id;

        abort_unless(\App\Modules\Catalog\Infrastructure\Models\ProductModel::where('id', $data['product_id'])->where('company_id', $companyId)->exists(), 422, 'Producto invÃ¡lido para la empresa activa.');

        $output = ProductModel::where('id', $data['product_id'])->where('company_id', $companyId)->firstOrFail();
        abort_if($output->product_type === 'RawMaterial', 422, 'Un insumo no puede ser el resultado de una receta.');
        $componentIds = collect($data['components'])->pluck('product_id');
        abort_if($componentIds->contains($output->id), 422, 'Una receta no puede consumirse a sí misma.');
        abort_unless(ProductModel::where('company_id', $companyId)->whereIn('id', $componentIds)->count() === $componentIds->unique()->count(), 422, 'Uno o más componentes no pertenecen a la empresa activa.');
        VariantModel::firstOrCreate(
            ['product_id' => $output->id, 'name' => 'Estándar'],
            ['id' => (string) Str::uuid(), 'sku' => 'PROD-' . strtoupper(substr(str_replace('-', '', $output->id), 0, 10))]
        );
        ProductModel::whereIn('id', $componentIds)->get()->each(function (ProductModel $component): void {
            VariantModel::firstOrCreate(
                ['product_id' => $component->id, 'name' => 'Estándar'],
                ['id' => (string) Str::uuid(), 'sku' => 'PROD-' . strtoupper(substr(str_replace('-', '', $component->id), 0, 10))]
            );
        });
        $version = (int) BillOfMaterialsModel::where('product_id', $output->id)->max('version') + 1;
        $reference = $data['reference'] ?: 'REC-' . strtoupper(Str::slug($output->name, '-')) . '-V' . $version;

        $bom = DB::transaction(function () use ($data, $companyId, $output, $version, $reference) {
            $bom = $this->createBom->execute(
                $companyId,
                $data['product_id'],
                $reference,
                $version,
                $data['base_quantity'],
                $data['components']
            );
            $this->activateBom->execute($bom->getId());
            $output->update([
                'product_type' => $data['output_type'] ?? $output->product_type,
                'production_category' => $data['production_category'] ?? $output->production_category ?? 'Otros',
            ]);
            return $bom;
        });

        if (isset($data['image_url'])) {
            $product = \App\Modules\Catalog\Infrastructure\Models\ProductModel::find($data['product_id']);
            if ($product) {
                $product->image_url = $data['image_url'];
                $product->save();
            }
        }

        return response()->json(['message' => 'BoM created', 'id' => $bom->getId()]);
    }

    public function activateBom(Request $request, string $id)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        abort_unless(BillOfMaterialsModel::where('id', $id)->where('company_id', $companyId)->exists(), 404);
        DB::transaction(function () use ($id) {
            $this->activateBom->execute($id);
        });

        return response()->json(['message' => 'BoM activated']);
    }

    public function updateBom(Request $request, string $id)
    {
        $data = $request->validate([
            'reference' => 'required|string',
            'base_quantity' => 'required|numeric|min:0.01',
            'production_category' => 'nullable|string|in:Masas,Toppings y rellenos,Galletas,Brownies,Bizcochuelos,Tortas,Otros',
            'components' => 'required|array|min:1',
            'components.*.product_id' => 'required|uuid',
            'components.*.quantity' => 'required|numeric|min:0.01',
            'components.*.usage' => 'nullable|string|max:100',
            'image_url' => 'nullable|string'
        ]);
        
        $companyId = $request->attributes->get('tenantUser')->company_id;
        DB::transaction(function () use ($id, $data, $companyId) {
            $bom = BillOfMaterialsModel::where('company_id', $companyId)->findOrFail($id);
            $bom->update([
                'reference' => $data['reference'],
                'base_quantity' => $data['base_quantity'],
            ]);
            
            $bom->components()->delete();
            
            foreach ($data['components'] as $comp) {
                $bom->components()->create([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'product_id' => $comp['product_id'],
                    'quantity' => $comp['quantity'],
                    'usage' => $comp['usage'] ?? null,
                ]);
            }
            
            if (isset($data['image_url'])) {
                $product = \App\Modules\Catalog\Infrastructure\Models\ProductModel::find($bom->product_id);
                if ($product) {
                    $product->image_url = $data['image_url'];
                    $product->save();
                }
            }

            if (array_key_exists('production_category', $data)) {
                ProductModel::where('id', $bom->product_id)->update([
                    'production_category' => $data['production_category'] ?? 'Otros',
                ]);
            }
        });
        
        return response()->json(['message' => 'BoM updated']);
    }

    public function deleteBom(Request $request, string $id)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        DB::transaction(function () use ($id, $companyId) {
            $bom = BillOfMaterialsModel::where('company_id', $companyId)->findOrFail($id);
            $bom->update(['status' => \App\Modules\Production\Domain\ValueObjects\BomStatus::ARCHIVED]);
        });
        
        return response()->json(['message' => 'BoM deleted']);
    }

    // ── MO ───────────────────────────────────────────────
    public function getMos(Request $request)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        $mos = ManufacturingOrderModel::with(['product.baseUnit', 'components.product.baseUnit'])->where('company_id', $companyId)->orderBy('created_at', 'desc')->paginate(20);
        return response()->json($mos);
    }

    public function createMo(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|uuid',
            'planned_quantity' => 'required|numeric|min:0.01',
            'scheduled_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $companyId = $request->attributes->get('tenantUser')->company_id;
        abort_unless(ProductModel::where('id', $data['product_id'])->where('company_id', $companyId)->exists(), 422, 'Producto inválido para la empresa activa.');

        $mo = DB::transaction(function () use ($data, $companyId) {
            return $this->createMo->execute(
                $companyId,
                $data['product_id'],
                $data['planned_quantity'],
                $data['scheduled_date'],
                $data['notes'] ?? null
            );
        });

        return response()->json(['message' => 'Manufacturing Order created', 'id' => $mo->getId()]);
    }

    public function confirmMo(Request $request, string $id)
    {
        $data = $request->validate([
            'warehouse_id' => 'required|uuid'
        ]);

        $this->ensureOrderAndWarehouseBelongToCompany($request, $id, $data['warehouse_id']);
        DB::transaction(function () use ($id, $data) {
            $this->confirmMo->execute($id, $data['warehouse_id']);
        });

        return response()->json(['message' => 'Manufacturing Order confirmed and materials reserved']);
    }

    public function startMo(Request $request, string $id)
    {
        abort_unless(ManufacturingOrderModel::where('id', $id)->where('company_id', $request->attributes->get('tenantUser')->company_id)->exists(), 404);
        DB::transaction(function () use ($id) {
            $this->startMo->execute($id);
        });

        return response()->json(['message' => 'Manufacturing Order started']);
    }

    public function completeMo(Request $request, string $id)
    {
        $data = $request->validate([
            'actual_quantity' => 'required|numeric|min:0',
            'scrap_quantity' => 'required|numeric|min:0',
            'warehouse_id' => 'required|uuid'
        ]);

        $this->ensureOrderAndWarehouseBelongToCompany($request, $id, $data['warehouse_id']);
        DB::transaction(function () use ($id, $data) {
            $this->completeMo->execute($id, $data['actual_quantity'], $data['scrap_quantity'], $data['warehouse_id']);
        });

        return response()->json(['message' => 'Manufacturing Order completed']);
    }

    public function getWarehouses(Request $request)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        return response()->json(WarehouseModel::whereHas('branch', fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('name')->get(['id', 'name', 'branch_id']));
    }

    private function ensureOrderAndWarehouseBelongToCompany(Request $request, string $orderId, string $warehouseId): void
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        abort_unless(ManufacturingOrderModel::where('id', $orderId)->where('company_id', $companyId)->exists(), 404);
        abort_unless(WarehouseModel::where('id', $warehouseId)->whereHas('branch', fn ($query) => $query->where('company_id', $companyId))->exists(), 422, 'Almacén inválido para la empresa activa.');
    }
}
