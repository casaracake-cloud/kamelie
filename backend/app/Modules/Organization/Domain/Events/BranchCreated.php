<?php

namespace App\Modules\Organization\Domain\Events;

class BranchCreated
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $companyId
    ) {}
}
