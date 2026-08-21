<?php

namespace App\Modules\Identity\Infrastructure\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;

class IdentityModel extends Authenticatable
{
    use Notifiable;

    protected $table = 'identities';
    
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'email',
        'password_hash',
        'email_verified_at',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    public function user(): HasOne
    {
        return $this->hasOne(\App\Modules\Users\Infrastructure\Models\UserModel::class, 'identity_id')
            ->where('status', 'active');
    }

    public function hasPermission(string $permission): bool
    {
        $user = $this->user()->with('role.permissions')->first();

        return $user !== null
            && $user->role !== null
            && $user->role->permissions->contains('key', $permission);
    }
}
