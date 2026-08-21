<?php
namespace App\Modules\CashManagement\Domain\Events;

class CashSessionClosed
{
    public function __construct(public readonly string $id) {}
}
