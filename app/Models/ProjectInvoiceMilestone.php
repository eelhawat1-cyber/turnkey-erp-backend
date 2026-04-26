<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectInvoiceMilestone extends Model
{
    protected $fillable = [
        'project_id', 'company_id', 'name',
        'percentage', 'expected_value',
        'planned_date', 'actual_date', 'collection_date',
        'status', 'linked_invoice_id',
    ];

    protected $casts = [
        'percentage'     => 'float',
        'expected_value' => 'float',
        'planned_date'   => 'date:Y-m-d',
        'actual_date'    => 'date:Y-m-d',
        'collection_date'=> 'date:Y-m-d',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(ProjectInvoice::class, 'milestone_id');
    }
}
