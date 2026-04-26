<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmittalRevision extends Model
{
    protected $fillable = [
        'submittal_id', 'rev_number', 'send_date',
        'reply_date', 'reply_status', 'notes', 'sort_order',
    ];

    protected $casts = [
        'send_date'  => 'date:Y-m-d',
        'reply_date' => 'date:Y-m-d',
    ];

    public function submittal(): BelongsTo
    {
        return $this->belongsTo(Submittal::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SubmittalAttachment::class, 'revision_id');
    }

    public function sendAttachments(): HasMany
    {
        return $this->hasMany(SubmittalAttachment::class, 'revision_id')->where('attachment_type', 'send');
    }

    public function replyAttachments(): HasMany
    {
        return $this->hasMany(SubmittalAttachment::class, 'revision_id')->where('attachment_type', 'reply');
    }
}
