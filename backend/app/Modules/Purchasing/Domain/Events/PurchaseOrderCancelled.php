<?php
namespace App\Modules\Purchasing\Domain\Events;

class PurchaseOrderCancelled
{
    public function __construct(public readonly string $id) {}
}
