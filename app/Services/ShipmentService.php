<?php

namespace App\Services;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    public function __construct(
        protected AuditLogService $auditLogService,
        protected EtaService $etaService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Generate a unique sequential tracking number in format CT-YYYY-XXX.
     * Uses DB row locking to prevent race conditions and duplicate tracking numbers.
     */
    public function generateUniqueTrackingNumber(): string
    {
        $year = date('Y');
        $prefix = "CT-{$year}-";

        // Query shipments with row-level exclusive lock for current year
        $existingShipments = Shipment::where('tracking_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->get();

        $maxSeq = 0;
        foreach ($existingShipments as $s) {
            if (preg_match('/^CT-\d{4}-(\d+)$/', $s->tracking_number, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;

        return sprintf('%s%03d', $prefix, $nextSeq);
    }

    /**
     * Calculate total cargo weight from items array: sum(quantity * weight).
     *
     * @param array<int, array<string, mixed>> $items
     * @return float
     */
    public function calculateTotalWeight(array $items): float
    {
        $total = 0.0;
        foreach ($items as $item) {
            $qty = (int) ($item['quantity'] ?? 0);
            $weight = (float) ($item['weight'] ?? 0.0);
            $total += $qty * $weight;
        }

        return round($total, 2);
    }

    /**
     * Create a new shipment with item lines and initial tracking checkpoint.
     *
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>> $items
     * @return Shipment
     */
    public function createShipment(array $data, array $items): Shipment
    {
        return DB::transaction(function () use ($data, $items) {
            // 1. Generate unique sequential tracking number
            $trackingNumber = $this->generateUniqueTrackingNumber();

            // 2. Compute total weight consistently on server
            $totalWeight = $this->calculateTotalWeight($items);

            // 3. Resolve initial origin location details for tracking event
            $origin = Location::findOrFail($data['origin_location_id']);

            // 4. Create shipment record with CREATED status and default delay metrics
            $shipment = Shipment::create([
                'tracking_number' => $trackingNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'cargo_category' => $data['cargo_category'],
                'total_weight' => $totalWeight,
                'expected_departure' => $data['expected_departure'],
                'expected_arrival' => $data['expected_arrival'],
                'current_eta' => $data['current_eta'] ?? $data['expected_arrival'],
                'current_status' => ShipmentStatus::CREATED,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => DelaySeverity::NONE,
            ]);

            // Evaluate initial delay metrics
            $this->etaService->evaluateDelay($shipment);
            $shipment->save();

            // 5. Save shipment items
            foreach ($items as $item) {
                $shipment->items()->create([
                    'item_name' => $item['item_name'],
                    'cargo_category' => $item['cargo_category'] ?? $data['cargo_category'],
                    'quantity' => (int) $item['quantity'],
                    'weight' => (float) $item['weight'],
                ]);
            }

            // 6. Create initial tracking event record (status CREATED at origin)
            $shipment->trackingEvents()->create([
                'location_id' => $origin->id,
                'status' => ShipmentStatus::CREATED,
                'location_name' => $origin->name,
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'description' => "Shipment registered into CargoTrace platform at {$origin->city} hub.",
                'event_timestamp' => now(),
                'created_by' => Auth::id() ?? $shipment->customer_id,
            ]);

            // 7. Audit log recording
            $this->auditLogService->record(
                'shipment.created',
                $shipment,
                null,
                [
                    'tracking_number' => $shipment->tracking_number,
                    'customer_id' => $shipment->customer_id,
                    'carrier_id' => $shipment->carrier_id,
                    'origin_location_id' => $shipment->origin_location_id,
                    'destination_location_id' => $shipment->destination_location_id,
                    'total_weight' => $shipment->total_weight,
                    'status' => $shipment->current_status->value,
                    'items_count' => count($items),
                ]
            );

            // 8. Trigger shipment creation notification
            $this->notificationService->notifyShipmentCreated($shipment);

            return $shipment;
        });
    }

    /**
     * Update an existing shipment and sync item lines if provided.
     *
     * @param Shipment $shipment
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>>|null $items
     * @return Shipment
     */
    public function updateShipment(Shipment $shipment, array $data, ?array $items = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $items) {
            $oldValues = $shipment->only([
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_category',
                'total_weight',
                'expected_departure',
                'expected_arrival',
                'current_eta',
                'current_status',
            ]);

            // If items are provided, replace and recalculate weight
            if ($items !== null && count($items) > 0) {
                $data['total_weight'] = $this->calculateTotalWeight($items);

                $shipment->items()->delete();
                foreach ($items as $item) {
                    $shipment->items()->create([
                        'item_name' => $item['item_name'],
                        'cargo_category' => $item['cargo_category'] ?? ($data['cargo_category'] ?? $shipment->cargo_category),
                        'quantity' => (int) $item['quantity'],
                        'weight' => (float) $item['weight'],
                    ]);
                }
            }

            $shipment->update($data);

            // Recompute delay metrics if arrival or ETA adjusted
            $this->etaService->evaluateDelay($shipment);
            $shipment->save();

            $newValues = $shipment->only([
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_category',
                'total_weight',
                'expected_departure',
                'expected_arrival',
                'current_eta',
                'current_status',
            ]);

            $this->auditLogService->record(
                'shipment.updated',
                $shipment,
                $oldValues,
                $newValues
            );

            return $shipment;
        });
    }

    /**
     * Delete a shipment.
     *
     * @param Shipment $shipment
     * @return bool
     */
    public function deleteShipment(Shipment $shipment): bool
    {
        return DB::transaction(function () use ($shipment) {
            $oldValues = [
                'tracking_number' => $shipment->tracking_number,
                'customer_id' => $shipment->customer_id,
                'status' => $shipment->current_status->value,
                'total_weight' => $shipment->total_weight,
            ];

            $result = $shipment->delete();

            $this->auditLogService->record(
                'shipment.deleted',
                $shipment,
                $oldValues,
                null
            );

            return (bool) $result;
        });
    }
}
