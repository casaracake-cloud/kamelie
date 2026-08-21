<?php
namespace App\Modules\Purchasing\Domain\Events;

class PurchaseOrderCreated
{
    public function __construct(public readonly string $id) {}
}
