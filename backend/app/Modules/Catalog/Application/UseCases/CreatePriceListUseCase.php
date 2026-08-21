<?php

namespace App\Modules\Catalog\Application\UseCases;

use App\Modules\Catalog\Domain\Entities\PriceList;
use App\Modules\Catalog\Domain\Repositories\PriceListRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\PriceListName;
use Illuminate\Support\Str;

class CreatePriceListUseCase
{
    public function __construct(
        private PriceListRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $companyId): PriceList
    {
        $entity = PriceList::create(
            Str::uuid()->toString(),
            new PriceListName($name),
            $companyId
        );
        $this->repository->save($entity);
        return $entity;
    }
}
