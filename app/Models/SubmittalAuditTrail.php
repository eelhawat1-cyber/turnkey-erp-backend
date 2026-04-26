<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmittalAuditTrail extends Model
{
    public $timestamps = false;

    protected $fillable = ['submittal_id', 'action', 'by_name', 'occurred_at'];

    protected $casts = ['occurred_at' => 'datetime'];

    public function submittal(): BelongsTo
    {
        return $this->belongsTo(Submittal::class);
    }
}
