<?php
namespace App\Modules\CustomerRelationship\Domain\Events;

class CustomerPreferenceUpdated
{
    public function __construct(public readonly string $id) {}
}
