<?php
namespace App\Modules\Sales\Domain\Events;

class SalesShipmentCreated
{
    public function __construct(public readonly string $id) {}
}
