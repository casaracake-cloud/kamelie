<?php

namespace App\Modules\Suppliers\Domain\Events;

class SupplierUpdated
{
    public function __construct(public readonly string $id) {}
}
