<?php

namespace App\Modules\Organization\Application\UseCases;

use App\Modules\Organization\Domain\Entities\Branch;
use App\Modules\Organization\Domain\Repositories\BranchRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\BranchName;
use Illuminate\Support\Str;

class CreateBranchUseCase
{
    public function __construct(
        private BranchRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $companyId): Branch
    {
        $entity = Branch::create(
            Str::uuid()->toString(),
            new BranchName($name),
            $companyId
        );
        $this->repository->save($entity);
        return $entity;
    }
}
