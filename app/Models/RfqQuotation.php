<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RfqQuotation extends Model
{
    protected $fillable = [
        'rfq_id','rfq_vendor_id','vendor_id','quotation_reference',
        'quotation_date','validity_date','payment_terms','delivery_terms',
        'delivery_days','subtotal','tax_amount','total_amount',
        'discount_percent','notes','is_awarded',
    ];

    protected function casts(): array
    {
        return [
            'quotation_date'   => 'date',
            'validity_date'    => 'date',
            'subtotal'         => 'decimal:2',
            'tax_amount'       => 'decimal:2',
            'total_amount'     => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'is_awarded'       => 'boolean',
        ];
    }

    public function rfq(): BelongsTo          { return $this->belongsTo(Rfq::class); }
    public function rfqVendor(): BelongsTo    { return $this->belongsTo(RfqVendor::class); }
    public function vendor(): BelongsTo       { return $this->belongsTo(Vendor::class); }
    public function items(): HasMany          { return $this->hasMany(RfqQuotationItem::class); }
}
