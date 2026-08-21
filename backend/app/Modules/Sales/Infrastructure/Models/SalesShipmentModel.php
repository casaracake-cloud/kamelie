<?php

namespace App\Modules\Sales\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesShipmentModel extends Model
{
    protected $table = 'sales_shipments';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'company_id', 'sales_order_id', 'warehouse_id', 'number', 'status'
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(SalesShipmentLineModel::class, 'sales_shipment_id', 'id');
    }
}
