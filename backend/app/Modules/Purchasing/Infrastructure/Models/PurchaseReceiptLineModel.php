<?php

namespace App\Modules\Purchasing\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseReceiptLineModel extends Model
{
    protected $table = 'purchase_receipt_lines';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'purchase_receipt_id', 'variant_id', 'quantity_received'
    ];
}
