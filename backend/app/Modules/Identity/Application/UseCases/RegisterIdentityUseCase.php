<?php

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Domain\Entities\Identity;
use App\Modules\Identity\Domain\Events\IdentityRegistered;
use App\Modules\Identity\Domain\Repositories\IdentityRepositoryInterface;
use App\Modules\Identity\Domain\ValueObjects\EmailAddress;
use App\Modules\Identity\Domain\ValueObjects\PasswordHash;
use Illuminate\Support\Str;

class RegisterIdentityUseCase
{
    private IdentityRepositoryInterface $repository;

    public function __construct(IdentityRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(string $email, string $plainPassword): Identity
    {
        $emailAddress = new EmailAddress($email);
        
        if ($this->repository->findByEmail($emailAddress) !== null) {
            throw new \Exception("Ya existe una cuenta con este correo.");
        }

        $passwordHash = PasswordHash::createFromPlain($plainPassword);
        $identity = Identity::create(Str::uuid()->toString(), $emailAddress, $passwordHash);

        $this->repository->save($identity);

        // Despachar el evento de dominio a través del Event Bus nativo de Laravel
        event(new IdentityRegistered($identity->getId(), $identity->getEmail()->getValue()));

        return $identity;
    }
}
