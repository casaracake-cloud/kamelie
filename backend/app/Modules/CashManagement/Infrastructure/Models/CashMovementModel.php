<?php

namespace App\Modules\CashManagement\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class CashMovementModel extends Model
{
    protected $table = 'cash_movements';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'cash_session_id', 'movement_type', 'amount', 'payment_method',
        'reference_type', 'reference_id', 'reference_number', 'notes', 'created_by', 'created_at'
    ];

    protected $casts = [
        'amount' => 'float',
        'created_at' => 'datetime'
    ];
}
