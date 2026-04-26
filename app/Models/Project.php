<?php

namespace App\Models;

use App\Traits\GeneratesCode;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use SoftDeletes, GeneratesCode, HasAuditLog;

    public static string $codePrefix = 'PRJ';
    public static string $codeColumn = 'code';

    protected $fillable = [
        'company_id', 'code', 'name', 'name_ar', 'client_name', 'client_contact',
        'location', 'type', 'status', 'start_date', 'end_date',
        'contract_number', 'rfx_number',
        'contract_value', 'budget', 'actual_cost',
        'value_without_tax', 'value_with_tax',
        'progress', 'manager_id', 'description', 'currency',
        // Project timeline
        'sign_date', 'kickoff_date', 'tcc_date', 'tcc2_date', 'fac_date', 'pac_date',
    ];

    protected function casts(): array
    {
        return [
            'start_date'        => 'date',
            'end_date'          => 'date',
            'sign_date'         => 'date',
            'kickoff_date'      => 'date',
            'tcc_date'          => 'date',
            'tcc2_date'         => 'date',
            'fac_date'          => 'date',
            'pac_date'          => 'date',
            'contract_value'    => 'decimal:2',
            'value_without_tax' => 'decimal:2',
            'value_with_tax'    => 'decimal:2',
            'budget'            => 'decimal:2',
            'actual_cost'       => 'decimal:2',
        ];
    }

    public function company(): BelongsTo      { return $this->belongsTo(Company::class); }
    public function manager(): BelongsTo      { return $this->belongsTo(User::class, 'manager_id'); }
    public function milestones(): HasMany     { return $this->hasMany(ProjectMilestone::class); }
    public function wbsItems(): HasMany       { return $this->hasMany(WbsItem::class); }
    public function siteReports(): HasMany    { return $this->hasMany(SiteReport::class); }
    public function purchaseOrders(): HasMany { return $this->hasMany(PurchaseOrder::class); }
    public function attachments(): HasMany    { return $this->hasMany(ProjectAttachment::class); }
}
