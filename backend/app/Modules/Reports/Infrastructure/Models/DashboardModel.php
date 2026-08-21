<?php
namespace App\Modules\Reports\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class DashboardModel extends Model {
    protected $table = 'dashboards';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'user_id', 'name', 'is_default'];
    public function widgets() { return $this->hasMany(DashboardWidgetModel::class, 'dashboard_id', 'id')->orderBy('position'); }
}
