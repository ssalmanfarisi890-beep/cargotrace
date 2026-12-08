<?php

namespace App\Http\Resources;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentExceptionResource extends JsonResource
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
            'exception_type' => [
                'value' => $this->exception_type instanceof ExceptionType ? $this->exception_type->value : (string) $this->exception_type,
                'label' => $this->exception_type instanceof ExceptionType ? $this->exception_type->label() : (string) $this->exception_type,
            ],
            'severity' => [
                'value' => $this->severity instanceof DelaySeverity ? $this->severity->value : (string) $this->severity,
                'label' => $this->severity instanceof DelaySeverity ? $this->severity->label() : (string) $this->severity,
            ],
            'status' => [
                'value' => $this->status instanceof ExceptionStatus ? $this->status->value : (string) $this->status,
                'label' => $this->status instanceof ExceptionStatus ? $this->status->label() : (string) $this->status,
            ],
            'description' => $this->description,
            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded('creator', function () {
                return [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ];
            }),
            'resolved_by' => $this->resolved_by,
            'resolver' => $this->whenLoaded('resolver', function () {
                return [
                    'id' => $this->resolver->id,
                    'name' => $this->resolver->name,
                ];
            }),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
