<?php
namespace App\Modules\Sales\Domain\Events;

class SalesShipmentCancelled
{
    public function __construct(public readonly string $id) {}
}
