<?php
namespace App\Modules\Production\Domain\Events;

class ManufacturingOrderStarted
{
    public function __construct(public readonly string $id) {}
}
