<?php
namespace App\Modules\CustomerRelationship\Domain\Events;

class CustomerPreferenceAdded
{
    public function __construct(public readonly string $id) {}
}
