<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectInvoice extends Model
{
    protected $fillable = [
        'project_id', 'company_id', 'invoice_number',
        'milestone_id', 'value', 'tax_pct', 'total_with_tax',
        'issue_date', 'due_date', 'status',
        'collected_amount', 'notes', 'attachments',
    ];

    protected $casts = [
        'value'            => 'float',
        'tax_pct'          => 'float',
        'total_with_tax'   => 'float',
        'collected_amount' => 'float',
        'issue_date'       => 'date:Y-m-d',
        'due_date'         => 'date:Y-m-d',
        'attachments'      => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ProjectInvoiceMilestone::class, 'milestone_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ProjectInvoicePayment::class, 'invoice_id');
    }
}
