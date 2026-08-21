<?php
namespace App\Modules\HR\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class DailyTaskModel extends Model
{
    use HasUuids;
    protected $table = 'daily_tasks';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['company_id', 'title', 'description', 'reward_stars', 'is_active'];
}
