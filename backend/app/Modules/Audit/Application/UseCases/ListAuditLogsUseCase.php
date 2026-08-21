<?php

namespace App\Modules\Audit\Application\UseCases;

use App\Modules\Audit\Domain\Repositories\AuditLogRepositoryInterface;

class ListAuditLogsUseCase
{
    private AuditLogRepositoryInterface $repository;

    public function __construct(AuditLogRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(int $limit = 50, int $offset = 0): array
    {
        return $this->repository->findAll($limit, $offset);
    }
}
