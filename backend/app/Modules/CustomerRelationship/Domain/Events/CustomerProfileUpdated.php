<?php
namespace App\Modules\CustomerRelationship\Domain\Events;

class CustomerProfileUpdated
{
    public function __construct(public readonly string $id) {}
}
