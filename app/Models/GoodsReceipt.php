<?php

namespace App\Models;

use App\Traits\GeneratesCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceipt extends Model
{
    use GeneratesCode;

    public static string $codePrefix = 'GRN';
    public static string $codeColumn = 'grn_number';

    protected $fillable = [
        'company_id','grn_number','purchase_order_id','warehouse_id',
        'received_by','receipt_date','delivery_note_number',
        'vehicle_number','status','notes',
    ];

    protected function casts(): array
    {
        return ['receipt_date' => 'date'];
    }

    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function warehouse(): BelongsTo     { return $this->belongsTo(Warehouse::class); }
    public function receivedBy(): BelongsTo    { return $this->belongsTo(User::class, 'received_by'); }
    public function items(): HasMany           { return $this->hasMany(GoodsReceiptItem::class); }
}
