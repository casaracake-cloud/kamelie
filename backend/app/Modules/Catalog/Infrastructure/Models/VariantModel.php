<?php

namespace App\Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VariantModel extends Model
{
    use SoftDeletes;

    protected $table = 'variants';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'product_id',
        'sku',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id');
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(\App\Modules\Inventory\Infrastructure\Models\StockLevelModel::class, 'variant_id');
    }
}
