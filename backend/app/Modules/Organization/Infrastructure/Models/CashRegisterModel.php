<?php

namespace App\Modules\Organization\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashRegisterModel extends Model
{
    use SoftDeletes;

    protected $table = 'cash_registers';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'point_of_sale_id',
    ];
}
