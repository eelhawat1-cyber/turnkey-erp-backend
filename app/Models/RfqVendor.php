<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RfqVendor extends Model
{
    protected $fillable = [
        'rfq_id','vendor_id','status','sent_at','quoted_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at'   => 'datetime',
            'quoted_at' => 'datetime',
        ];
    }

    public function rfq(): BelongsTo        { return $this->belongsTo(Rfq::class); }
    public function vendor(): BelongsTo     { return $this->belongsTo(Vendor::class); }
    public function quotation(): HasOne     { return $this->hasOne(RfqQuotation::class, 'rfq_vendor_id'); }
}
