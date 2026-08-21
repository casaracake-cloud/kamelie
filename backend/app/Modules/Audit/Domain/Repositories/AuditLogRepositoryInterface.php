<?php

namespace App\Modules\Audit\Domain\Repositories;

use App\Modules\Audit\Domain\Entities\AuditLog;

interface AuditLogRepositoryInterface
{
    public function save(AuditLog $log): void;
    
    /**
     * @return AuditLog[]
     */
    public function findByEntity(string $entityType, string $entityId): array;

    /**
     * @return AuditLog[]
     */
    public function findAll(int $limit = 50, int $offset = 0): array;
}
