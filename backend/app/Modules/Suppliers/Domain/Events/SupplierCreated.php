<?php

namespace App\Modules\Suppliers\Domain\Events;

class SupplierCreated
{
    public function __construct(public readonly string $id) {}
}
