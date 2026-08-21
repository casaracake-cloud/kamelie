<?php
namespace App\Modules\Workflow\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class WorkflowActionModel extends Model {
    protected $table = 'workflow_actions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'workflow_id', 'action_type', 'configuration'];
    protected $casts = ['configuration' => 'array'];
}
