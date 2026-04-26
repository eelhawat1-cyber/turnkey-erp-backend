<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorDocument extends Model
{
    protected $fillable = [
        'vendor_id','document_name','document_type',
        'file_name','file_path','file_mime','file_size',
        'uploaded_by','notes',
    ];

    protected $appends = ['file_url'];

    public function vendor(): BelongsTo   { return $this->belongsTo(Vendor::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function getFileUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }
}
