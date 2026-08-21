<?php

namespace App\Modules\Customers\Domain\Events;

class CustomerUpdated
{
    public function __construct(public readonly string $id) {}
}
