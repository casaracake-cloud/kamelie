<?php

use App\Modules\Customers\Infrastructure\Models\CustomerModel;
use App\Modules\Customers\Infrastructure\Models\LoyaltyAccountModel;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyProgramModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        LoyaltyProgramModel::query()->where('is_active', true)->each(function (LoyaltyProgramModel $program): void {
            CustomerModel::query()->where('company_id', $program->company_id)->each(function (CustomerModel $customer) use ($program): void {
                LoyaltyAccountModel::firstOrCreate(
                    ['customer_id' => $customer->id, 'program_id' => $program->id],
                    [
                        'id' => Str::uuid()->toString(),
                        'points_balance' => 0,
                        'lifetime_points' => 0,
                        'tier' => 'Bronce',
                    ]
                );
            });
        });
    }

    public function down(): void
    {
        // Existing customer accounts are business records and are not deleted.
    }
};
