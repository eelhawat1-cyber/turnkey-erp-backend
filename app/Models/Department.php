<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = ['company_id','name','name_ar','code','manager_id'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'manager_id'); }
    public function users(): HasMany     { return $this->hasMany(User::class); }
}
