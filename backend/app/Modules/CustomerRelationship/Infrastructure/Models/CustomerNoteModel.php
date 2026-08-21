<?php
namespace App\Modules\CustomerRelationship\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerNoteModel extends Model {
    protected $table = 'customer_notes';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'customer_profile_id', 'note'];
}
