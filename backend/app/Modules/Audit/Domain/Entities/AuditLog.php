<?php

namespace App\Modules\Audit\Domain\Entities;

class AuditLog
{
    private string $id;
    private string $userId;
    private string $action;
    private string $entityType;
    private string $entityId;
    private array $payload;
    private string $ipAddress;
    private \DateTimeImmutable $createdAt;

    public function __construct(
        string $id,
        string $userId,
        string $action,
        string $entityType,
        string $entityId,
        array $payload,
        string $ipAddress,
        ?\DateTimeImmutable $createdAt = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->action = $action;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->payload = $payload;
        $this->ipAddress = $ipAddress;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
    }

    public static function create(
        string $id,
        string $userId,
        string $action,
        string $entityType,
        string $entityId,
        array $payload,
        string $ipAddress
    ): self {
        return new self($id, $userId, $action, $entityType, $entityId, $payload, $ipAddress);
    }

    // Accessors
    public function getId(): string { return $this->id; }
    public function getUserId(): string { return $this->userId; }
    public function getAction(): string { return $this->action; }
    public function getEntityType(): string { return $this->entityType; }
    public function getEntityId(): string { return $this->entityId; }
    public function getPayload(): array { return $this->payload; }
    public function getIpAddress(): string { return $this->ipAddress; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
