<?php

namespace App\Modules\Production\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;

class BillOfMaterialsModel extends Model
{
    protected $table = 'bill_of_materials';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'company_id', 'product_id', 'reference', 'version', 'base_quantity', 'status', 'created_at', 'updated_at'
    ];

    protected $casts = [
        'base_quantity' => 'float',
    ];

    public function components(): HasMany
    {
        return $this->hasMany(BomComponentModel::class, 'bom_id', 'id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id', 'id');
    }
}
