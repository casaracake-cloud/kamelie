<?php
namespace App\Modules\Purchasing\Domain\Events;

class PurchaseReceiptConfirmed
{
    public function __construct(public readonly string $id) {}
}
