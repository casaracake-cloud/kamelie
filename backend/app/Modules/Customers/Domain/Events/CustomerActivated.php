<?php

namespace App\Modules\Customers\Domain\Events;

class CustomerActivated
{
    public function __construct(public readonly string $id) {}
}
