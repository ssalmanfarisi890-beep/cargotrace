<?php

namespace App\Http\Resources;

use App\Enums\ShipmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackingEventResource extends JsonResource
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
            'shipment_id' => $this->shipment_id,
            'status' => [
                'value' => $this->status instanceof ShipmentStatus ? $this->status->value : (string) $this->status,
                'label' => $this->status instanceof ShipmentStatus ? $this->status->label() : (string) $this->status,
            ],
            'location_id' => $this->location_id,
            'location_name' => $this->location_name,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'description' => $this->description,
            'event_timestamp' => $this->event_timestamp?->toIso8601String(),
            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded('creator', function () {
                return [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                    'email' => $this->creator->email,
                ];
            }),
            'location' => new LocationResource($this->whenLoaded('location')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
