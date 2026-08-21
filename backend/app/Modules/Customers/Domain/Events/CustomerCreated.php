<?php

namespace App\Modules\Customers\Domain\Events;

class CustomerCreated
{
    public function __construct(public readonly string $id) {}
}
