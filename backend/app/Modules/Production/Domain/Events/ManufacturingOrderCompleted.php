<?php
namespace App\Modules\Production\Domain\Events;

class ManufacturingOrderCompleted
{
    public function __construct(public readonly string $id) {}
}
