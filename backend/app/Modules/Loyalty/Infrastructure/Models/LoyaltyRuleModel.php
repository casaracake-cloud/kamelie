<?php

namespace App\Modules\Loyalty\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyRuleModel extends Model
{
    protected $table = 'loyalty_rules';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'program_id', 'name', 'type', 'target_id', 'multiplier', 'bonus_points', 'min_amount', 'starts_at', 'ends_at', 'priority', 'is_active'];
    protected $casts = ['is_active' => 'boolean', 'starts_at' => 'date', 'ends_at' => 'date'];
}
