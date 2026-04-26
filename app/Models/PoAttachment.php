<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoAttachment extends Model
{
    protected $fillable = [
        'purchase_order_id','file_name','file_path',
        'file_mime','file_size','description','uploaded_by',
    ];

    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function uploader(): BelongsTo      { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function getFileUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }
}
