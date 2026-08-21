<?php
namespace App\Modules\POS\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class PosTicketLineModel extends Model
{
    use HasUuids;
    protected $table = 'pos_ticket_lines';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = [
        'pos_ticket_id',
        'product_id',
        'variant_id',
        'product_name',
        'quantity',
        'unit_price',
        'subtotal'
    ];
}
