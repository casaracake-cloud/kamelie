<?php
namespace App\Modules\Production\Domain\Events;

class BillOfMaterialsCreated
{
    public function __construct(public readonly string $id) {}
}
