<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submittal extends Model
{
    protected $fillable = [
        'company_id', 'project_id', 'sn', 'family',
        'ref_no', 'description', 'last_status', 'submit_date',
    ];

    protected $casts = [
        'submit_date' => 'date:Y-m-d',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SubmittalRevision::class)->orderBy('sort_order')->orderBy('id');
    }

    public function auditTrails(): HasMany
    {
        return $this->hasMany(SubmittalAuditTrail::class)->orderBy('occurred_at');
    }
}
