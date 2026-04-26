<?php

namespace App\Models;

use App\Traits\GeneratesCode;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialRequest extends Model
{
    use SoftDeletes, GeneratesCode, HasAuditLog;

    public static string $codePrefix = 'MR';
    public static string $codeColumn = 'mr_number';

    protected $fillable = [
        'company_id',
        'mr_number',
        'project_id',
        'warehouse_id',
        'requested_by',
        'required_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'required_date' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialRequestItem::class);
    }
}
