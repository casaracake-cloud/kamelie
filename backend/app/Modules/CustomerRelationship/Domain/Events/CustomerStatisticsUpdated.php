<?php
namespace App\Modules\CustomerRelationship\Domain\Events;

class CustomerStatisticsUpdated
{
    public function __construct(public readonly string $id) {}
}
