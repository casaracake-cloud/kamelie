<?php
namespace App\Modules\CashManagement\Domain\Events;

class CashAdjustmentRegistered
{
    public function __construct(public readonly string $id) {}
}
