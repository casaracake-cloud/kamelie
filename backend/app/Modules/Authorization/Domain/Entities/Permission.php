<?php

namespace App\Modules\Authorization\Domain\Entities;

use App\Modules\Authorization\Domain\ValueObjects\PermissionKey;

class Permission
{
    private string $id;
    private PermissionKey $key;
    private string $description;

    public function __construct(string $id, PermissionKey $key, string $description)
    {
        $this->id = $id;
        $this->key = $key;
        $this->description = $description;
    }

    public static function create(string $id, PermissionKey $key, string $description): self
    {
        return new self($id, $key, $description);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getKey(): PermissionKey
    {
        return $this->key;
    }

    public function getDescription(): string
    {
        return $this->description;
    }
}
