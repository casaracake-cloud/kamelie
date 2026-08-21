<?php
namespace App\Modules\Production\Domain\Events;

class BillOfMaterialsArchived
{
    public function __construct(public readonly string $id) {}
}
