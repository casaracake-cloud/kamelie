<?php
namespace App\Modules\CustomerRelationship\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CustomerRelationship\Application\UseCases\CreateCustomerProfileUseCase;
use App\Modules\CustomerRelationship\Application\UseCases\AddCustomerPreferenceUseCase;
use App\Modules\CustomerRelationship\Application\UseCases\AssignCustomerTagUseCase;
use App\Modules\CustomerRelationship\Application\UseCases\RecalculateCustomerStatisticsUseCase;
use App\Modules\CustomerRelationship\Infrastructure\Models\CustomerProfileModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerProfileController extends Controller
{
    public function __construct(
        private CreateCustomerProfileUseCase $createProfile,
        private AddCustomerPreferenceUseCase $addPref,
        private AssignCustomerTagUseCase $addTag,
        private RecalculateCustomerStatisticsUseCase $recalcStats
    ) {}

    public function getProfiles()
    {
        $profiles = CustomerProfileModel::with(['preferences', 'tags'])->paginate(20);
        return response()->json($profiles);
    }

    public function createProfile(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|uuid',
            'customer_id' => 'required|uuid',
            'preferred_channel' => 'nullable|string',
            'preferred_payment_method' => 'nullable|string'
        ]);

        $profile = DB::transaction(function () use ($data) {
            return $this->createProfile->execute(
                $data['company_id'], $data['customer_id'], $data['preferred_channel'] ?? null, $data['preferred_payment_method'] ?? null
            );
        });

        return response()->json(['message' => 'Profile created', 'id' => $profile->getId()]);
    }

    public function addPreference(Request $request, string $id)
    {
        $data = $request->validate(['type' => 'required|string', 'value' => 'required|string']);
        DB::transaction(function () use ($id, $data) {
            $this->addPref->execute($id, $data['type'], $data['value']);
        });
        return response()->json(['message' => 'Preference added']);
    }

    public function addTag(Request $request, string $id)
    {
        $data = $request->validate(['tag_name' => 'required|string']);
        DB::transaction(function () use ($id, $data) {
            $this->addTag->execute($id, $data['tag_name']);
        });
        return response()->json(['message' => 'Tag assigned']);
    }

    public function triggerRecalculate(Request $request)
    {
        // This is a test endpoint to manually trigger a stat update for a sale
        $data = $request->validate(['customer_id' => 'required|uuid', 'spent_amount' => 'required|numeric', 'date' => 'required|date']);
        DB::transaction(function () use ($data) {
            $this->recalcStats->execute($data['customer_id'], $data['spent_amount'], $data['date']);
        });
        return response()->json(['message' => 'Stats updated']);
    }
}
