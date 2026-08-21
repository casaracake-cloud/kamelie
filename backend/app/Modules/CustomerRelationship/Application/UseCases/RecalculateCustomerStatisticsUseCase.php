<?php
namespace App\Modules\CustomerRelationship\Application\UseCases;

use App\Modules\CustomerRelationship\Domain\Repositories\CustomerProfileRepositoryInterface;
use Illuminate\Support\Facades\Event;
use App\Modules\CustomerRelationship\Domain\Events\CustomerStatisticsUpdated;
use DomainException;
use DateTimeImmutable;

class RecalculateCustomerStatisticsUseCase
{
    public function __construct(private CustomerProfileRepositoryInterface $repo) {}

    public function execute(string $customerId, float $spentAmount, string $dateIso): void
    {
        $profile = $this->repo->findByCustomerId($customerId);
        if (!$profile) {
            // If profile doesn't exist, we skip or could automatically create it.
            // We'll throw an exception for strictness, but ideally Sales creates the profile early.
            throw new DomainException("Cannot recalculate stats. CustomerProfile not found.");
        }

        $profile->updateStatistics($spentAmount, new DateTimeImmutable($dateIso));

        $this->repo->save($profile);
        Event::dispatch(new CustomerStatisticsUpdated($profile->getId()));
    }
}
