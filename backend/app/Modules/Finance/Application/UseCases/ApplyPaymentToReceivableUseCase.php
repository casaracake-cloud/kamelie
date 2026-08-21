<?php
namespace App\Modules\Finance\Application\UseCases;

use App\Modules\Finance\Infrastructure\Models\AccountReceivableModel;
use App\Modules\Finance\Infrastructure\Models\PaymentApplicationModel;
use Illuminate\Support\Str;

class ApplyPaymentToReceivableUseCase
{
    public function execute(string $receivableId, float $amount, string $cashTransactionId, string $companyId): void
    {
        $receivable = AccountReceivableModel::findOrFail($receivableId);
        
        // Validation
        if ($amount <= 0 || $amount > $receivable->amount_due) {
            throw new \Exception('Invalid payment amount');
        }

        // Update Balances
        $receivable->amount_paid += $amount;
        $receivable->amount_due -= $amount;
        
        if ($receivable->amount_due == 0) {
            $receivable->status = 'Paid';
        } else {
            $receivable->status = 'PartiallyPaid';
        }
        $receivable->save();

        // Register Application
        PaymentApplicationModel::create([
            'id' => (string) Str::uuid(),
            'company_id' => $companyId,
            'obligation_id' => $receivableId,
            'obligation_type' => 'receivable',
            'cash_transaction_id' => $cashTransactionId,
            'amount_applied' => $amount
        ]);
    }
}
