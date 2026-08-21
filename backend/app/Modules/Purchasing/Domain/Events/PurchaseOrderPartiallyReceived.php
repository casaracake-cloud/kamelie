<?php
namespace App\Modules\Purchasing\Domain\Events;

class PurchaseOrderPartiallyReceived
{
    public function __construct(public readonly string $id) {}
}
