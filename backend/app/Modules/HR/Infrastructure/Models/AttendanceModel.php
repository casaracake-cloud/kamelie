<?php
namespace App\Modules\HR\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class AttendanceModel extends Model
{
    use HasUuids;
    protected $table = 'attendances';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['user_id', 'check_in_time', 'check_out_time', 'status', 'stars_earned'];
    protected $casts = [
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Modules\Users\Infrastructure\Models\UserModel::class, 'user_id');
    }
}
