<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        protected AuditLogService $auditLogService,
        protected EtaService $etaService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Mencatat checkpoint pelacakan baru pada siklus perjalanan kargo.
     * Menerapkan aturan transisi yang ketat dan integritas kronologis dalam transaksi database.
     *
     * @param Shipment $shipment
     * @param array<string, mixed> $data
     * @param User $actor
     * @return TrackingEvent
     *
     * @throws ValidationException
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            // 1. Tentukan dan validasi status baru
            $newStatus = $data['status'] instanceof ShipmentStatus
                ? $data['status']
                : ShipmentStatus::from($data['status']);

            if (! $shipment->current_status->canTransitionTo($newStatus)) {
                $allowed = array_map(fn (ShipmentStatus $s) => $s->label(), $shipment->current_status->allowedTransitions());
                $allowedList = ! empty($allowed) ? implode(', ', $allowed) : 'None (Terminal state)';

                throw ValidationException::withMessages([
                    'status' => [
                        "Invalid status transition from '{$shipment->current_status->label()}' to '{$newStatus->label()}'. Allowed transitions: {$allowedList}."
                    ],
                ]);
            }

            // 2. Validasi urutan waktu kronologis terhadap checkpoint terbaru sebelumnya
            $eventTimestamp = Carbon::parse($data['event_timestamp']);
            $latestEvent = $shipment->trackingEvents()
                ->orderBy('event_timestamp', 'desc')
                ->orderBy('id', 'desc')
                ->first();

            if ($latestEvent && $eventTimestamp->lt($latestEvent->event_timestamp)) {
                throw ValidationException::withMessages([
                    'event_timestamp' => [
                        "Event timestamp ({$eventTimestamp->format('Y-m-d H:i')}) cannot be earlier than the latest logged checkpoint ({$latestEvent->event_timestamp->format('Y-m-d H:i')})."
                    ],
                ]);
            }

            // 3. Dapatkan metadata lokasi dan koordinat geografis
            $locationId = ! empty($data['location_id']) ? (int) $data['location_id'] : null;
            $locationName = $data['location_name'] ?? null;
            $latitude = $data['latitude'] ?? null;
            $longitude = $data['longitude'] ?? null;

            if ($locationId) {
                $location = Location::findOrFail($locationId);
                $locationName = $location->name;
                $latitude = $location->latitude;
                $longitude = $location->longitude;
            }

            // 4. Simpan catatan checkpoint pelacakan permanen yang baru
            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $locationId,
                'status' => $newStatus,
                'location_name' => $locationName ?? 'Operational Facility',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => trim((string) $data['description']),
                'event_timestamp' => $eventTimestamp,
                'created_by' => $actor->id,
            ]);

            // 5. Perbarui status kargo saat ini jika terjadi transisi status
            $oldStatus = $shipment->current_status;
            if ($oldStatus !== $newStatus) {
                $shipment->current_status = $newStatus;
                $shipment->save();

                $this->auditLogService->record(
                    'shipment.status_updated',
                    $shipment,
                    ['current_status' => $oldStatus->value],
                    ['current_status' => $newStatus->value],
                    $actor->id
                );

                // Picu pengiriman notifikasi perubahan status kargo
                $this->notificationService->notifyStatusChanged($shipment, $newStatus, $event->location_name);
            }

            // 6. Catat penambahan checkpoint pelacakan ke log audit
            $this->auditLogService->record(
                'tracking_event.created',
                $event,
                null,
                [
                    'shipment_id' => $event->shipment_id,
                    'status' => $event->status->value,
                    'location_name' => $event->location_name,
                    'latitude' => $event->latitude,
                    'longitude' => $event->longitude,
                    'description' => $event->description,
                    'event_timestamp' => $event->event_timestamp->toIso8601String(),
                ],
                $actor->id
            );

            // 7. Sinkronkan estimasi tiba (ETA) dan evaluasi metrik keterlambatan
            $requestedEta = ! empty($data['new_eta']) ? Carbon::parse($data['new_eta']) : null;
            $this->etaService->syncFromTrackingEvent($shipment, $event, $requestedEta);

            return $event;
        });
    }

    /**
     * Memperbarui deskripsi pada catatan checkpoint pelacakan yang sudah ada.
     * Mempertahankan riwayat audit permanen, stempel waktu, dan koordinat seraya mencatat log perubahan.
     *
     * @param TrackingEvent $event
     * @param string $newDescription
     * @param User $actor
     * @return TrackingEvent
     */
    public function updateDescription(TrackingEvent $event, string $newDescription, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($event, $newDescription, $actor) {
            $oldDescription = $event->description;
            $newDescription = trim($newDescription);

            $event->description = $newDescription;
            $event->save();

            $this->auditLogService->record(
                'tracking_event.updated',
                $event,
                ['description' => $oldDescription],
                ['description' => $newDescription],
                $actor->id
            );

            return $event;
        });
    }
}
