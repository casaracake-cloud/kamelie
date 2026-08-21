<?php

namespace App\Modules\Organization\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductionCenterModel extends Model
{
    use SoftDeletes;

    protected $table = 'production_centers';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'branch_id',
    ];
}
