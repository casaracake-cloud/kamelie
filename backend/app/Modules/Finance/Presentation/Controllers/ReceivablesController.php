<?php
namespace App\Modules\Finance\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Infrastructure\Models\AccountReceivableModel;
use App\Modules\Finance\Application\UseCases\ApplyPaymentToReceivableUseCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceivablesController extends Controller
{
    public function __construct(private ApplyPaymentToReceivableUseCase $applyPayment) {}

    public function index()
    {
        // We join with customers just to get the name for the frontend
        $data = DB::table('account_receivables')
            ->join('customers', 'account_receivables.customer_id', '=', 'customers.id')
            ->select('account_receivables.*', 'customers.name as customer_name')
            ->orderBy('due_date', 'asc')
            ->get();
            
        return response()->json(['data' => $data]);
    }

    public function applyPayment(Request $request, $id)
    {
        $amount = (float) $request->input('amount');
        $cashTransactionId = $request->input('cash_transaction_id') ?? '00000000-0000-0000-0000-000000000000';
        $companyId = '00000000-0000-0000-0000-000000000001';

        $this->applyPayment->execute($id, $amount, $cashTransactionId, $companyId);
        return response()->json(['message' => 'Payment applied successfully']);
    }
}
