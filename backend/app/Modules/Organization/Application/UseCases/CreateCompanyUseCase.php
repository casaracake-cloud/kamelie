<?php

namespace App\Modules\Organization\Application\UseCases;

use App\Modules\Organization\Domain\Entities\Company;
use App\Modules\Organization\Domain\Events\CompanyCreated;
use App\Modules\Organization\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\CompanyName;
use App\Modules\Organization\Domain\ValueObjects\TaxIdentifier;
use Illuminate\Support\Str;

class CreateCompanyUseCase
{
    private CompanyRepositoryInterface $repository;

    public function __construct(CompanyRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(string $name, string $taxIdentifier): Company
    {
        $companyName = new CompanyName($name);
        $tax = new TaxIdentifier($taxIdentifier);

        // Regla de negocio: no puede existir otra empresa con el mismo NIT
        if ($this->repository->findByTaxIdentifier($tax) !== null) {
            throw new \DomainException("Ya existe una empresa registrada con el identificador fiscal: {$tax->getValue()}");
        }

        $company = Company::create(Str::uuid()->toString(), $companyName, $tax);

        $this->repository->save($company);

        // Despachar evento de dominio a través del Event Bus nativo de Laravel
        event(new CompanyCreated(
            $company->getId(),
            $company->getName()->getValue(),
            $company->getTaxIdentifier()->getValue()
        ));

        return $company;
    }
}
