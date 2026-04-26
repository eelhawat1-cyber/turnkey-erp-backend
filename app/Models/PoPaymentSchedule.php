<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoPaymentSchedule extends Model
{
    protected $fillable = [
        'purchase_order_id','installment_number',
        'percentage','amount','due_date',
        'status','attachment_path','attachment_name',
        'paid_at','paid_by','notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date'   => 'date',
            'paid_at'    => 'datetime',
            'percentage' => 'decimal:2',
            'amount'     => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function paidBy(): BelongsTo        { return $this->belongsTo(User::class, 'paid_by'); }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? asset('storage/' . $this->attachment_path) : null;
    }

    public function autoUpdateStatus(): void
    {
        if ($this->status === 'paid') return;
        if ($this->due_date && now()->isAfter($this->due_date)) {
            $this->update(['status' => 'overdue']);
        }
    }
}
