<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SubmittalAttachment extends Model
{
    protected $fillable = [
        'revision_id', 'attachment_type', 'document_name',
        'file_name', 'file_path', 'file_mime', 'file_size',
    ];

    protected $appends = ['file_url'];

    public function revision(): BelongsTo
    {
        return $this->belongsTo(SubmittalRevision::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }
}
