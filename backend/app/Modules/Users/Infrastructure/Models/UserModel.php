<?php

namespace App\Modules\Users\Infrastructure\Models;

use App\Modules\Authorization\Infrastructure\Models\RoleModel;
use App\Modules\Identity\Infrastructure\Models\IdentityModel;
use App\Modules\Organization\Infrastructure\Models\CompanyModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserModel extends Model
{
    use SoftDeletes;

    protected $table = 'users';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'identity_id',
        'company_id',
        'role_id',
        'first_name',
        'last_name',
        'status',
    ];

    public function identity(): BelongsTo
    {
        return $this->belongsTo(IdentityModel::class, 'identity_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyModel::class, 'company_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(RoleModel::class, 'role_id');
    }
}
