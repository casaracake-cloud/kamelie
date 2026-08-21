<?php

namespace App\Modules\Organization\Application\UseCases;

use App\Modules\Organization\Domain\Repositories\CompanyRepositoryInterface;

class ListCompaniesUseCase
{
    private CompanyRepositoryInterface $repository;

    public function __construct(CompanyRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return \App\Modules\Organization\Domain\Entities\Company[]
     */
    public function execute(): array
    {
        return $this->repository->findAll();
    }
}
