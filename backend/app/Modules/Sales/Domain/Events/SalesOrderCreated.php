<?php
namespace App\Modules\Sales\Domain\Events;

class SalesOrderCreated
{
    public function __construct(public readonly string $id) {}
}
