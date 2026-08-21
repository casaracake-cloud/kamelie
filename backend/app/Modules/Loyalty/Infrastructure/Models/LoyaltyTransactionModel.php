<?php

namespace App\Modules\Loyalty\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyTransactionModel extends Model
{
    protected $table = 'loyalty_transactions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'account_id', 'type', 'points', 'balance_after', 'description', 'order_id', 'created_by'];
}
