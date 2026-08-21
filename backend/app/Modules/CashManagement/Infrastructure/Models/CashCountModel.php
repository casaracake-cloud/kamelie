<?php

namespace App\Modules\CashManagement\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class CashCountModel extends Model
{
    protected $table = 'cash_counts';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'cash_session_id', 'counted_amount', 'expected_amount', 'difference',
        'observations', 'created_by', 'created_at'
    ];

    protected $casts = [
        'counted_amount' => 'float',
        'expected_amount' => 'float',
        'difference' => 'float',
        'created_at' => 'datetime'
    ];
}
