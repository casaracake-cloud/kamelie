<?php

namespace App\Modules\Suppliers\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierModel extends Model
{
    use SoftDeletes;
    protected $table = 'suppliers';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'code', 'name', 'tax_id', 'status', 'created_by', 'updated_by', 'deleted_by'];

    // Reserved for future extensions
    // public function sales() { ... }
    // public function invoices() { ... }
    // public function purchases() { ... }
}
