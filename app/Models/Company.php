<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name','name_ar','commercial_register','vat_number',
        'email','phone','address','city','country','logo','currency','is_active',
    ];

    public function users(): HasMany   { return $this->hasMany(User::class); }
    public function vendors(): HasMany { return $this->hasMany(Vendor::class); }
    public function projects(): HasMany{ return $this->hasMany(Project::class); }
}
