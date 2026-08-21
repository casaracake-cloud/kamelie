<?php

namespace App\Modules\Users\Application\UseCases;

use App\Modules\Users\Domain\Entities\User;
use App\Modules\Users\Domain\Events\UserCreated;
use App\Modules\Users\Domain\Repositories\UserRepositoryInterface;
use App\Modules\Users\Domain\ValueObjects\FirstName;
use App\Modules\Users\Domain\ValueObjects\LastName;
use Illuminate\Support\Str;
use DomainException;

class CreateUserUseCase
{
    private UserRepositoryInterface $repository;

    public function __construct(UserRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(
        string $identityId,
        string $companyId,
        string $roleId,
        string $firstName,
        string $lastName
    ): User {
        // Validar que el identityId no esté ya vinculado a esta empresa
        $existing = $this->repository->findByIdentityId($identityId, $companyId);
        if ($existing) {
            throw new DomainException("Este usuario ya tiene un perfil en esta empresa.");
        }

        $user = User::create(
            Str::uuid()->toString(),
            $identityId,
            $companyId,
            $roleId,
            new FirstName($firstName),
            new LastName($lastName)
        );

        $this->repository->save($user);

        event(new UserCreated($user->getId(), $user->getCompanyId(), $user->getIdentityId()));

        return $user;
    }
}
