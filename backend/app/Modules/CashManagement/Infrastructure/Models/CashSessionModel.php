<?php

namespace App\Modules\CashManagement\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSessionModel extends Model
{
    protected $table = 'cash_sessions';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'company_id', 'branch_id', 'point_of_sale_id', 'cash_register_id',
        'opened_by', 'opened_at', 'closed_by', 'closed_at',
        'opening_balance', 'closing_balance', 'expected_balance', 'difference', 'status'
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'opening_balance' => 'float',
        'closing_balance' => 'float',
        'expected_balance' => 'float',
        'difference' => 'float'
    ];

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovementModel::class, 'cash_session_id', 'id');
    }
}
