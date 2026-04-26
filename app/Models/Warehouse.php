<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = ['company_id','name','name_ar','code','location','manager_id','is_active'];

    public function company(): BelongsTo  { return $this->belongsTo(Company::class); }
    public function manager(): BelongsTo  { return $this->belongsTo(User::class, 'manager_id'); }
    public function stocks(): HasMany     { return $this->hasMany(WarehouseStock::class); }
}
