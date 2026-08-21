<?php
namespace App\Modules\CashManagement\Domain\Events;

class CashCountPerformed
{
    public function __construct(public readonly string $id) {}
}
