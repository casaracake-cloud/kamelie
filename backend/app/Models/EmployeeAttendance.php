<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeAttendance extends Model
{
    use HasFactory;

    protected $table = 'employee_attendance';

    protected $fillable = [
        'company_id',
        'user_id',
        'date',
        'clock_in_time',
        'clock_out_time',
        'clock_in_photo_url',
        'clock_out_photo_url',
        'clock_in_latitude',
        'clock_in_longitude',
        'clock_out_latitude',
        'clock_out_longitude',
        'status',
        'stars_earned',
        'check_in_source',
        'offline_captured_at',
        'sync_status',
        'site_token',
        'is_manual_override',
    ];

    protected $casts = [
        'date' => 'date',
        'is_manual_override' => 'boolean',
        'offline_captured_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Modules\Users\Infrastructure\Models\UserModel::class, 'user_id');
    }
}
