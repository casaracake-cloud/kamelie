<?php
namespace App\Modules\CustomerRelationship\Application\UseCases;

use App\Modules\CustomerRelationship\Domain\Entities\CustomerProfile;
use App\Modules\CustomerRelationship\Domain\Repositories\CustomerProfileRepositoryInterface;
use App\Modules\CustomerRelationship\Domain\ValueObjects\CustomerSegment;
use App\Modules\CustomerRelationship\Domain\ValueObjects\PreferredChannel;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use App\Modules\CustomerRelationship\Domain\Events\CustomerProfileCreated;

class CreateCustomerProfileUseCase
{
    public function __construct(private CustomerProfileRepositoryInterface $repo) {}

    public function execute(string $companyId, string $customerId, ?string $channel, ?string $paymentMethod): CustomerProfile
    {
        $existing = $this->repo->findByCustomerId($customerId);
        if ($existing) return $existing;

        $profile = new CustomerProfile(
            (string) Str::uuid(),
            $companyId,
            $customerId,
            $channel ? new PreferredChannel($channel) : null,
            $paymentMethod,
            new CustomerSegment(CustomerSegment::NEW),
            1,
            null,
            null,
            0,
            0.0,
            0.0,
            'Active'
        );

        $this->repo->save($profile);
        Event::dispatch(new CustomerProfileCreated($profile->getId()));

        return $profile;
    }
}
