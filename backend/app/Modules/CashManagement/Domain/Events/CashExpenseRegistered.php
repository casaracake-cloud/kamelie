<?php
namespace App\Modules\CashManagement\Domain\Events;

class CashExpenseRegistered
{
    public function __construct(public readonly string $id) {}
}
