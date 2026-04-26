<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMilestone extends Model
{
    protected $fillable = [
        'project_id','name','planned_date','actual_date',
        'status','payment_percent','notes',
    ];

    protected function casts(): array
    {
        return [
            'planned_date'    => 'date',
            'actual_date'     => 'date',
            'payment_percent' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
}
