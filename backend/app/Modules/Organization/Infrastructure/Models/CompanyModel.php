<?php

namespace App\Modules\Organization\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyModel extends Model
{
    use SoftDeletes;

    protected $table = 'companies';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'tax_identifier',
        'status',
        'suspended_at',
    ];

    protected $casts = [
        'suspended_at' => 'datetime',
    ];
}
