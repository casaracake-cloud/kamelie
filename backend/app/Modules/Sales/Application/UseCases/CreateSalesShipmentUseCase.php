<?php

namespace App\Modules\Sales\Application\UseCases;

use App\Modules\Sales\Domain\Entities\SalesShipment;
use App\Modules\Sales\Domain\Entities\SalesShipmentLine;
use App\Modules\Sales\Domain\Repositories\SalesOrderRepositoryInterface;
use App\Modules\Sales\Domain\Repositories\SalesShipmentRepositoryInterface;
use App\Modules\Sales\Domain\ValueObjects\SalesShipmentStatus;
use DomainException;
use Illuminate\Support\Str;

class CreateSalesShipmentUseCase
{
    public function __construct(
        private SalesOrderRepositoryInterface $soRepo,
        private SalesShipmentRepositoryInterface $shRepo
    ) {}

    public function execute(string $companyId, string $soId, string $warehouseId, array $linesData): SalesShipment
    {
        $so = $this->soRepo->findById($soId);
        if (!$so) throw new DomainException("Sales Order not found");

        if ($so->getStatus()->getValue() === 'Draft' || $so->getStatus()->getValue() === 'Cancelled') {
            throw new DomainException("Cannot create shipment for Draft or Cancelled SO");
        }

        $id = (string) Str::uuid();
        $number = $this->shRepo->nextNumber($companyId);

        $sh = new SalesShipment(
            $id,
            $companyId,
            $soId,
            $warehouseId,
            $number,
            new SalesShipmentStatus(SalesShipmentStatus::DRAFT)
        );

        foreach ($linesData as $lineData) {
            $found = false;
            foreach ($so->getLines() as $soLine) {
                if ($soLine->getVariantId() === $lineData['variant_id']) {
                    $found = true;
                    if ($soLine->getQuantityShipped() + $lineData['quantity'] > $soLine->getQuantityOrdered()) {
                        throw new DomainException("Over-shipment not allowed for variant {$lineData['variant_id']}. Cannot exceed ordered quantity.");
                    }
                    break;
                }
            }
            if (!$found) throw new DomainException("Variant {$lineData['variant_id']} not part of this SO");

            $sh->addLine(new SalesShipmentLine(
                (string) Str::uuid(),
                $lineData['variant_id'],
                $lineData['quantity']
            ));
        }

        $this->shRepo->save($sh);
        return $sh;
    }
}
