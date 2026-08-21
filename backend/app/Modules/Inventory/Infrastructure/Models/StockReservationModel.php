<?php

namespace App\Modules\Inventory\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class StockReservationModel extends Model
{
    protected $table = 'stock_reservations';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'warehouse_id',
        'variant_id',
        'quantity',
        'reference_type',
        'reference_id',
        'reference_number',
        'status'
    ];
}
