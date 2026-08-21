<?php

namespace App\Modules\Production\Infrastructure\Repositories;

use App\Modules\Production\Domain\Entities\BillOfMaterials;
use App\Modules\Production\Domain\Entities\BomComponent;
use App\Modules\Production\Domain\Repositories\BillOfMaterialsRepositoryInterface;
use App\Modules\Production\Domain\ValueObjects\BomStatus;
use App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel;
use App\Modules\Production\Infrastructure\Models\BomComponentModel;

class EloquentBillOfMaterialsRepository implements BillOfMaterialsRepositoryInterface
{
    public function save(BillOfMaterials $bom): void
    {
        $model = BillOfMaterialsModel::updateOrCreate(
            ['id' => $bom->getId()],
            [
                'company_id' => $bom->getCompanyId(),
                'product_id' => $bom->getProductId(),
                'reference' => $bom->getReference(),
                'version' => $bom->getVersion(),
                'base_quantity' => $bom->getBaseQuantity(),
                'status' => $bom->getStatus()->getValue()
            ]
        );

        foreach ($bom->getComponents() as $comp) {
            $model->components()->updateOrCreate(
                ['id' => $comp->getId()],
                [
                    'product_id' => $comp->getProductId(),
                    'quantity' => $comp->getQuantity(),
                    'usage' => $comp->getUsage(),
                ]
            );
        }
    }

    public function findById(string $id): ?BillOfMaterials
    {
        $model = BillOfMaterialsModel::with('components')->find($id);
        if (!$model) return null;

        $bom = new BillOfMaterials(
            $model->id,
            $model->company_id,
            $model->product_id,
            $model->reference,
            $model->version,
            (float) $model->base_quantity,
            new BomStatus($model->status)
        );

        $components = [];
        foreach ($model->components as $cModel) {
            $components[] = new BomComponent(
                $cModel->id,
                $cModel->bom_id,
                $cModel->product_id,
                (float) $cModel->quantity,
                $cModel->usage
            );
        }
        $bom->loadComponents($components);

        return $bom;
    }

    public function getActiveVersion(string $productId): ?BillOfMaterials
    {
        $model = BillOfMaterialsModel::where('product_id', $productId)
            ->where('status', BomStatus::ACTIVE)
            ->first();

        if (!$model) return null;
        return $this->findById($model->id);
    }

    public function deactivateOtherVersions(string $productId, string $excludeBomId): void
    {
        BillOfMaterialsModel::where('product_id', $productId)
            ->where('id', '!=', $excludeBomId)
            ->update(['status' => BomStatus::ARCHIVED]);
    }
}
