<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectAttachment extends Model
{
    protected $fillable = [
        'project_id', 'company_id', 'uploaded_by',
        'document_name', 'document_type',
        'file_name', 'file_path', 'file_mime', 'file_size',
        'notes',
    ];

    protected $appends = ['file_url'];

    public function getFileUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }

    public function project(): BelongsTo   { return $this->belongsTo(Project::class); }
    public function uploader(): BelongsTo  { return $this->belongsTo(User::class, 'uploaded_by'); }
}
