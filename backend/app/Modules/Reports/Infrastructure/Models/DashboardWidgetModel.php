<?php
namespace App\Modules\Reports\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class DashboardWidgetModel extends Model {
    protected $table = 'dashboard_widgets';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'dashboard_id', 'widget_type', 'position', 'size', 'configuration'];
    protected $casts = ['configuration' => 'array'];
}
