<?php
namespace App\Modules\HR\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class CustomerRatingModel extends Model
{
    use HasUuids;
    protected $table = 'customer_ratings';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['user_id', 'rating', 'attention_stars', 'speed_stars', 'presentation_stars', 'comment'];

    public function user()
    {
        return $this->belongsTo(\App\Modules\Users\Infrastructure\Models\UserModel::class, 'user_id');
    }
}
