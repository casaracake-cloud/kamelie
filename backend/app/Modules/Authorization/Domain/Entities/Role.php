<?php

namespace App\Modules\Authorization\Domain\Entities;

use App\Modules\Authorization\Domain\ValueObjects\PermissionKey;
use App\Modules\Authorization\Domain\ValueObjects\RoleName;

class Role
{
    private string $id;
    private RoleName $name;
    private string $description;
    private ?string $companyId;

    /** @var Permission[] */
    private array $permissions;

    /**
     * @param Permission[] $permissions
     */
    public function __construct(
        string $id,
        RoleName $name,
        string $description,
        ?string $companyId = null,
        array $permissions = []
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->companyId = $companyId;
        $this->permissions = $permissions;
    }

    public static function create(
        string $id,
        RoleName $name,
        string $description,
        ?string $companyId = null
    ): self {
        return new self($id, $name, $description, $companyId);
    }

    // ── Comportamiento de Negocio ──────────────────────────

    public function assignPermission(Permission $permission): void
    {
        foreach ($this->permissions as $existing) {
            if ($existing->getKey()->equals($permission->getKey())) {
                return; // Ya asignado, operación idempotente
            }
        }

        $this->permissions[] = $permission;
    }

    public function revokePermission(PermissionKey $key): void
    {
        $this->permissions = array_values(
            array_filter(
                $this->permissions,
                fn (Permission $p) => !$p->getKey()->equals($key)
            )
        );
    }

    public function hasPermission(PermissionKey $key): bool
    {
        foreach ($this->permissions as $permission) {
            if ($permission->getKey()->equals($key)) {
                return true;
            }
        }
        return false;
    }

    public function rename(RoleName $newName): void
    {
        $this->name = $newName;
    }

    // ── Accessors ──────────────────────────────────────────

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): RoleName
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCompanyId(): ?string
    {
        return $this->companyId;
    }

    /**
     * @return Permission[]
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }

    public function isGlobal(): bool
    {
        return $this->companyId === null;
    }
}
