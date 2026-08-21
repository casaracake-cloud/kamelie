<?php

namespace App\Modules\Organization\Infrastructure\Repositories;

use App\Modules\Organization\Domain\Entities\Branch;
use App\Modules\Organization\Domain\Repositories\BranchRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\BranchName;
use App\Modules\Organization\Infrastructure\Models\BranchModel;

class EloquentBranchRepository implements BranchRepositoryInterface
{
    public function save(Branch $entity): void
    {
        BranchModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'name' => $entity->getName()->getValue(),
                'company_id' => $entity->getCompanyId()
            ]
        );
    }

    public function findById(string $id): ?Branch
    {
        $model = BranchModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByCompanyId(string $companyId): array
    {
        return BranchModel::where('company_id', $companyId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(BranchModel $model): Branch
    {
        return new Branch(
            $model->id,
            new BranchName($model->name),
            $model->company_id
        );
    }
}
