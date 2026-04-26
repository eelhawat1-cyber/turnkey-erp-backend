<?php

namespace App\Models;

use App\Traits\GeneratesCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use SoftDeletes, GeneratesCode;

    public static string $codePrefix = 'ITM';
    public static string $codeColumn = 'code';

    protected $fillable = [
        'company_id','category_id','uom_id','code','name','name_ar',
        'brand','model','description','barcode','type',
        'standard_cost','reorder_point','reorder_qty','is_active',
    ];

    protected function casts(): array
    {
        return [
            'standard_cost' => 'decimal:4',
            'reorder_point' => 'decimal:3',
            'reorder_qty'   => 'decimal:3',
            'is_active'     => 'boolean',
        ];
    }

    public function company(): BelongsTo   { return $this->belongsTo(Company::class); }
    public function category(): BelongsTo  { return $this->belongsTo(ItemCategory::class, 'category_id'); }
    public function uom(): BelongsTo       { return $this->belongsTo(UnitOfMeasure::class, 'uom_id'); }
    public function stocks(): HasMany      { return $this->hasMany(WarehouseStock::class); }
    public function transactions(): HasMany{ return $this->hasMany(StockTransaction::class); }
}
