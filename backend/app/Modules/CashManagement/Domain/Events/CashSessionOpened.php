<?php
namespace App\Modules\CashManagement\Domain\Events;

class CashSessionOpened
{
    public function __construct(public readonly string $id) {}
}
