<?php
namespace App\Modules\Finance\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class PaymentApplicationModel extends Model {
    protected $table = 'payment_applications';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'obligation_id', 'obligation_type', 'cash_transaction_id', 'amount_applied', 'applied_at'];
}
