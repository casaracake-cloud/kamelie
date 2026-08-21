<?php

namespace App\Modules\Identity\Domain\Repositories;

use App\Modules\Identity\Domain\Entities\Identity;
use App\Modules\Identity\Domain\ValueObjects\EmailAddress;

interface IdentityRepositoryInterface
{
    public function save(Identity $identity): void;
    public function findByEmail(EmailAddress $email): ?Identity;
    public function findById(string $id): ?Identity;
}
