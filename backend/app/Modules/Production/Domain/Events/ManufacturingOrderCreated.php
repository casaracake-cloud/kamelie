<?php
namespace App\Modules\Production\Domain\Events;

class ManufacturingOrderCreated
{
    public function __construct(public readonly string $id) {}
}
