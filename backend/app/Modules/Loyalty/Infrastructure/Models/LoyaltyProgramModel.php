<?php

namespace App\Modules\Loyalty\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyProgramModel extends Model
{
    protected $table = 'loyalty_programs';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'name', 'default_points_per_dollar', 'redemption_rate', 'tiers', 'is_active'];
    protected $casts = ['tiers' => 'array', 'is_active' => 'boolean'];

    public function accounts() { return $this->hasMany(LoyaltyAccountModel::class, 'program_id'); }
    public function rules() { return $this->hasMany(LoyaltyRuleModel::class, 'program_id'); }
}
