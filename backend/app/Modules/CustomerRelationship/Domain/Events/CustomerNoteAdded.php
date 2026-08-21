<?php
namespace App\Modules\CustomerRelationship\Domain\Events;

class CustomerNoteAdded
{
    public function __construct(public readonly string $id) {}
}
