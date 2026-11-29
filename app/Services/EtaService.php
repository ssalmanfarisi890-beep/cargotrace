<?php

namespace App\Services;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EtaService
{
    public function __construct(
        protected AuditLogService $auditLogService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Evaluate delay metrics for a shipment against its expected arrival milestone.
     * Uses Carbon with application timezone for consistent deterministic calculations.
     *
     * @param Shipment $shipment
     * @return bool True if delayed, false otherwise
     */
    public function evaluateDelay(Shipment $shipment): bool
    {
        $timezone = config('app.timezone', 'UTC');

        // Fallback: if current_eta is null, initialize with expected_arrival
        if (! $shipment->current_eta && $shipment->expected_arrival) {
            $shipment->current_eta = $shipment->expected_arrival->copy();
        }

        if (! $shipment->current_eta || ! $shipment->expected_arrival) {
            $shipment->is_delayed = false;
            $shipment->delay_hours = 0;
            $shipment->delay_severity = DelaySeverity::NONE;
            return false;
        }

        $expectedArrival = $shipment->expected_arrival->copy()->setTimezone($timezone);
        $currentEta = $shipment->current_eta->copy()->setTimezone($timezone);

        if ($currentEta->lte($expectedArrival)) {
            $shipment->is_delayed = false;
            $shipment->delay_hours = 0;
            $shipment->delay_severity = DelaySeverity::NONE;

            return false;
        }

        // Current ETA exceeds expected arrival -> compute delay duration
        $diffMinutes = $expectedArrival->diffInMinutes($currentEta, false);
        $delayHours = (int) max(1, ceil($diffMinutes / 60));

        $lowMax = (int) config('cargotrace.delay_thresholds.low_max_hours', 6);
        $mediumMax = (int) config('cargotrace.delay_thresholds.medium_max_hours', 24);

        $severity = match (true) {
            $delayHours <= $lowMax => DelaySeverity::LOW,
            $delayHours <= $mediumMax => DelaySeverity::MEDIUM,
            default => DelaySeverity::HIGH,
        };

        $shipment->is_delayed = true;
        $shipment->delay_hours = $delayHours;
        $shipment->delay_severity = $severity;

        return true;
    }

    /**
     * Manually update a shipment's estimated arrival (ETA) with audit logging.
     * Rejects updates on DELIVERED shipments to maintain lifecycle integrity.
     *
     * @param Shipment $shipment
     * @param Carbon $newEta
     * @param string|null $reason
     * @param User $actor
     * @return Shipment
     *
     * @throws ValidationException
     */
    public function updateEta(Shipment $shipment, Carbon $newEta, ?string $reason, User $actor): Shipment
    {
        if ($shipment->current_status === ShipmentStatus::DELIVERED) {
            throw ValidationException::withMessages([
                'current_eta' => ['Cannot update estimated arrival for a delivered shipment.'],
            ]);
        }

        return DB::transaction(function () use ($shipment, $newEta, $reason, $actor) {
            $oldEta = $shipment->current_eta?->copy();
            $oldIsDelayed = $shipment->is_delayed;
            $oldDelayHours = $shipment->delay_hours;
            $oldSeverity = $shipment->delay_severity;

            $shipment->current_eta = $newEta;
            $this->evaluateDelay($shipment);
            $shipment->save();

            // Notify if shipment transitioned into delay or severity increased
            if ($shipment->is_delayed && (! $oldIsDelayed || $shipment->delay_severity->value !== $oldSeverity?->value)) {
                $this->notificationService->notifyDelayDetected($shipment);
            }

            // Record to audit logs
            $this->auditLogService->record(
                'shipment.eta_updated',
                $shipment,
                [
                    'current_eta' => $oldEta ? $oldEta->toIso8601String() : null,
                    'is_delayed' => $oldIsDelayed,
                    'delay_hours' => $oldDelayHours,
                    'delay_severity' => $oldSeverity ? $oldSeverity->value : null,
                ],
                [
                    'current_eta' => $shipment->current_eta->toIso8601String(),
                    'is_delayed' => $shipment->is_delayed,
                    'delay_hours' => $shipment->delay_hours,
                    'delay_severity' => $shipment->delay_severity->value,
                    'reason' => $reason ? trim($reason) : null,
                ],
                $actor->id
            );

            return $shipment;
        });
    }

    /**
     * Synchronize and advance shipment ETA and delay metrics following a tracking event.
     *
     * @param Shipment $shipment
     * @param TrackingEvent $event
     * @param Carbon|null $requestedEta
     * @return Shipment
     */
    public function syncFromTrackingEvent(Shipment $shipment, TrackingEvent $event, ?Carbon $requestedEta = null): Shipment
    {
        $timezone = config('app.timezone', 'UTC');
        $oldIsDelayed = $shipment->is_delayed;
        $oldSeverity = $shipment->delay_severity;

        if ($requestedEta !== null) {
            // Operator explicitly supplied a newly evaluated ETA
            $shipment->current_eta = $requestedEta->copy()->setTimezone($timezone);
        } elseif ($event->status === ShipmentStatus::DELIVERED) {
            // Delivered shipment: compare final arrival timestamp against expected arrival
            $shipment->current_eta = $event->event_timestamp->copy()->setTimezone($timezone);
        } elseif ($event->status !== ShipmentStatus::DELIVERED) {
            // Active transit: check if checkpoint passed current ETA
            $currentEta = $shipment->current_eta ?? $shipment->expected_arrival;

            if ($currentEta && $event->event_timestamp->gt($currentEta)) {
                $bufferHours = (int) config('cargotrace.default_transit_buffer_hours', 12);
                $shipment->current_eta = $event->event_timestamp->copy()->addHours($bufferHours)->setTimezone($timezone);
            }
        }

        $this->evaluateDelay($shipment);
        $shipment->save();

        // Notify if shipment transitioned into delay or severity increased
        if ($shipment->is_delayed && (! $oldIsDelayed || $shipment->delay_severity->value !== $oldSeverity?->value)) {
            $this->notificationService->notifyDelayDetected($shipment);
        }

        return $shipment;
    }
}
