<?php
namespace App\Modules\CustomerRelationship\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerPreferenceModel extends Model {
    protected $table = 'customer_preferences';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'customer_profile_id', 'preference_type', 'value'];
}
