<?php

namespace App\Models;

use App\Traits\GeneratesCode;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rfq extends Model
{
    use SoftDeletes, GeneratesCode, HasAuditLog;

    public static string $codePrefix = 'RFQ';
    public static string $codeColumn = 'rfq_number';

    protected $fillable = [
        'company_id', 'rfq_number', 'project_id', 'vendor_id',
        'po_reference', 'created_by',
        'issue_date', 'deadline', 'currency', 'terms', 'notes', 'status',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'deadline'   => 'date',
        ];
    }

    public function project(): BelongsTo    { return $this->belongsTo(Project::class); }
    public function vendor(): BelongsTo     { return $this->belongsTo(Vendor::class); }
    public function createdBy(): BelongsTo  { return $this->belongsTo(User::class, 'created_by'); }
    public function items(): HasMany        { return $this->hasMany(RfqItem::class); }
    public function vendors(): HasMany      { return $this->hasMany(RfqVendor::class); }
    public function quotations(): HasMany   { return $this->hasMany(RfqQuotation::class); }
    public function attachments(): HasMany  { return $this->hasMany(RfqAttachment::class); }
}
