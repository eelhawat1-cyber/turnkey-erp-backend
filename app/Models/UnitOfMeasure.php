<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitOfMeasure extends Model
{
    protected $table = 'units_of_measure';

    protected $fillable = ['company_id','name','name_ar','symbol','is_active'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
