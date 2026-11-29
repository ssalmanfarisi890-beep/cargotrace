<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Record an audit log entry for a model event.
     *
     * @param string $action Action identifier (e.g. carrier.created, shipment.updated)
     * @param Model $model The affected Eloquent model
     * @param array<string, mixed>|null $oldValues Previous attributes/state
     * @param array<string, mixed>|null $newValues New attributes/state
     * @param int|null $userId Specific user ID or default to current authenticated user
     * @return AuditLog
     */
    public function record(
        string $action,
        Model $model,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'auditable_type' => get_class($model),
            'auditable_id' => $model->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }

    /**
     * Static helper for quick audit recording.
     *
     * @param string $action
     * @param Model $model
     * @param array<string, mixed>|null $oldValues
     * @param array<string, mixed>|null $newValues
     * @param int|null $userId
     * @return AuditLog
     */
    public static function log(
        string $action,
        Model $model,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): AuditLog {
        return (new self())->record($action, $model, $oldValues, $newValues, $userId);
    }
}
