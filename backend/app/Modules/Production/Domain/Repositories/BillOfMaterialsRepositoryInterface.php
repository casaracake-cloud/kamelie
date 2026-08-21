<?php
namespace App\Modules\Production\Domain\Repositories;
use App\Modules\Production\Domain\Entities\BillOfMaterials;
interface BillOfMaterialsRepositoryInterface {
    public function save(BillOfMaterials $bom): void;
    public function findById(string $id): ?BillOfMaterials;
    public function getActiveVersion(string $productId): ?BillOfMaterials;
    public function deactivateOtherVersions(string $productId, string $excludeBomId): void;
}
