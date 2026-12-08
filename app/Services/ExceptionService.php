<?php

namespace App\Services;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        protected AuditLogService $auditLogService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Mencatat insiden kendala kargo baru (shipment exception) dengan status awal OPEN.
     * Mempertahankan ETA saat ini tetap utuh tanpa pergeseran otomatis demi konsistensi kalkulasi Fase 5.
     *
     * @param Shipment $shipment
     * @param array<string, mixed> $data
     * @param User $actor
     * @return ShipmentException
     */
    public function createException(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $exceptionType = $data['exception_type'] instanceof ExceptionType
                ? $data['exception_type']
                : ExceptionType::from($data['exception_type']);

            $severity = $data['severity'] instanceof DelaySeverity
                ? $data['severity']
                : DelaySeverity::from($data['severity']);

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $exceptionType,
                'severity' => $severity,
                'description' => trim((string) $data['description']),
                'status' => ExceptionStatus::OPEN,
                'created_by' => $actor->id,
                'resolved_by' => null,
                'resolved_at' => null,
            ]);

            $this->auditLogService->record(
                'exception.created',
                $exception,
                null,
                [
                    'shipment_id' => $exception->shipment_id,
                    'tracking_number' => $shipment->tracking_number,
                    'exception_type' => $exception->exception_type->value,
                    'severity' => $exception->severity->value,
                    'status' => $exception->status->value,
                    'description' => $exception->description,
                ],
                $actor->id
            );

            // Picu pengiriman notifikasi pelaporan kendala kargo
            $this->notificationService->notifyExceptionLogged($shipment, $exception);

            return $exception;
        });
    }

    /**
     * Memajukan status siklus kendala kargo dan menambahkan catatan operasional.
     * Menerapkan transisi status yang ketat (OPEN -> INVESTIGATING -> RESOLVED).
     *
     * @param ShipmentException $exception
     * @param ExceptionStatus $newStatus
     * @param string|null $notes
     * @param User $actor
     * @return ShipmentException
     *
     * @throws ValidationException
     */
    public function updateStatus(
        ShipmentException $exception,
        ExceptionStatus $newStatus,
        ?string $notes,
        User $actor
    ): ShipmentException {
        if (! $exception->status->canTransitionTo($newStatus)) {
            $allowed = array_map(fn (ExceptionStatus $s) => $s->label(), $exception->status->allowedTransitions());
            $allowedList = ! empty($allowed) ? implode(', ', $allowed) : 'None (Terminal state)';

            throw ValidationException::withMessages([
                'status' => [
                    "Invalid exception status transition from '{$exception->status->label()}' to '{$newStatus->label()}'. Allowed next transitions: {$allowedList}."
                ],
            ]);
        }

        return DB::transaction(function () use ($exception, $newStatus, $notes, $actor) {
            $oldStatus = $exception->status;
            $oldDescription = $exception->description;

            // Tambahkan catatan penyelesaian / catatan operasional terstruktur ke dalam deskripsi
            if (! empty($notes) && trim($notes) !== '') {
                $timestampStr = now()->format('Y-m-d H:i');
                $statusLabel = $newStatus->label();
                $noteFormatted = "\n\n[{$statusLabel} on {$timestampStr} by {$actor->name}]: " . trim($notes);
                $exception->description .= $noteFormatted;
            }

            $exception->status = $newStatus;

            $action = 'exception.status_updated';
            if ($newStatus === ExceptionStatus::RESOLVED) {
                $exception->resolved_by = $actor->id;
                $exception->resolved_at = now();
                $action = 'exception.resolved';
            }

            $exception->save();

            $this->auditLogService->record(
                $action,
                $exception,
                [
                    'status' => $oldStatus->value,
                    'description' => $oldDescription,
                ],
                [
                    'status' => $exception->status->value,
                    'description' => $exception->description,
                    'resolved_by' => $exception->resolved_by,
                    'resolved_at' => $exception->resolved_at?->toIso8601String(),
                    'notes' => $notes ? trim($notes) : null,
                ],
                $actor->id
            );

            // Picu notifikasi saat kendala kargo berhasil diselesaikan (RESOLVED)
            if ($newStatus === ExceptionStatus::RESOLVED) {
                $this->notificationService->notifyExceptionResolved($exception->shipment, $exception, $actor);
            }

            return $exception;
        });
    }
}
