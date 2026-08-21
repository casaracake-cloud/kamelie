<?php
namespace App\Modules\Production\Domain\Events;

class BillOfMaterialsActivated
{
    public function __construct(public readonly string $id) {}
}
