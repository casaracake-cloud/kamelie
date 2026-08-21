<?php
namespace App\Modules\CustomerRelationship\Domain\Events;

class CustomerTagAssigned
{
    public function __construct(public readonly string $id) {}
}
