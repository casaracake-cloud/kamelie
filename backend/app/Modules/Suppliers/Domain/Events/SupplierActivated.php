<?php

namespace App\Modules\Suppliers\Domain\Events;

class SupplierActivated
{
    public function __construct(public readonly string $id) {}
}
