<?php

namespace App\Modules\Production\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;

class MoComponentModel extends Model
{
    protected $table = 'mo_components';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'manufacturing_order_id', 'product_id',
        'quantity_required', 'quantity_consumed', 'usage', 'reservation_id'
    ];

    protected $casts = [
        'quantity_required' => 'float',
        'quantity_consumed' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id');
    }
}
