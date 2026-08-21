<?php
namespace App\Modules\Reports\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class ReportDefinitionModel extends Model {
    protected $table = 'report_definitions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'name', 'description', 'filters', 'columns', 'sort', 'created_by'];
    protected $casts = ['filters' => 'array', 'columns' => 'array', 'sort' => 'array'];
}
