<?php
namespace App\Modules\Sales\Domain\Events;

class SalesOrderCancelled
{
    public function __construct(public readonly string $id) {}
}
