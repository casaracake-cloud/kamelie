<?php

namespace App\Modules\Production\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;

class ManufacturingOrderModel extends Model
{
    protected $table = 'manufacturing_orders';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'company_id', 'bom_id', 'product_id', 'bom_version',
        'planned_quantity', 'actual_quantity', 'scrap_quantity',
        'scheduled_date', 'status', 'notes', 'created_at', 'updated_at'
    ];

    protected $casts = [
        'planned_quantity' => 'float',
        'actual_quantity' => 'float',
        'scrap_quantity' => 'float',
        'scheduled_date' => 'datetime',
    ];

    public function components(): HasMany
    {
        return $this->hasMany(MoComponentModel::class, 'manufacturing_order_id', 'id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id');
    }
}
