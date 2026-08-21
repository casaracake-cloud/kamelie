<?php

namespace App\Modules\Production\Presentation\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;
use App\Modules\Catalog\Infrastructure\Models\BrandModel;
use Illuminate\Support\Str;
use App\Modules\Catalog\Infrastructure\Models\VariantModel;
use App\Modules\Inventory\Application\UseCases\ReceiveStockUseCase;
use App\Modules\Inventory\Domain\ValueObjects\MovementType;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;
use Illuminate\Support\Facades\DB;

class RawMaterialController extends Controller
{
    public function __construct(private ReceiveStockUseCase $receiveStock) {}

    public function index(Request $request): JsonResponse
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        
        $rawMaterials = ProductModel::where('company_id', $companyId)
            ->where('product_type', 'RawMaterial')
            ->with(['category', 'brand', 'baseUnit'])
            ->get();
            
        return response()->json($rawMaterials);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|uuid',
            'brand_id' => 'nullable|uuid',
            'base_unit_id' => 'required|uuid',
            'initial_quantity' => 'nullable|numeric|min:0.01|required_with:unit_cost,warehouse_id',
            'unit_cost' => 'nullable|numeric|min:0|required_with:initial_quantity',
            'warehouse_id' => 'nullable|uuid|required_with:initial_quantity',
        ]);

        $rawMaterial = DB::transaction(function () use ($validated, $companyId) {
            if (isset($validated['initial_quantity'])) {
                abort_unless(WarehouseModel::where('id', $validated['warehouse_id'])
                    ->whereHas('branch', fn ($query) => $query->where('company_id', $companyId))
                    ->exists(), 422, 'AlmacÃ©n invÃ¡lido para la empresa activa.');
            }

            $brandId = $validated['brand_id'] ?? BrandModel::firstOrCreate(
                ['company_id' => $companyId, 'name' => 'Sin marca'],
                ['id' => (string) Str::uuid()]
            )->id;

            $rawMaterial = ProductModel::create([
                'id' => Str::uuid()->toString(),
                'company_id' => $companyId,
                'name' => $validated['name'],
                'category_id' => $validated['category_id'],
                'brand_id' => $brandId,
                'base_unit_id' => $validated['base_unit_id'],
                'type' => 'physical',
                'product_type' => 'RawMaterial'
            ]);

            $variant = VariantModel::create([
                'id' => (string) Str::uuid(),
                'name' => 'EstÃ¡ndar',
                'product_id' => $rawMaterial->id,
                'sku' => 'INS-' . strtoupper(substr(str_replace('-', '', $rawMaterial->id), 0, 10)),
            ]);

            if (isset($validated['initial_quantity'])) {
                $this->receiveStock->execute(
                    $validated['warehouse_id'],
                    $variant->id,
                    (float) $validated['initial_quantity'],
                    (float) $validated['unit_cost'],
                    MovementType::INITIAL,
                    'raw_material_initial',
                    $rawMaterial->id,
                    'INITIAL-' . strtoupper(substr($rawMaterial->id, 0, 8))
                );
            }

            return $rawMaterial;
        });

        return response()->json($rawMaterial, 201);
    }
}
