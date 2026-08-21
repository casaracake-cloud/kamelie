<?php

namespace App\Modules\Catalog\Application\UseCases;

use App\Modules\Catalog\Domain\Entities\Variant;
use App\Modules\Catalog\Domain\Repositories\VariantRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\VariantName;
use Illuminate\Support\Str;

class CreateVariantUseCase
{
    public function __construct(
        private VariantRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $productId, string $sku): Variant
    {
        $entity = Variant::create(
            Str::uuid()->toString(),
            new VariantName($name),
            $productId, $sku
        );
        $this->repository->save($entity);
        return $entity;
    }
}
