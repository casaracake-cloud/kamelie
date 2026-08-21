<?php
namespace App\Modules\Production\Application\UseCases;

use App\Modules\Production\Domain\Repositories\BillOfMaterialsRepositoryInterface;
use Illuminate\Support\Facades\Event;
use App\Modules\Production\Domain\Events\BillOfMaterialsActivated;
use DomainException;

class ActivateBillOfMaterialsUseCase
{
    public function __construct(private BillOfMaterialsRepositoryInterface $repo) {}

    public function execute(string $bomId): void
    {
        $bom = $this->repo->findById($bomId);
        if (!$bom) throw new DomainException("BoM not found");

        $bom->activate();
        $this->repo->deactivateOtherVersions($bom->getProductId(), $bom->getId());
        $this->repo->save($bom);

        Event::dispatch(new BillOfMaterialsActivated($bom->getId()));
    }
}
