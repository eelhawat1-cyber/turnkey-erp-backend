<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait HasAuditLog
{
    protected static function bootHasAuditLog(): void
    {
        static::created(fn($model)  => $model->logAudit('created'));
        static::updated(fn($model)  => $model->logAudit('updated'));
        static::deleted(fn($model)  => $model->logAudit('deleted'));
    }

    protected function logAudit(string $event): void
    {
        try {
            $old = $event === 'updated' ? $this->getOriginal() : null;
            $new = $event === 'deleted' ? null : $this->getAttributes();

            AuditLog::create([
                'user_id'      => Auth::id(),
                'auditable_id'   => $this->getKey(),
                'auditable_type' => static::class,
                'event'        => $event,
                'old_values'   => $old,
                'new_values'   => $new,
                'ip_address'   => request()?->ip(),
                'user_agent'   => request()?->userAgent(),
            ]);
        } catch (\Throwable) {
            // Never break the main operation due to audit failure
        }
    }
}
