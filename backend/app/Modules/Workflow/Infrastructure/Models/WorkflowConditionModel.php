<?php
namespace App\Modules\Workflow\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class WorkflowConditionModel extends Model {
    protected $table = 'workflow_conditions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'workflow_id', 'field', 'operator', 'value'];
}
