<?php

namespace App\Modules\Organization\Application\UseCases;

use App\Modules\Organization\Domain\Entities\CashRegister;
use App\Modules\Organization\Domain\Repositories\CashRegisterRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\CashRegisterName;
use Illuminate\Support\Str;

class CreateCashRegisterUseCase
{
    public function __construct(
        private CashRegisterRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $pointOfSaleId): CashRegister
    {
        $entity = CashRegister::create(
            Str::uuid()->toString(),
            new CashRegisterName($name),
            $pointOfSaleId
        );
        $this->repository->save($entity);
        return $entity;
    }
}
