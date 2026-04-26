<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockTransaction extends Model
{
    protected $fillable = [
        'company_id','item_id','warehouse_id','transaction_type',
        'reference_id','reference_type',
        'quantity','unit_cost','total_cost',
        'balance_qty','balance_cost','notes','created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity'     => 'decimal:3',
            'unit_cost'    => 'decimal:4',
            'total_cost'   => 'decimal:2',
            'balance_qty'  => 'decimal:3',
            'balance_cost' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo      { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function reference(): MorphTo  { return $this->morphTo(); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
