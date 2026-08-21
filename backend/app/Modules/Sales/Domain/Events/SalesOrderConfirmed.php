<?php
namespace App\Modules\Sales\Domain\Events;

class SalesOrderConfirmed
{
    public function __construct(public readonly string $id) {}
}
