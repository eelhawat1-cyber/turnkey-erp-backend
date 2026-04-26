<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'item_id',
        'item_name',
        'unit',
        'uom_id',
        'quantity','unit_price','discount_percent','tax_percent',
        'line_total','quantity_received','notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity'          => 'decimal:3',
            'unit_price'        => 'decimal:4',
            'discount_percent'  => 'decimal:2',
            'tax_percent'       => 'decimal:2',
            'line_total'        => 'decimal:2',
            'quantity_received' => 'decimal:3',
        ];
    }

    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function item(): BelongsTo          { return $this->belongsTo(Item::class); }
    public function uom(): BelongsTo           { return $this->belongsTo(UnitOfMeasure::class, 'uom_id'); }

    public function getDisplayNameAttribute(): string
    {
        return $this->item_name ?? $this->item?->name ?? '—';
    }
}
