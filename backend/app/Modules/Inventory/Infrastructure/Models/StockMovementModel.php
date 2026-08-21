<?php

namespace App\Modules\Inventory\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;

class StockMovementModel extends Model
{
    protected $table = 'stock_movements';
    public $incrementing = false;
    protected $keyType = 'string';
    
    // Kardex is immutable, no updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'id',
        'warehouse_id',
        'variant_id',
        'type',
        'quantity',
        'unit_cost',
        'reference_type',
        'reference_id',
        'reference_number',
        'transfer_id',
        'created_at'
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WarehouseModel::class, 'warehouse_id');
    }
}
