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
     * Record a new tracking checkpoint event on the shipment lifecycle.
     * Enforces strict transition rules and chronological integrity in a database transaction.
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
            // 1. Resolve and validate new status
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

            // 2. Validate chronological ordering against the most recent event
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

            // 3. Resolve location metadata & geo-coordinates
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

            // 4. Persist new immutable tracking event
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

            // 5. Update shipment current status if status has transitioned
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

                // Trigger status transition notification
                $this->notificationService->notifyStatusChanged($shipment, $newStatus, $event->location_name);
            }

            // 6. Record tracking event creation in audit logs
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

            // 7. Synchronize ETA & evaluate delay metrics
            $requestedEta = ! empty($data['new_eta']) ? Carbon::parse($data['new_eta']) : null;
            $this->etaService->syncFromTrackingEvent($shipment, $event, $requestedEta);

            return $event;
        });
    }

    /**
     * Update description of an existing tracking event.
     * Preserves immutable audit history, timestamps, and geolocation while logging the update.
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
