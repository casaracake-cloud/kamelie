<?php

namespace App\Modules\Customers\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyAccountModel extends Model
{
    protected $table = 'loyalty_accounts';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'id', 'customer_id', 'program_id', 'points_balance', 'lifetime_points', 'tier'
    ];

    public function transactions()
    {
        return $this->hasMany(
            \App\Modules\Loyalty\Infrastructure\Models\LoyaltyTransactionModel::class,
            'account_id'
        )->orderByDesc('created_at');
    }
}
