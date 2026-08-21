<?php

namespace App\Modules\Customers\Infrastructure\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerModel extends Authenticatable
{
    use SoftDeletes;
    protected $table = 'customers';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'id', 'company_id', 'code', 'name', 'tax_id',
        'email', 'phone', 'address', 'type',
        'status', 'created_by', 'updated_by', 'deleted_by', 'password'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function profile()
    {
        return $this->hasOne(\App\Modules\CustomerRelationship\Infrastructure\Models\CustomerProfileModel::class ?? null, 'customer_id');
    }

    public function importantDates()
    {
        return $this->hasManyThrough(
            \Illuminate\Database\Eloquent\Model::class,
            \Illuminate\Database\Eloquent\Model::class,
        );
    }

    public function loyaltyAccount()
    {
        return $this->hasOne(\App\Modules\Customers\Infrastructure\Models\LoyaltyAccountModel::class, 'customer_id');
    }
}
