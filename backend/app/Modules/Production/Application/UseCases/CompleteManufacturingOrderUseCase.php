<?php
namespace App\Modules\Production\Application\UseCases;

use App\Modules\Production\Domain\Repositories\ManufacturingOrderRepositoryInterface;
use App\Modules\Inventory\Application\UseCases\ConfirmStockReservationUseCase;
use App\Modules\Inventory\Application\UseCases\ReceiveStockUseCase;
use Illuminate\Support\Facades\Event;
use App\Modules\Production\Domain\Events\ManufacturingOrderCompleted;
use App\Modules\Inventory\Domain\ValueObjects\MovementType;
use DomainException;

class CompleteManufacturingOrderUseCase
{
    public function __construct(
        private ManufacturingOrderRepositoryInterface $moRepo,
        private ConfirmStockReservationUseCase $confirmReservation,
        private ReceiveStockUseCase $receiveStock
    ) {}

    public function execute(string $moId, float $actualQuantity, float $scrapQuantity, string $warehouseId): void
    {
        $mo = $this->moRepo->findById($moId);
        if (!$mo) throw new DomainException("MO not found");

        $mo->complete($actualQuantity, $scrapQuantity);

        if ($actualQuantity + $scrapQuantity > $mo->getPlannedQuantity()) {
            throw new DomainException('La producción real más la merma no puede exceder la cantidad planificada.');
        }

        // Materials are consumed by the quantity worked, including discarded
        // output. A short production releases the unused part of the reservation.
        $ratio = ($actualQuantity + $scrapQuantity) / $mo->getPlannedQuantity();
        $totalCost = 0.0;

        foreach ($mo->getComponents() as $comp) {
            // Consume material based on actual output plus scrap (backflushing).
            $consumedQty = $comp->getQuantityRequired() * $ratio;
            $comp->consume($consumedQty);
            
            if ($comp->getReservationId()) {
                $unitCost = $this->confirmReservation->execute(
                    $comp->getReservationId(),
                    $consumedQty,
                    MovementType::PRODUCTION_CONSUMPTION
                );
                $totalCost += ($unitCost * $consumedQty);
            }
        }

        // Note: we should calculate average cost for the finished good.
        $unitCostOfFinishedGood = $actualQuantity > 0 ? ($totalCost / $actualQuantity) : 0;

        if ($actualQuantity > 0) {
            $variantId = \App\Modules\Catalog\Infrastructure\Models\VariantModel::where('product_id', $mo->getProductId())->value('id');
            if ($variantId === null) {
                throw new DomainException('El producto fabricado no tiene una variante de inventario.');
            }

            // Receive the produced finished or semi-finished good as an immutable
            // production output. This also preserves its weighted production cost.
            $this->receiveStock->execute(
                $warehouseId,
                $variantId,
                $actualQuantity,
                $unitCostOfFinishedGood,
                MovementType::PRODUCTION_OUTPUT,
                'manufacturing_order',
                $mo->getId(),
                'MO-' . $mo->getId()
            );
        }

        // Scrap isn't explicitly inserted in Inventory right now, but we could handle it similarly.

        $this->moRepo->save($mo);
        Event::dispatch(new ManufacturingOrderCompleted($mo->getId()));
    }
}
