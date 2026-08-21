<?php
namespace App\Modules\Finance\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class AccountPayableModel extends Model {
    protected $table = 'account_payables';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'supplier_id', 'source_document_id', 'source_document_type', 'amount_total', 'amount_paid', 'amount_due', 'due_date', 'status'];
}
