<?php

namespace App\Modules\POS\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;
use App\Modules\Production\Application\UseCases\CompleteManufacturingOrderUseCase;
use App\Modules\Production\Application\UseCases\ConfirmManufacturingOrderUseCase;
use App\Modules\Production\Application\UseCases\CreateManufacturingOrderUseCase;
use App\Modules\Production\Application\UseCases\StartManufacturingOrderUseCase;
use App\Modules\Production\Domain\ValueObjects\BomStatus;
use App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosCakePortionController extends Controller
{
    public function __construct(
        private CreateManufacturingOrderUseCase $createOrder,
        private ConfirmManufacturingOrderUseCase $confirmOrder,
        private StartManufacturingOrderUseCase $startOrder,
        private CompleteManufacturingOrderUseCase $completeOrder,
    ) {}

    /** Returns sellable portions with a CORTE_TORTA recipe. */
    public function portionProducts(Request $request)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;

        $products = ProductModel::query()
            ->where('company_id', $companyId)
            ->where('product_type', 'FinishedGood')
            ->whereHas('boms', fn ($query) => $query->where('status', BomStatus::ACTIVE)->where('reference', 'like', 'CORTE_TORTA:%'))
            ->with(['boms' => fn ($query) => $query->where('status', BomStatus::ACTIVE)->where('reference', 'like', 'CORTE_TORTA:%')->with('components.product')])
            ->orderBy('name')
            ->get()
            ->map(function (ProductModel $product) {
                $bom = $product->boms->first();
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'portions_per_cake' => (float) ($bom?->base_quantity ?? 0),
                    'whole_cake_name' => $bom?->components->first()?->product?->name,
                    'price' => (float) $product->base_price,
                ];
            })
            ->values();

        return response()->json($products);
    }

    /** Converts whole cake stock into sellable portions using the selected recipe. */
    public function cutCake(Request $request)
    {
        $data = $request->validate([
            'portion_product_id' => 'required|uuid',
            'warehouse_id' => 'required|uuid',
            'whole_cakes' => 'required|integer|min:1|max:100',
        ]);
        $companyId = $request->attributes->get('tenantUser')->company_id;

        $portionProduct = ProductModel::query()->where('id', $data['portion_product_id'])->where('company_id', $companyId)->where('product_type', 'FinishedGood')->firstOrFail();
        abort_unless(WarehouseModel::query()->where('id', $data['warehouse_id'])->whereHas('branch', fn ($query) => $query->where('company_id', $companyId))->exists(), 422, 'Almacén inválido para la empresa activa.');

        $bom = BillOfMaterialsModel::query()
            ->where('product_id', $portionProduct->id)
            ->where('status', BomStatus::ACTIVE)
            ->where('reference', 'like', 'CORTE_TORTA:%')
            ->with('components.product')
            ->first();
        abort_unless($bom, 422, 'El producto no tiene una receta activa para cortar torta.');

        $wholeCake = $bom->components->first()?->product;
        abort_unless($bom->components->count() === 1 && $wholeCake?->product_type === 'FinishedGood', 422, 'La receta de porciones debe usar exactamente una torta terminada.');

        $outputQuantity = (float) $data['whole_cakes'] * (float) $bom->base_quantity;
        $order = DB::transaction(function () use ($companyId, $data, $portionProduct, $bom, $outputQuantity) {
            $order = $this->createOrder->execute($companyId, $portionProduct->id, $outputQuantity, now()->toDateString(), 'Corte de torta a porciones desde POS', $bom->id);
            $this->confirmOrder->execute($order->getId(), $data['warehouse_id']);
            $this->startOrder->execute($order->getId());
            $this->completeOrder->execute($order->getId(), $outputQuantity, 0, $data['warehouse_id']);
            return $order;
        });

        return response()->json([
            'message' => "{$data['whole_cakes']} torta(s) convertida(s) en {$outputQuantity} porciones.",
            'order_id' => $order->getId(),
            'portion_product' => $portionProduct->name,
        ]);
    }
}
