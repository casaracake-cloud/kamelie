<?php

namespace App\Modules\Organization\Infrastructure\Repositories;

use App\Modules\Organization\Domain\Entities\Company;
use App\Modules\Organization\Domain\Enums\CompanyStatus;
use App\Modules\Organization\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\CompanyName;
use App\Modules\Organization\Domain\ValueObjects\TaxIdentifier;
use App\Modules\Organization\Infrastructure\Models\CompanyModel;
use DateTimeImmutable;

class EloquentCompanyRepository implements CompanyRepositoryInterface
{
    public function save(Company $company): void
    {
        CompanyModel::updateOrCreate(
            ['id' => $company->getId()],
            [
                'name' => $company->getName()->getValue(),
                'tax_identifier' => $company->getTaxIdentifier()->getValue(),
                'status' => $company->getStatus()->value,
                'suspended_at' => $company->getSuspendedAt(),
            ]
        );
    }

    public function findById(string $id): ?Company
    {
        $model = CompanyModel::find($id);
        if (!$model) {
            return null;
        }

        return $this->mapToDomain($model);
    }

    public function findByTaxIdentifier(TaxIdentifier $taxIdentifier): ?Company
    {
        $model = CompanyModel::where('tax_identifier', $taxIdentifier->getValue())->first();
        if (!$model) {
            return null;
        }

        return $this->mapToDomain($model);
    }

    /**
     * @return Company[]
     */
    public function findAll(): array
    {
        return CompanyModel::all()
            ->map(fn (CompanyModel $model) => $this->mapToDomain($model))
            ->toArray();
    }

    private function mapToDomain(CompanyModel $model): Company
    {
        return new Company(
            $model->id,
            new CompanyName($model->name),
            new TaxIdentifier($model->tax_identifier),
            CompanyStatus::from($model->status),
            new DateTimeImmutable($model->created_at),
            $model->suspended_at ? new DateTimeImmutable($model->suspended_at) : null
        );
    }
}
