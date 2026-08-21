<?php

namespace App\Modules\Catalog\Application\UseCases;

use App\Modules\Catalog\Domain\Entities\Category;
use App\Modules\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\CategoryName;
use Illuminate\Support\Str;

class CreateCategoryUseCase
{
    public function __construct(
        private CategoryRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $companyId): Category
    {
        $entity = Category::create(
            Str::uuid()->toString(),
            new CategoryName($name),
            $companyId
        );
        $this->repository->save($entity);
        return $entity;
    }
}
