<?php
namespace App\Modules\Finance\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class PaymentTermModel extends Model {
    protected $table = 'payment_terms';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'name', 'is_credit', 'days_to_due'];
}
