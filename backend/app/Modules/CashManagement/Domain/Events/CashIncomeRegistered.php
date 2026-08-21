<?php
namespace App\Modules\CashManagement\Domain\Events;

class CashIncomeRegistered
{
    public function __construct(public readonly string $id) {}
}
