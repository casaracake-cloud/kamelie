<?php
namespace App\Modules\CustomerRelationship\Domain\Repositories;
use App\Modules\CustomerRelationship\Domain\Entities\CustomerProfile;
interface CustomerProfileRepositoryInterface {
    public function save(CustomerProfile $profile): void;
    public function findById(string $id): ?CustomerProfile;
    public function findByCustomerId(string $customerId): ?CustomerProfile;
}
