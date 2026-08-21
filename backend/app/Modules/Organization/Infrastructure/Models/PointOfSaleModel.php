<?php

namespace App\Modules\Organization\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PointOfSaleModel extends Model
{
    use SoftDeletes;

    protected $table = 'point_of_sales';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'branch_id',
    ];
}
