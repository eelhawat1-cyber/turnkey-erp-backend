<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RfqQuotationItem extends Model
{
    protected $fillable = [
        'rfq_quotation_id','rfq_item_id','item_id',
        'unit_price','quantity','discount_percent','tax_percent','line_total','notes',
    ];

    protected function casts(): array
    {
        return [
            'unit_price'       => 'decimal:4',
            'quantity'         => 'decimal:3',
            'discount_percent' => 'decimal:2',
            'tax_percent'      => 'decimal:2',
            'line_total'       => 'decimal:2',
        ];
    }

    public function quotation(): BelongsTo { return $this->belongsTo(RfqQuotation::class, 'rfq_quotation_id'); }
    public function rfqItem(): BelongsTo   { return $this->belongsTo(RfqItem::class); }
    public function item(): BelongsTo      { return $this->belongsTo(Item::class); }
}
