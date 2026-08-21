<?php

namespace App\Modules\Users\Infrastructure\Repositories;

use App\Modules\Users\Domain\Entities\User;
use App\Modules\Users\Domain\Enums\UserStatus;
use App\Modules\Users\Domain\Repositories\UserRepositoryInterface;
use App\Modules\Users\Domain\ValueObjects\FirstName;
use App\Modules\Users\Domain\ValueObjects\LastName;
use App\Modules\Users\Infrastructure\Models\UserModel;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function save(User $user): void
    {
        UserModel::updateOrCreate(
            ['id' => $user->getId()],
            [
                'identity_id' => $user->getIdentityId(),
                'company_id' => $user->getCompanyId(),
                'role_id' => $user->getRoleId(),
                'first_name' => $user->getFirstName()->getValue(),
                'last_name' => $user->getLastName()->getValue(),
                'status' => $user->getStatus()->value,
            ]
        );
    }

    public function findById(string $id): ?User
    {
        $model = UserModel::find($id);
        return $model ? $this->mapToDomain($model) : null;
    }

    public function findByIdentityId(string $identityId, ?string $companyId = null): ?User
    {
        $query = UserModel::where('identity_id', $identityId);
        
        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $model = $query->first();
        return $model ? $this->mapToDomain($model) : null;
    }

    /**
     * @return User[]
     */
    public function findAllByCompany(string $companyId): array
    {
        return UserModel::where('company_id', $companyId)
            ->get()
            ->map(fn (UserModel $m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(UserModel $model): User
    {
        return new User(
            $model->id,
            $model->identity_id,
            $model->company_id,
            $model->role_id,
            new FirstName($model->first_name),
            new LastName($model->last_name),
            UserStatus::from($model->status)
        );
    }
}
