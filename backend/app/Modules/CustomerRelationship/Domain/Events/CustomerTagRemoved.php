<?php
namespace App\Modules\CustomerRelationship\Domain\Events;

class CustomerTagRemoved
{
    public function __construct(public readonly string $id) {}
}
