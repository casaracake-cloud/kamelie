<?php

namespace App\Modules\CashManagement\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CashManagement\Application\UseCases\OpenCashSessionUseCase;
use App\Modules\CashManagement\Application\UseCases\CloseCashSessionUseCase;
use App\Modules\CashManagement\Application\UseCases\RegisterCashIncomeUseCase;
use App\Modules\CashManagement\Application\UseCases\RegisterCashExpenseUseCase;
use App\Modules\CashManagement\Application\UseCases\PerformCashCountUseCase;
use App\Modules\CashManagement\Infrastructure\Models\CashSessionModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashManagementController extends Controller
{
    public function __construct(
        private OpenCashSessionUseCase $openUseCase,
        private CloseCashSessionUseCase $closeUseCase,
        private RegisterCashIncomeUseCase $incomeUseCase,
        private RegisterCashExpenseUseCase $expenseUseCase,
        private PerformCashCountUseCase $countUseCase
    ) {}

    public function getSessions(Request $request)
    {
        $tenant = $request->attributes->get('tenantUser');
        $sessions = CashSessionModel::where('company_id', $tenant->company_id)
            ->orderBy('opened_at', 'desc')
            ->paginate(20);
        return response()->json($sessions);
    }

    public function getSessionDetails(Request $request, string $id)
    {
        $tenant = $request->attributes->get('tenantUser');
        $session = CashSessionModel::with('movements')
            ->where('company_id', $tenant->company_id)
            ->findOrFail($id);
        return response()->json($session);
    }

    public function openSession(Request $request)
    {
        $data = $request->validate(['opening_balance' => 'required|numeric|min:0']);
        $tenant = $request->attributes->get('tenantUser');

        // Company and staff member always come from the authenticated session.
        $data['company_id'] = $tenant->company_id;
        $data['opened_by'] = $tenant->id;

        $branch = DB::table('branches')->where('company_id', $tenant->company_id)->first();
        if ($branch) {
            $data['branch_id'] = $branch->id;
        } else {
            $newBranchId = \Illuminate\Support\Str::uuid()->toString();
            DB::table('branches')->insert([
                'id' => $newBranchId,
                'name' => 'Sucursal Principal',
                'company_id' => $tenant->company_id,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $data['branch_id'] = $newBranchId;
        }

        $cashRegister = DB::table('cash_registers')
            ->join('point_of_sales', 'point_of_sales.id', '=', 'cash_registers.point_of_sale_id')
            ->where('point_of_sales.branch_id', $data['branch_id'])
            ->select('cash_registers.id', 'point_of_sales.id as point_of_sale_id')
            ->first();
        if ($cashRegister) {
            $data['cash_register_id'] = $cashRegister->id;
            $data['point_of_sale_id'] = $cashRegister->point_of_sale_id;
        } else {
            $pos = DB::table('point_of_sales')->where('branch_id', $data['branch_id'])->first();
            if (!$pos) {
                $posId = \Illuminate\Support\Str::uuid()->toString();
                DB::table('point_of_sales')->insert([
                    'id' => $posId,
                    'name' => 'POS Principal',
                    'branch_id' => $data['branch_id'],
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } else {
                $posId = $pos->id;
            }

            $data['point_of_sale_id'] = $posId;

            $newCashRegisterId = \Illuminate\Support\Str::uuid()->toString();
            DB::table('cash_registers')->insert([
                'id' => $newCashRegisterId,
                'name' => 'Caja Principal (Auto-generada)',
                'point_of_sale_id' => $posId,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $data['cash_register_id'] = $newCashRegisterId;
        }

        $session = DB::transaction(function () use ($data) {
            return $this->openUseCase->execute(
                $data['company_id'],
                $data['branch_id'],
                $data['point_of_sale_id'] ?? null,
                $data['cash_register_id'],
                $data['opened_by'],
                $data['opening_balance']
            );
        });

        return response()->json(['message' => 'Cash Session opened', 'id' => $session->getId()]);
    }

    public function closeSession(Request $request, string $id)
    {
        $tenant = $request->attributes->get('tenantUser');

        DB::transaction(function () use ($id, $tenant) {
            $this->closeUseCase->execute($id, $tenant->id);
        });

        return response()->json(['message' => 'Cash Session closed']);
    }

    public function registerIncome(Request $request, string $id)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|uuid',
            'reference_number' => 'nullable|string',
            'notes' => 'nullable|string',
            'created_by' => 'required|uuid'
        ]);

        DB::transaction(function () use ($id, $data) {
            $this->incomeUseCase->execute(
                $id,
                $data['amount'],
                $data['payment_method'],
                $data['reference_type'] ?? null,
                $data['reference_id'] ?? null,
                $data['reference_number'] ?? null,
                $data['notes'] ?? null,
                $data['created_by']
            );
        });

        return response()->json(['message' => 'Cash Income registered']);
    }

    public function registerExpense(Request $request, string $id)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|uuid',
            'reference_number' => 'nullable|string',
            'notes' => 'nullable|string',
            'created_by' => 'required|uuid'
        ]);

        DB::transaction(function () use ($id, $data) {
            $this->expenseUseCase->execute(
                $id,
                $data['amount'],
                $data['payment_method'],
                $data['reference_type'] ?? null,
                $data['reference_id'] ?? null,
                $data['reference_number'] ?? null,
                $data['notes'] ?? null,
                $data['created_by']
            );
        });

        return response()->json(['message' => 'Cash Expense registered']);
    }

    public function performCount(Request $request, string $id)
    {
        $data = $request->validate([
            'counted_amount' => 'required|numeric|min:0',
            'observations' => 'nullable|string',
            'created_by' => 'required|uuid'
        ]);

        DB::transaction(function () use ($id, $data) {
            $this->countUseCase->execute(
                $id,
                $data['counted_amount'],
                $data['observations'] ?? null,
                $data['created_by']
            );
        });

        return response()->json(['message' => 'Cash count performed']);
    }
}
