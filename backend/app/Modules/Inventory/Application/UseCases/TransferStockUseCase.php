<?php

namespace App\Modules\Inventory\Application\UseCases;

use App\Modules\Inventory\Domain\ValueObjects\MovementType;
use Illuminate\Support\Str;

class TransferStockUseCase
{
    public function __construct(
        private IssueStockUseCase $issueUseCase,
        private ReceiveStockUseCase $receiveUseCase
    ) {}

    public function execute(string $fromWarehouseId, string $toWarehouseId, string $variantId, float $quantity, string $refType, string $refId, string $refNumber): string
    {
        // A transfer generates a unique transfer ID to link the two movements
        $transferId = (string) Str::uuid();

        // 1. Issue from origin
        $issueMovement = $this->issueUseCase->execute(
            $fromWarehouseId, 
            $variantId, 
            $quantity, 
            MovementType::TRANSFER_OUT, 
            $refType, $refId, $refNumber
        );

        // 2. Receive in destination, using exact same unit cost as the issue
        $this->receiveUseCase->execute(
            $toWarehouseId, 
            $variantId, 
            $quantity, 
            $issueMovement->getUnitCost(),
            MovementType::TRANSFER_IN, 
            $refType, $refId, $refNumber
        );

        return $transferId;
    }
}
