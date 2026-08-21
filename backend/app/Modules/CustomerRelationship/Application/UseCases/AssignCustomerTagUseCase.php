<?php
namespace App\Modules\CustomerRelationship\Application\UseCases;

use App\Modules\CustomerRelationship\Domain\Repositories\CustomerProfileRepositoryInterface;
use App\Modules\CustomerRelationship\Domain\Entities\CustomerTag;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use App\Modules\CustomerRelationship\Domain\Events\CustomerTagAssigned;
use DomainException;

class AssignCustomerTagUseCase
{
    public function __construct(private CustomerProfileRepositoryInterface $repo) {}

    public function execute(string $profileId, string $tagName): void
    {
        $profile = $this->repo->findById($profileId);
        if (!$profile) throw new DomainException("Profile not found");

        $tag = new CustomerTag((string) Str::uuid(), $profileId, $tagName);
        $profile->addTag($tag);

        $this->repo->save($profile);
        Event::dispatch(new CustomerTagAssigned($profile->getId()));
    }
}
