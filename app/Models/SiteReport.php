<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteReport extends Model
{
    protected $fillable = [
        'project_id','reported_by','report_date','weather',
        'workers_count','work_done','issues','next_day_plan','photos',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'photos'      => 'array',
        ];
    }

    public function project(): BelongsTo    { return $this->belongsTo(Project::class); }
    public function reportedBy(): BelongsTo { return $this->belongsTo(User::class, 'reported_by'); }
}
