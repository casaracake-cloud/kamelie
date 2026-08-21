<?php

namespace App\Modules\Users\Domain\Entities;

use App\Modules\Users\Domain\Enums\UserStatus;
use App\Modules\Users\Domain\ValueObjects\FirstName;
use App\Modules\Users\Domain\ValueObjects\LastName;
use DomainException;

class User
{
    private string $id;
    private string $identityId;
    private string $companyId;
    private string $roleId;
    private FirstName $firstName;
    private LastName $lastName;
    private UserStatus $status;

    public function __construct(
        string $id,
        string $identityId,
        string $companyId,
        string $roleId,
        FirstName $firstName,
        LastName $lastName,
        UserStatus $status
    ) {
        $this->id = $id;
        $this->identityId = $identityId;
        $this->companyId = $companyId;
        $this->roleId = $roleId;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->status = $status;
    }

    public static function create(
        string $id,
        string $identityId,
        string $companyId,
        string $roleId,
        FirstName $firstName,
        LastName $lastName
    ): self {
        return new self(
            $id,
            $identityId,
            $companyId,
            $roleId,
            $firstName,
            $lastName,
            UserStatus::Active
        );
    }

    // ── Comportamiento de Negocio ──────────────────────────

    public function changeRole(string $newRoleId): void
    {
        if ($this->status === UserStatus::Inactive) {
            throw new DomainException("No se puede cambiar el rol de un usuario inactivo.");
        }
        $this->roleId = $newRoleId;
    }

    public function deactivate(): void
    {
        $this->status = UserStatus::Inactive;
    }

    public function activate(): void
    {
        $this->status = UserStatus::Active;
    }

    public function changeName(FirstName $firstName, LastName $lastName): void
    {
        $this->firstName = $firstName;
        $this->lastName = $lastName;
    }

    // ── Accessors ──────────────────────────────────────────

    public function getId(): string
    {
        return $this->id;
    }

    public function getIdentityId(): string
    {
        return $this->identityId;
    }

    public function getCompanyId(): string
    {
        return $this->companyId;
    }

    public function getRoleId(): string
    {
        return $this->roleId;
    }

    public function getFirstName(): FirstName
    {
        return $this->firstName;
    }

    public function getLastName(): LastName
    {
        return $this->lastName;
    }

    public function getStatus(): UserStatus
    {
        return $this->status;
    }
}
