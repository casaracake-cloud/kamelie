<?php
namespace App\Modules\Production\Domain\Events;

class ManufacturingOrderConfirmed
{
    public function __construct(public readonly string $id) {}
}
