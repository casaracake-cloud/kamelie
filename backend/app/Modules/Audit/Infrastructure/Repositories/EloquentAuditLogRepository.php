<?php

namespace App\Modules\Audit\Infrastructure\Repositories;

use App\Modules\Audit\Domain\Entities\AuditLog;
use App\Modules\Audit\Domain\Repositories\AuditLogRepositoryInterface;
use App\Modules\Audit\Infrastructure\Models\AuditLogModel;
use DateTimeImmutable;

class EloquentAuditLogRepository implements AuditLogRepositoryInterface
{
    public function save(AuditLog $log): void
    {
        AuditLogModel::create([
            'id' => $log->getId(),
            'user_id' => $log->getUserId(),
            'action' => $log->getAction(),
            'entity_type' => $log->getEntityType(),
            'entity_id' => $log->getEntityId(),
            'payload' => $log->getPayload(),
            'ip_address' => $log->getIpAddress(),
            'created_at' => $log->getCreatedAt(),
        ]);
    }

    public function findByEntity(string $entityType, string $entityId): array
    {
        return AuditLogModel::where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn (AuditLogModel $m) => $this->mapToDomain($m))
            ->toArray();
    }

    public function findAll(int $limit = 50, int $offset = 0): array
    {
        return AuditLogModel::orderBy('created_at', 'desc')
            ->limit($limit)
            ->offset($offset)
            ->get()
            ->map(fn (AuditLogModel $m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(AuditLogModel $model): AuditLog
    {
        return new AuditLog(
            $model->id,
            $model->user_id,
            $model->action,
            $model->entity_type,
            $model->entity_id,
            $model->payload ?? [],
            $model->ip_address ?? '',
            new DateTimeImmutable($model->created_at->toDateTimeString())
        );
    }
}
