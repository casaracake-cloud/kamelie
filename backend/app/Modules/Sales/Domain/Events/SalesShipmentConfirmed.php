<?php
namespace App\Modules\Sales\Domain\Events;

class SalesShipmentConfirmed
{
    public function __construct(public readonly string $id) {}
}
