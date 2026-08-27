<?php
namespace App\Modules\POS\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class PosTicketModel extends Model
{
    use HasUuids;
    protected $table = 'pos_tickets';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = [
        'company_id',
        'branch_id',
        'cash_session_id',
        'vendor_id',
        'ticket_number',
        'status',
        'payment_method',
        'total_amount',
        'sales_channel',
        'advertising_source',
        'cash_received',
        'change_due',
        'mixed_cash_amount',
        'mixed_qr_amount'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'cash_received' => 'decimal:2',
        'change_due' => 'decimal:2',
        'mixed_cash_amount' => 'decimal:2',
        'mixed_qr_amount' => 'decimal:2',
    ];

    public function lines()
    {
        return $this->hasMany(PosTicketLineModel::class, 'pos_ticket_id');
    }
}
