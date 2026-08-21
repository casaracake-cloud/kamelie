<?php
namespace App\Modules\Purchasing\Domain\Events;

class PurchaseReceiptCancelled
{
    public function __construct(public readonly string $id) {}
}
