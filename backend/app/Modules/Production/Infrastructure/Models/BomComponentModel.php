<?php

namespace App\Modules\Production\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;

class BomComponentModel extends Model
{
    protected $table = 'bom_components';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'bom_id', 'product_id', 'quantity', 'usage'
    ];

    protected $casts = [
        'quantity' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id', 'id');
    }
}
