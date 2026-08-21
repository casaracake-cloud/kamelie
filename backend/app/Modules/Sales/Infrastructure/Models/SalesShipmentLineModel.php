<?php

namespace App\Modules\Sales\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class SalesShipmentLineModel extends Model
{
    protected $table = 'sales_shipment_lines';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'sales_shipment_id', 'variant_id', 'quantity_shipped'
    ];
}
