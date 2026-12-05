<?php

namespace App\Core\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Writes created / updated / deleted / restored events to audit_logs with
 * before and after values. Query-builder mass updates bypass model events,
 * so audited models must be changed through models or services.
 *
 * @mixin Model
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => app(AuditLogger::class)->modelEvent('created', $model));
        static::updated(fn (Model $model) => app(AuditLogger::class)->modelEvent('updated', $model));
        static::deleted(fn (Model $model) => app(AuditLogger::class)->modelEvent('deleted', $model));

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(fn (Model $model) => app(AuditLogger::class)->modelEvent('restored', $model));
        }
    }

    /**
     * Attributes that are not worth recording (noise) for this model.
     *
     * @return list<string>
     */
    protected function auditExcluded(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return array_merge(['created_at', 'updated_at', 'created_by', 'updated_by'], $this->auditExcluded());
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('id');
    }
}
