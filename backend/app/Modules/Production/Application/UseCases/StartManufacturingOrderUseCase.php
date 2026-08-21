<?php
namespace App\Modules\Production\Application\UseCases;

use App\Modules\Production\Domain\Repositories\ManufacturingOrderRepositoryInterface;
use Illuminate\Support\Facades\Event;
use App\Modules\Production\Domain\Events\ManufacturingOrderStarted;
use DomainException;

class StartManufacturingOrderUseCase
{
    public function __construct(private ManufacturingOrderRepositoryInterface $moRepo) {}

    public function execute(string $moId): void
    {
        $mo = $this->moRepo->findById($moId);
        if (!$mo) throw new DomainException("MO not found");

        $mo->start();
        $this->moRepo->save($mo);

        Event::dispatch(new ManufacturingOrderStarted($mo->getId()));
    }
}
