<?php
namespace App\Modules\Workflow\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class WorkflowModel extends Model {
    protected $table = 'workflows';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'name', 'description', 'trigger_event', 'status'];
    public function conditions() { return $this->hasMany(WorkflowConditionModel::class, 'workflow_id', 'id'); }
    public function actions() { return $this->hasMany(WorkflowActionModel::class, 'workflow_id', 'id'); }
}
