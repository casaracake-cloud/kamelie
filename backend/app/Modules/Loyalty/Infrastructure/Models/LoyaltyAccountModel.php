<?php

namespace App\Modules\Loyalty\Infrastructure\Models;

use App\Modules\Customers\Infrastructure\Models\CustomerModel;
use Illuminate\Database\Eloquent\Model;

class LoyaltyAccountModel extends Model
{
    protected $table = 'loyalty_accounts';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'customer_id', 'program_id', 'points_balance', 'lifetime_points', 'tier'];

    public function customer() { return $this->belongsTo(CustomerModel::class, 'customer_id'); }
    public function program() { return $this->belongsTo(LoyaltyProgramModel::class, 'program_id'); }
    public function transactions() { return $this->hasMany(LoyaltyTransactionModel::class, 'account_id')->orderByDesc('created_at'); }
}
