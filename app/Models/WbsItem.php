<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WbsItem extends Model
{
    protected $fillable = [
        'project_id','parent_id','code','name','description',
        'budgeted_hours','actual_hours','budgeted_cost','actual_cost','progress',
    ];

    public function project(): BelongsTo  { return $this->belongsTo(Project::class); }
    public function parent(): BelongsTo   { return $this->belongsTo(WbsItem::class, 'parent_id'); }
    public function children(): HasMany   { return $this->hasMany(WbsItem::class, 'parent_id'); }
}
