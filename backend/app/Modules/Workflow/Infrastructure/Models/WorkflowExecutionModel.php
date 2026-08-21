<?php
namespace App\Modules\Workflow\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class WorkflowExecutionModel extends Model {
    protected $table = 'workflow_executions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'workflow_id', 'event_name', 'executed_at', 'status', 'execution_time_ms', 'error_message'];
}
