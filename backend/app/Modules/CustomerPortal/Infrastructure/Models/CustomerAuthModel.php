<?php

namespace App\Modules\CustomerPortal\Infrastructure\Models;

use App\Modules\Customers\Infrastructure\Models\CustomerModel;
use Illuminate\Foundation\Auth\User as Authenticatable;

class CustomerAuthModel extends Authenticatable
{
    protected $table = 'customer_auth';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['id', 'customer_id', 'company_id', 'email', 'password_hash', 'phone', 'birthday', 'avatar_url', 'email_verified_at'];
    protected $hidden = ['password_hash', 'remember_token'];
    protected $casts = ['birthday' => 'date', 'email_verified_at' => 'datetime'];

    public function getAuthPasswordName() { return 'password_hash'; }

    public function customer() { return $this->belongsTo(CustomerModel::class, 'customer_id'); }
}
