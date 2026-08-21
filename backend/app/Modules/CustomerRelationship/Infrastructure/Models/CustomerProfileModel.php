<?php
namespace App\Modules\CustomerRelationship\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerProfileModel extends Model
{
    protected $table = 'customer_profiles';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'company_id', 'customer_id', 'preferred_channel', 'preferred_payment_method',
        'customer_segment', 'loyalty_level', 'notes', 'last_purchase_date',
        'total_purchases', 'total_spent', 'average_ticket', 'status'
    ];

    protected $casts = [
        'last_purchase_date' => 'datetime',
        'total_spent' => 'float',
        'average_ticket' => 'float',
    ];

    public function preferences(): HasMany { return $this->hasMany(CustomerPreferenceModel::class, 'customer_profile_id', 'id'); }
    public function tags(): HasMany { return $this->hasMany(CustomerTagModel::class, 'customer_profile_id', 'id'); }
    public function importantDates(): HasMany { return $this->hasMany(CustomerImportantDateModel::class, 'customer_profile_id', 'id'); }
    public function profileNotes(): HasMany { return $this->hasMany(CustomerNoteModel::class, 'customer_profile_id', 'id'); }
}
