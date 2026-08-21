<?php
namespace App\Modules\CustomerRelationship\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerTagModel extends Model {
    protected $table = 'customer_tags';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'customer_profile_id', 'tag_name'];
}
