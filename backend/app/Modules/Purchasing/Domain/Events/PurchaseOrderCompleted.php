<?php
namespace App\Modules\Purchasing\Domain\Events;

class PurchaseOrderCompleted
{
    public function __construct(public readonly string $id) {}
}
