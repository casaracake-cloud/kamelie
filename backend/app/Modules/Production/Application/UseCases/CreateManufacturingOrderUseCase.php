<?php
namespace App\Modules\Production\Application\UseCases;

use App\Modules\Production\Domain\Entities\ManufacturingOrder;
use App\Modules\Production\Domain\Entities\ManufacturingOrderComponent;
use App\Modules\Production\Domain\Repositories\ManufacturingOrderRepositoryInterface;
use App\Modules\Production\Domain\Repositories\BillOfMaterialsRepositoryInterface;
use App\Modules\Production\Domain\ValueObjects\ManufacturingOrderStatus;
use Illuminate\Support\Str;
use DateTimeImmutable;
use Illuminate\Support\Facades\Event;
use App\Modules\Production\Domain\Events\ManufacturingOrderCreated;
use DomainException;

class CreateManufacturingOrderUseCase
{
    public function __construct(
        private ManufacturingOrderRepositoryInterface $moRepo,
        private BillOfMaterialsRepositoryInterface $bomRepo
    ) {}

    public function execute(
        string $companyId,
        string $productId,
        float $plannedQuantity,
        string $scheduledDate,
        ?string $notes,
        ?string $bomId = null
    ): ManufacturingOrder {
        // POS can select its active bake recipe so it never uses the raw-material recipe.
        $bom = $bomId ? $this->bomRepo->findById($bomId) : $this->bomRepo->getActiveVersion($productId);
        if ($bom && ($bom->getProductId() !== $productId || $bom->getStatus()->getValue() !== \App\Modules\Production\Domain\ValueObjects\BomStatus::ACTIVE)) {
            throw new DomainException('La receta seleccionada no está activa para el producto solicitado.');
        }
        if (!$bom) {
            throw new DomainException("No active Bill of Materials found for product {$productId}.");
        }

        $mo = new ManufacturingOrder(
            (string) Str::uuid(),
            $companyId,
            $bom->getId(),
            $productId,
            $bom->getVersion(),
            $plannedQuantity,
            0, // actualQuantity
            0, // scrapQuantity
            new DateTimeImmutable($scheduledDate),
            new ManufacturingOrderStatus(ManufacturingOrderStatus::DRAFT),
            $notes
        );

        // Calculate requirements based on BOM and planned quantity
        $ratio = $plannedQuantity / $bom->getBaseQuantity();
        foreach ($bom->getComponents() as $comp) {
            $reqQty = $comp->getQuantity() * $ratio;
            $mo->addComponent(new ManufacturingOrderComponent(
                (string) Str::uuid(),
                $mo->getId(),
                $comp->getProductId(),
                $reqQty,
                0, // consumed
                null, // reservation_id
                $comp->getUsage()
            ));
        }

        $this->moRepo->save($mo);
        Event::dispatch(new ManufacturingOrderCreated($mo->getId()));

        return $mo;
    }
}
