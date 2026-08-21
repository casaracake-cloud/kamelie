<?php

namespace App\Modules\Identity\Infrastructure\Repositories;

use App\Modules\Identity\Domain\Entities\Identity;
use App\Modules\Identity\Domain\Repositories\IdentityRepositoryInterface;
use App\Modules\Identity\Domain\ValueObjects\EmailAddress;
use App\Modules\Identity\Domain\ValueObjects\PasswordHash;
use App\Modules\Identity\Infrastructure\Models\IdentityModel;
use DateTimeImmutable;

class EloquentIdentityRepository implements IdentityRepositoryInterface
{
    public function save(Identity $identity): void
    {
        IdentityModel::updateOrCreate(
            ['id' => $identity->getId()],
            [
                'email' => $identity->getEmail()->getValue(),
                'password_hash' => $identity->getPassword()->getValue(),
                'email_verified_at' => $identity->getEmailVerifiedAt(),
            ]
        );
    }

    public function findByEmail(EmailAddress $email): ?Identity
    {
        $model = IdentityModel::where('email', $email->getValue())->first();
        if (!$model) {
            return null;
        }

        return $this->mapToDomain($model);
    }

    public function findById(string $id): ?Identity
    {
        $model = IdentityModel::find($id);
        if (!$model) {
            return null;
        }

        return $this->mapToDomain($model);
    }

    private function mapToDomain(IdentityModel $model): Identity
    {
        return new Identity(
            $model->id,
            new EmailAddress($model->email),
            new PasswordHash($model->password_hash),
            $model->email_verified_at ? new DateTimeImmutable($model->email_verified_at) : null
        );
    }
}
