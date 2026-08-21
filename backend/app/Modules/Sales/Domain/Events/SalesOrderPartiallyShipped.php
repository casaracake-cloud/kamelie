<?php
namespace App\Modules\Sales\Domain\Events;

class SalesOrderPartiallyShipped
{
    public function __construct(public readonly string $id) {}
}
