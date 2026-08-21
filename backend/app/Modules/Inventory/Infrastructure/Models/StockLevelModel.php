<?php

namespace App\Modules\Inventory\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Catalog\Infrastructure\Models\VariantModel;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;

class StockLevelModel extends Model
{
    protected $table = 'stock_levels';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'warehouse_id',
        'variant_id',
        'quantity_on_hand',
        'quantity_reserved',
        'average_unit_cost'
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(VariantModel::class, 'variant_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WarehouseModel::class, 'warehouse_id');
    }
}
