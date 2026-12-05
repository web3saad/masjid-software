<?php

namespace App\Core\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    /** Attribute names whose values are never written to the audit log. */
    private const MASKED = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    public function modelEvent(string $event, Model $model): void
    {
        $excluded = method_exists($model, 'auditExcludedAttributes')
            ? $model->auditExcludedAttributes()
            : ['created_at', 'updated_at'];

        $old = null;
        $new = null;

        if ($event === 'updated') {
            $changes = Arr::except($model->getChanges(), $excluded);

            if ($changes === []) {
                return;
            }

            $new = $changes;
            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getRawOriginal($key);
            }
        } elseif ($event === 'created' || $event === 'restored') {
            $new = Arr::except($model->getAttributes(), $excluded);
        } else {
            $old = Arr::except($model->getAttributes(), $excluded);
        }

        $this->record($event, $model, $this->mask($old), $this->mask($new));
    }

    /**
     * Record any auditable event (approvals, password resets, exports, permission changes…).
     */
    public function record(string $event, ?Model $subject = null, ?array $old = null, ?array $new = null, ?string $reason = null): AuditLog
    {
        $inHttp = ! app()->runningInConsole() || app()->runningUnitTests();
        $request = $inHttp ? request() : null;

        return AuditLog::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason === null ? null : Str::limit($reason, 495),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'url' => $request ? Str::limit($request->fullUrl(), 495, '') : null,
        ]);
    }

    private function mask(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach (self::MASKED as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '********';
            }
        }

        return $values;
    }
}
