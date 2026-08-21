<?php

namespace App\Modules\Purchasing\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderLineModel extends Model
{
    protected $table = 'purchase_order_lines';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'purchase_order_id', 'variant_id', 'quantity_ordered', 'unit_price', 'quantity_received'
    ];
}
