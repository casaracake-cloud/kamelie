<?php
namespace App\Modules\Purchasing\Domain\Events;

class PurchaseReceiptCreated
{
    public function __construct(public readonly string $id) {}
}
