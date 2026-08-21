<?php
namespace App\Modules\Production\Domain\Events;

class ManufacturingOrderCancelled
{
    public function __construct(public readonly string $id) {}
}
