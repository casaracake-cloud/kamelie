<?php

namespace App\Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductModel extends Model
{
    use SoftDeletes;

    protected $table = 'products';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'product_type',
        'production_category',
        'name',
        'company_id',
        'category_id',
        'brand_id',
        'base_unit_id',
        'type',
        'description',
        'image_url',
        'base_price',
        'is_published',
        'sales_fulfillment',
    ];

    public function variants()
    {
        return $this->hasMany(VariantModel::class, 'product_id');
    }

    public function boms()
    {
        return $this->hasMany(\App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel::class, 'product_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryModel::class, 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(BrandModel::class, 'brand_id');
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(UnitModel::class, 'base_unit_id', 'id');
    }
}
