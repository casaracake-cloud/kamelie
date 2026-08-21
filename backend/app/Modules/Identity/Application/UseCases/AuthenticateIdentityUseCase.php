<?php

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Domain\Repositories\IdentityRepositoryInterface;
use App\Modules\Identity\Domain\ValueObjects\EmailAddress;
use App\Modules\Identity\Infrastructure\Models\IdentityModel;
use Illuminate\Support\Facades\Auth;

class AuthenticateIdentityUseCase
{
    private IdentityRepositoryInterface $repository;

    public function __construct(IdentityRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(string $email, string $plainPassword): bool
    {
        $emailAddress = new EmailAddress($email);
        $identity = $this->repository->findByEmail($emailAddress);

        if (!$identity) {
            return false;
        }

        if (!$identity->verifyPassword($plainPassword)) {
            return false;
        }

        // Lógica de infraestructura acoplada (Session de Laravel) para mantener el state
        // En una arquitectura hexagonal estricta esto se extraería, pero en Laravel 
        // es pragmático usar Auth facade para sesiones de estado (Inertia).
        $model = IdentityModel::find($identity->getId());
        Auth::login($model, true);

        return true;
    }
}
