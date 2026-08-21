<?php
namespace App\Modules\CustomerRelationship\Application\UseCases;

use App\Modules\CustomerRelationship\Domain\Repositories\CustomerProfileRepositoryInterface;
use App\Modules\CustomerRelationship\Domain\Entities\CustomerPreference;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use App\Modules\CustomerRelationship\Domain\Events\CustomerPreferenceAdded;
use DomainException;

class AddCustomerPreferenceUseCase
{
    public function __construct(private CustomerProfileRepositoryInterface $repo) {}

    public function execute(string $profileId, string $type, string $value): void
    {
        $profile = $this->repo->findById($profileId);
        if (!$profile) throw new DomainException("Profile not found");

        $pref = new CustomerPreference((string) Str::uuid(), $profileId, $type, $value);
        $profile->addPreference($pref);

        $this->repo->save($profile);
        Event::dispatch(new CustomerPreferenceAdded($profile->getId()));
    }
}
