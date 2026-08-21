<?php
namespace App\Modules\Production\Domain\Repositories;
use App\Modules\Production\Domain\Entities\ManufacturingOrder;
interface ManufacturingOrderRepositoryInterface {
    public function save(ManufacturingOrder $mo): void;
    public function findById(string $id): ?ManufacturingOrder;
}
