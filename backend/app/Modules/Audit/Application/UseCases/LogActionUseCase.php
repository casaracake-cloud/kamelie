<?php

namespace App\Modules\Audit\Application\UseCases;

use App\Modules\Audit\Domain\Entities\AuditLog;
use App\Modules\Audit\Domain\Repositories\AuditLogRepositoryInterface;
use Illuminate\Support\Str;

class LogActionUseCase
{
    private AuditLogRepositoryInterface $repository;

    public function __construct(AuditLogRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(
        string $userId,
        string $action,
        string $entityType,
        string $entityId,
        array $payload,
        string $ipAddress
    ): AuditLog {
        $log = AuditLog::create(
            Str::uuid()->toString(),
            $userId,
            $action,
            $entityType,
            $entityId,
            $payload,
            $ipAddress
        );

        $this->repository->save($log);

        return $log;
    }
}
