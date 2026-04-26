<?php
namespace App\Models;

use App\Traits\GeneratesCode;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use SoftDeletes, GeneratesCode, HasAuditLog;

    public static string $codePrefix = 'PO';
    public static string $codeColumn = 'po_number';

    protected $fillable = [
        'company_id','po_number','po_reference','rfq_id','rfq_reference',
        'vendor_id','project_id','warehouse_id',
        'requested_by','approved_by','approved_at',
        'po_date','expected_date',
        'currency','exchange_rate','delivery_terms',
        'subtotal','tax_amount','discount_amount','total_amount',
        'status','notes',
    ];

    protected function casts(): array
    {
        return [
            'po_date'         => 'date',
            'expected_date'   => 'date',
            'approved_at'     => 'datetime',
            'subtotal'        => 'decimal:2',
            'tax_amount'      => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount'    => 'decimal:2',
            'exchange_rate'   => 'decimal:4',
        ];
    }

    public function company(): BelongsTo        { return $this->belongsTo(Company::class); }
    public function vendor(): BelongsTo         { return $this->belongsTo(Vendor::class); }
    public function project(): BelongsTo        { return $this->belongsTo(Project::class); }
    public function warehouse(): BelongsTo      { return $this->belongsTo(Warehouse::class); }
    public function rfq(): BelongsTo            { return $this->belongsTo(Rfq::class); }
    public function requestedBy(): BelongsTo    { return $this->belongsTo(User::class, 'requested_by'); }
    public function approvedBy(): BelongsTo     { return $this->belongsTo(User::class, 'approved_by'); }
    public function items(): HasMany            { return $this->hasMany(PurchaseOrderItem::class); }
    public function approvals(): HasMany        { return $this->hasMany(PurchaseOrderApproval::class); }
    public function goodsReceipts(): HasMany    { return $this->hasMany(GoodsReceipt::class); }
    public function paymentSchedules(): HasMany { return $this->hasMany(PoPaymentSchedule::class)->orderBy('installment_number'); }
    public function attachments(): HasMany      { return $this->hasMany(PoAttachment::class); }
}
