<?php
namespace App\Modules\Purchasing\Domain\Events;

class PurchaseOrderIssued
{
    public function __construct(public readonly string $id) {}
}
