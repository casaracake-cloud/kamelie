<?php
namespace App\Modules\CustomerRelationship\Domain\Events;

class CustomerImportantDateRegistered
{
    public function __construct(public readonly string $id) {}
}
