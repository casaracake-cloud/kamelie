<?php
namespace App\Modules\CustomerRelationship\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerImportantDateModel extends Model {
    protected $table = 'customer_important_dates';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'customer_profile_id', 'date', 'description'];
    protected $casts = ['date' => 'datetime'];
}
