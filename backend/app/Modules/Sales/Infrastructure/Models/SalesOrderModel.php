<?php

namespace App\Modules\Sales\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Customers\Infrastructure\Models\CustomerModel;

class SalesOrderModel extends Model
{
    protected $table = 'sales_orders';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'company_id', 'customer_id', 'number', 'status', 'source', 'currency', 'total_amount'
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(SalesOrderLineModel::class, 'sales_order_id', 'id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerModel::class, 'customer_id');
    }
}
