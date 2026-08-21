<?php
namespace App\Modules\Production\Application\UseCases;

use App\Modules\Production\Domain\Repositories\ManufacturingOrderRepositoryInterface;
use App\Modules\Inventory\Application\UseCases\ReserveStockUseCase;
use Illuminate\Support\Facades\Event;
use App\Modules\Production\Domain\Events\ManufacturingOrderConfirmed;
use App\Modules\Catalog\Infrastructure\Models\VariantModel;
use DomainException;

class ConfirmManufacturingOrderUseCase
{
    public function __construct(
        private ManufacturingOrderRepositoryInterface $moRepo,
        private ReserveStockUseCase $reserveStock
    ) {}

    public function execute(string $moId, string $warehouseId): void
    {
        $mo = $this->moRepo->findById($moId);
        if (!$mo) throw new DomainException("MO not found");

        // The MO transitions to Confirmed before making reservations,
        // so if reservations fail, the transaction rolls back.
        $mo->confirm();

        foreach ($mo->getComponents() as $comp) {
            $variantId = VariantModel::where('product_id', $comp->getProductId())
                ->orderBy('created_at')
                ->value('id');
            if ($variantId === null) {
                throw new DomainException('El insumo de la orden no tiene una variante de inventario.');
            }

            // Reserve stock (No partial reservations allowed)
            // If this throws an exception, the entire MO confirmation is rolled back.
            $reservationId = $this->reserveStock->execute(
                $warehouseId,
                $variantId,
                $comp->getQuantityRequired(),
                'manufacturing_order',
                $mo->getId(),
                'MO-' . strtoupper(substr($mo->getId(), 0, 8))
            );
            $comp->setReservationId($reservationId);
        }

        $this->moRepo->save($mo);
        Event::dispatch(new ManufacturingOrderConfirmed($mo->getId()));
    }
}
