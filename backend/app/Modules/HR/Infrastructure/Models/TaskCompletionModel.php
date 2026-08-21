<?php
namespace App\Modules\HR\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class TaskCompletionModel extends Model
{
    use HasUuids;
    protected $table = 'task_completions';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['daily_task_id', 'user_id', 'completed_date'];
    
    protected $casts = [
        'completed_date' => 'date',
    ];

    public function task()
    {
        return $this->belongsTo(DailyTaskModel::class, 'daily_task_id');
    }
    
    public function user()
    {
        return $this->belongsTo(\App\Modules\Users\Infrastructure\Models\UserModel::class, 'user_id');
    }
}
