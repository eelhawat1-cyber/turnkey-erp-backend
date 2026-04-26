<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseStock extends Model
{
    protected $fillable = ['company_id','item_id','warehouse_id','quantity','avg_cost','reorder_point'];

    protected function casts(): array
    {
        return [
            'quantity'      => 'decimal:3',
            'avg_cost'      => 'decimal:4',
            'reorder_point' => 'decimal:3',
        ];
    }

    public function item(): BelongsTo      { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
}
