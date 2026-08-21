<?php
namespace App\Modules\HR\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class EmployeeProfileModel extends Model
{
    use HasUuids;
    protected $table = 'employee_profiles';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['user_id', 'job_title', 'photo_url', 'work_start_time', 'work_end_time', 'punctuality_tolerance_minutes', 'payment_frequency', 'base_pay_rate', 'work_days', 'stars_accumulated', 'qr_slug'];

    public function user()
    {
        return $this->belongsTo(\App\Modules\Users\Infrastructure\Models\UserModel::class, 'user_id');
    }
}
