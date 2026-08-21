<?php

namespace App\Modules\Inventory\Application\UseCases;

use App\Modules\Inventory\Domain\Entities\StockMovement;
use App\Modules\Inventory\Domain\ValueObjects\MovementType;
use App\Modules\Inventory\Domain\ValueObjects\ContextReference;
use App\Modules\Inventory\Domain\Repositories\StockMovementRepositoryInterface;
use App\Modules\Inventory\Domain\Repositories\StockLevelRepositoryInterface;
use Illuminate\Support\Str;
use DomainException;

class IssueStockUseCase
{
    public function __construct(
        private StockMovementRepositoryInterface $movementRepo,
        private StockLevelRepositoryInterface $levelRepo
    ) {}

    public function execute(string $warehouseId, string $variantId, float $quantity, string $type, string $refType, string $refId, string $refNumber): StockMovement
    {
        $movementType = new MovementType($type);
        $reference = new ContextReference($refType, $refId, $refNumber);
        
        $level = $this->levelRepo->findByWarehouseAndVariant($warehouseId, $variantId);
        if (!$level) {
            throw new DomainException("No stock available in this warehouse.");
        }

        // The issue method validates available quantity and rejects if < 0
        $level->issue($quantity);
        $this->levelRepo->save($level);

        // Record the issue with negative quantity in kardex, preserving current average cost
        $movement = new StockMovement(
            (string) Str::uuid(),
            $warehouseId,
            $variantId,
            $movementType,
            -$quantity,
            $level->getAverageUnitCost(),
            $reference
        );
        $this->movementRepo->save($movement);
        
        return $movement;
    }
}
