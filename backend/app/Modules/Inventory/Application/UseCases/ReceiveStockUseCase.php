<?php

namespace App\Modules\Inventory\Application\UseCases;

use App\Modules\Inventory\Domain\Entities\StockMovement;
use App\Modules\Inventory\Domain\Entities\StockLevel;
use App\Modules\Inventory\Domain\ValueObjects\MovementType;
use App\Modules\Inventory\Domain\ValueObjects\ContextReference;
use App\Modules\Inventory\Domain\Repositories\StockMovementRepositoryInterface;
use App\Modules\Inventory\Domain\Repositories\StockLevelRepositoryInterface;
use Illuminate\Support\Str;

class ReceiveStockUseCase
{
    public function __construct(
        private StockMovementRepositoryInterface $movementRepo,
        private StockLevelRepositoryInterface $levelRepo
    ) {}

    public function execute(string $warehouseId, string $variantId, float $quantity, float $unitCost, string $type, string $refType, string $refId, string $refNumber): void
    {
        $movementType = new MovementType($type);
        $reference = new ContextReference($refType, $refId, $refNumber);
        
        $level = $this->levelRepo->findByWarehouseAndVariant($warehouseId, $variantId);
        if (!$level) {
            $level = new StockLevel((string) Str::uuid(), $warehouseId, $variantId, 0, 0, 0);
        }

        // Domain logic: update level and calculate average cost
        $level->receive($quantity, $unitCost);
        $this->levelRepo->save($level);

        // Immutable kardex record
        $movement = new StockMovement(
            (string) Str::uuid(),
            $warehouseId,
            $variantId,
            $movementType,
            $quantity,
            $unitCost,
            $reference
        );
        $this->movementRepo->save($movement);
        
        // Here we would dispatch event StockReceived...
    }
}
