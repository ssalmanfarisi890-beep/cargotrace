<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Mencatat entri log audit untuk suatu peristiwa/aksi pada model.
     *
     * @param string $action Pengenal aksi (contoh: carrier.created, shipment.updated)
     * @param Model $model Model Eloquent yang dipengaruhi
     * @param array<string, mixed>|null $oldValues Nilai atribut sebelum perubahan
     * @param array<string, mixed>|null $newValues Nilai atribut setelah perubahan
     * @param int|null $userId ID pengguna atau bawaan ke pengguna yang sedang login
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
     * Helper statis untuk pencatatan log audit secara ringkas.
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
