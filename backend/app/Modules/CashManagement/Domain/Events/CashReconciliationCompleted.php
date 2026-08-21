<?php
namespace App\Modules\CashManagement\Domain\Events;

class CashReconciliationCompleted
{
    public function __construct(public readonly string $id) {}
}
