<?php
namespace App\Modules\Finance\Application\UseCases;

use App\Modules\Finance\Infrastructure\Models\AccountReceivableModel;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CreateAccountReceivableUseCase
{
    public function execute(array $data): void
    {
        AccountReceivableModel::create([
            'id' => (string) Str::uuid(),
            'company_id' => $data['company_id'],
            'customer_id' => $data['customer_id'],
            'source_document_id' => $data['source_document_id'] ?? null,
            'source_document_type' => $data['source_document_type'] ?? null,
            'amount_total' => $data['amount_total'],
            'amount_due' => $data['amount_total'],
            'amount_paid' => 0,
            'due_date' => Carbon::now()->addDays($data['days_to_due'] ?? 0),
            'status' => 'Open'
        ]);
    }
}
