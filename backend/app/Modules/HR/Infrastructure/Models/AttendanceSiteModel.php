<?php

namespace App\Modules\HR\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSiteModel extends Model
{
    protected $table = 'attendance_sites';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'name', 'token', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
}
