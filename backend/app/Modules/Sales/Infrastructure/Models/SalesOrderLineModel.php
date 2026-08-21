<?php

namespace App\Modules\Sales\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Catalog\Infrastructure\Models\VariantModel;

class SalesOrderLineModel extends Model
{
    protected $table = 'sales_order_lines';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'sales_order_id', 'variant_id', 'quantity_ordered', 'unit_price', 'quantity_shipped', 'reservation_id'
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(VariantModel::class, 'variant_id');
    }
}
