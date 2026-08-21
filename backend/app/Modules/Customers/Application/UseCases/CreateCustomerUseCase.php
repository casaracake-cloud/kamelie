<?php

namespace App\Modules\Customers\Application\UseCases;

use App\Modules\Customers\Domain\Entities\Customer;
use App\Modules\Customers\Domain\Repositories\CustomerRepositoryInterface;
use App\Modules\Customers\Infrastructure\Models\LoyaltyAccountModel;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyProgramModel;
use Illuminate\Support\Str;

class CreateCustomerUseCase
{
    public function __construct(private CustomerRepositoryInterface $repository) {}

    public function execute(
        string $companyId,
        string $name,
        string $taxId,
        string $createdBy,
        ?string $email = null,
        ?string $phone = null,
        ?string $address = null,
        string $type = 'Individual'
    ): Customer {
        $count = $this->repository->countByCompany($companyId);
        $code = 'CUS-' . str_pad((string)($count + 1), 6, '0', STR_PAD_LEFT);

        $entity = Customer::create(
            Str::uuid()->toString(),
            $companyId,
            $code,
            $name,
            $taxId,
            $createdBy,
            $email,
            $phone,
            $address,
            $type
        );
        $this->repository->save($entity);

        $program = LoyaltyProgramModel::where('company_id', $companyId)
            ->where('is_active', true)
            ->first();

        if ($program) {
            LoyaltyAccountModel::firstOrCreate(
                ['customer_id' => $entity->getId(), 'program_id' => $program->id],
                [
                    'id' => Str::uuid()->toString(),
                    'points_balance' => 0,
                    'lifetime_points' => 0,
                    'tier' => 'Bronce',
                ]
            );
        }

        return $entity;
    }
}
