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

class PosBakeController extends Controller
{
    public function __construct(
        private CreateManufacturingOrderUseCase $createOrder,
        private ConfirmManufacturingOrderUseCase $confirmOrder,
        private StartManufacturingOrderUseCase $startOrder,
        private CompleteManufacturingOrderUseCase $completeOrder,
    ) {}

    /** Finished products that can be baked from a frozen/semi-finished component. */
    public function bakeProducts(Request $request)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        $products = ProductModel::query()
            ->where('company_id', $companyId)
            ->where('product_type', 'FinishedGood')
            ->whereHas('boms', function ($query) {
                $query->where('status', BomStatus::ACTIVE)
                    ->where('reference', 'like', 'HORNEADO:%')
                    ->whereHas('components.product', fn ($components) => $components->where('product_type', 'SemiFinished'));
            })
            ->with(['baseUnit', 'boms' => function ($query) {
                $query->where('status', BomStatus::ACTIVE)
                    ->where('reference', 'like', 'HORNEADO:%')
                    ->with('components.product.baseUnit');
            }])
            ->orderBy('name')
            ->get();

        return response()->json($products);
    }

    public function quickBake(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|uuid',
            'warehouse_id' => 'required|uuid',
            'quantity' => 'required|numeric|min:0.01',
        ]);
        $companyId = $request->attributes->get('tenantUser')->company_id;

        $product = ProductModel::where('id', $data['product_id'])
            ->where('company_id', $companyId)
            ->where('product_type', 'FinishedGood')
            ->firstOrFail();
        abort_unless(WarehouseModel::where('id', $data['warehouse_id'])
            ->whereHas('branch', fn ($query) => $query->where('company_id', $companyId))
            ->exists(), 422, 'Almacén inválido para la empresa activa.');

        $bakeBom = BillOfMaterialsModel::where('product_id', $product->id)
            ->where('status', BomStatus::ACTIVE)
            ->where('reference', 'like', 'HORNEADO:%')
            ->whereHas('components.product', fn ($query) => $query->where('product_type', 'SemiFinished'))
            ->with('components.product')
            ->first();
        abort_unless($bakeBom, 422, 'El producto no tiene una receta activa de horneado.');

        $hasOnlyFrozenComponents = $bakeBom->components->every(
            fn ($component) => $component->product?->product_type === 'SemiFinished'
        );
        abort_unless($hasOnlyFrozenComponents, 422, 'La receta de horneado debe usar únicamente producto congelado interno.');

        $order = DB::transaction(function () use ($companyId, $data, $product, $bakeBom) {
            $order = $this->createOrder->execute(
                $companyId,
                $product->id,
                (float) $data['quantity'],
                now()->toDateString(),
                'Horneado rápido desde POS',
                $bakeBom->id,
            );
            $this->confirmOrder->execute($order->getId(), $data['warehouse_id']);
            $this->startOrder->execute($order->getId());
            $this->completeOrder->execute($order->getId(), (float) $data['quantity'], 0, $data['warehouse_id']);
            return $order;
        });

        return response()->json([
            'message' => 'Horneado registrado y descontado del stock congelado.',
            'order_id' => $order->getId(),
        ]);
    }
}
