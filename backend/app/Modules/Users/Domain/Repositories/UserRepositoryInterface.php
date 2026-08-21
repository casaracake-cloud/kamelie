<?php

namespace App\Modules\Users\Domain\Repositories;

use App\Modules\Users\Domain\Entities\User;

interface UserRepositoryInterface
{
    public function save(User $user): void;
    public function findById(string $id): ?User;
    public function findByIdentityId(string $identityId, ?string $companyId = null): ?User;
    public function findAllByCompany(string $companyId): array;
}
