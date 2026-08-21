<?php
namespace App\Modules\Sales\Domain\Events;

class SalesOrderCompleted
{
    public function __construct(public readonly string $id) {}
}
