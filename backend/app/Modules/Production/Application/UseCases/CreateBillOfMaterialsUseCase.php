<?php
namespace App\Modules\Production\Application\UseCases;

use App\Modules\Production\Domain\Entities\BillOfMaterials;
use App\Modules\Production\Domain\Entities\BomComponent;
use App\Modules\Production\Domain\Repositories\BillOfMaterialsRepositoryInterface;
use App\Modules\Production\Domain\ValueObjects\BomStatus;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use App\Modules\Production\Domain\Events\BillOfMaterialsCreated;

class CreateBillOfMaterialsUseCase
{
    public function __construct(private BillOfMaterialsRepositoryInterface $repo) {}

    public function execute(
        string $companyId,
        string $productId,
        string $reference,
        int $version,
        float $baseQuantity,
        array $componentsData
    ): BillOfMaterials {
        $bom = new BillOfMaterials(
            (string) Str::uuid(),
            $companyId,
            $productId,
            $reference,
            $version,
            $baseQuantity,
            new BomStatus(BomStatus::DRAFT)
        );

        foreach ($componentsData as $compData) {
            $bom->addComponent(new BomComponent(
                (string) Str::uuid(),
                $bom->getId(),
                $compData['product_id'],
                $compData['quantity'],
                $compData['usage'] ?? null
            ));
        }

        $this->repo->save($bom);
        Event::dispatch(new BillOfMaterialsCreated($bom->getId()));

        return $bom;
    }
}
