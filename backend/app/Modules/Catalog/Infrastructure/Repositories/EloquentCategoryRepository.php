<?php

namespace App\Modules\Catalog\Infrastructure\Repositories;

use App\Modules\Catalog\Domain\Entities\Category;
use App\Modules\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\CategoryName;
use App\Modules\Catalog\Infrastructure\Models\CategoryModel;

class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function save(Category $entity): void
    {
        CategoryModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
'name' => $entity->getName()->getValue(),
                'company_id' => $entity->getCompanyId(),
            ]
        );
    }

    public function findById(string $id): ?Category
    {
        $model = CategoryModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByCompanyId(string $companyId): array
    {
        return CategoryModel::where('company_id', $companyId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(CategoryModel $model): Category
    {
        return new Category(
            $model->id,
            new CategoryName($model->name),
            $model->company_id
        );
    }
}
