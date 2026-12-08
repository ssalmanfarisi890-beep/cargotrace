<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentItemResource extends JsonResource
{
    /**
     * Mengubah data resource model menjadi representasi array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $quantity = (int) $this->quantity;
        $unitWeight = (float) $this->weight;

        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'item_name' => $this->item_name,
            'cargo_category' => $this->cargo_category,
            'quantity' => $quantity,
            'unit_weight' => $unitWeight,
            'line_total_weight' => round($quantity * $unitWeight, 2),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
