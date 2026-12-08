<?php

namespace App\Http\Resources;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    /**
     * Mengubah data resource model menjadi representasi array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tracking_number' => $this->tracking_number,
            'customer_id' => $this->customer_id,
            'customer' => $this->whenLoaded('customer', function () {
                return [
                    'id' => $this->customer->id,
                    'name' => $this->customer->name,
                    'email' => $this->customer->email,
                ];
            }),
            'carrier_id' => $this->carrier_id,
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'origin_location_id' => $this->origin_location_id,
            'origin_location' => new LocationResource($this->whenLoaded('originLocation')),
            'destination_location_id' => $this->destination_location_id,
            'destination_location' => new LocationResource($this->whenLoaded('destinationLocation')),
            'cargo_category' => $this->cargo_category,
            'total_weight' => (float) $this->total_weight,
            'expected_departure' => $this->expected_departure?->toIso8601String(),
            'expected_arrival' => $this->expected_arrival?->toIso8601String(),
            'current_eta' => $this->current_eta?->toIso8601String(),
            'current_status' => [
                'value' => $this->current_status instanceof ShipmentStatus ? $this->current_status->value : (string) $this->current_status,
                'label' => $this->current_status instanceof ShipmentStatus ? $this->current_status->label() : (string) $this->current_status,
            ],
            'is_delayed' => (bool) $this->is_delayed,
            'delay_hours' => (int) $this->delay_hours,
            'delay_severity' => [
                'value' => $this->delay_severity instanceof DelaySeverity ? $this->delay_severity->value : (string) $this->delay_severity,
                'label' => $this->delay_severity instanceof DelaySeverity ? $this->delay_severity->label() : (string) $this->delay_severity,
            ],
            'items' => ShipmentItemResource::collection($this->whenLoaded('items')),
            'tracking_events' => TrackingEventResource::collection($this->whenLoaded('trackingEvents')),
            'exceptions' => ShipmentExceptionResource::collection($this->whenLoaded('exceptions')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
