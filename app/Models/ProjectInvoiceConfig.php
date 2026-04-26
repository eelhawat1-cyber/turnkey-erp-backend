<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectInvoiceConfig extends Model
{
    protected $fillable = [
        'project_id', 'company_id',
        'contract_value', 'variation_total',
        'retention_pct', 'retention_released', 'retention_expected',
    ];

    protected $casts = [
        'contract_value'    => 'float',
        'variation_total'   => 'float',
        'retention_pct'     => 'float',
        'retention_released'=> 'float',
        'retention_expected'=> 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
