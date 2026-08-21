<?php

namespace App\Modules\Purchasing\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReceiptModel extends Model
{
    protected $table = 'purchase_receipts';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'company_id', 'purchase_order_id', 'warehouse_id', 'number', 'supplier_reference_doc', 'status'
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseReceiptLineModel::class, 'purchase_receipt_id', 'id');
    }
}
