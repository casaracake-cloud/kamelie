<?php

namespace App\Modules\Customers\Domain\Events;

class CustomerDeactivated
{
    public function __construct(public readonly string $id) {}
}
