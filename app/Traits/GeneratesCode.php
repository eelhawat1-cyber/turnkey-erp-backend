<?php

namespace App\Traits;

trait GeneratesCode
{
    /**
     * Generate a sequential code like PO-2025-0001
     * Model must define: $codePrefix (string) and $codeColumn (string, default 'code')
     */
    public static function generateCode(): string
    {
        $prefix = static::$codePrefix ?? 'DOC';
        $column = static::$codeColumn ?? 'code';
        $year   = now()->year;

        $last = static::whereYear('created_at', $year)
            ->orderByDesc($column)
            ->lockForUpdate()
            ->first();

        $seq = 1;
        if ($last) {
            // Extract number from e.g. "PO-2025-0042"
            $parts = explode('-', $last->{$column});
            $seq   = (int) end($parts) + 1;
        }

        return sprintf('%s-%d-%04d', $prefix, $year, $seq);
    }

    protected static function bootGeneratesCode(): void
    {
        static::creating(function ($model) {
            $column = static::$codeColumn ?? 'code';
            if (empty($model->{$column})) {
                $model->{$column} = static::generateCode();
            }
        });
    }
}
