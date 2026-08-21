<?php

namespace App\Modules\Suppliers\Domain\Events;

class SupplierDeactivated
{
    public function __construct(public readonly string $id) {}
}
