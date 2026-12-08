<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna memiliki otorisasi untuk membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() || $this->user()?->isOperator();
    }

    /**
     * Mendapatkan aturan validasi yang berlaku untuk permintaan ini.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $shipment = $this->route('shipment');

        $rules = [
            'carrier_id' => [
                'required',
                'integer',
                Rule::exists('carriers', 'id')->where(function ($query) {
                    $query->where('is_active', true);
                }),
            ],
            'current_status' => ['required', Rule::enum(ShipmentStatus::class)],
            'current_eta' => ['nullable', 'date'],
            'expected_arrival' => ['required', 'date'],
        ];

        // Jika kargo masih pada tahap awal (CREATED atau BOOKED), data pelanggan, rute, keberangkatan, dan item dapat diedit
        $isEarlyStage = $shipment && in_array($shipment->current_status, [
            ShipmentStatus::CREATED,
            ShipmentStatus::BOOKED,
        ]);

        if ($isEarlyStage) {
            $rules['customer_id'] = [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('role', UserRole::CUSTOMER->value);
                }),
            ];
            $rules['origin_location_id'] = ['required', 'integer', 'exists:locations,id'];
            $rules['destination_location_id'] = [
                'required',
                'integer',
                'exists:locations,id',
                'different:origin_location_id',
            ];
            $rules['cargo_category'] = ['required', 'string', 'max:100'];
            $rules['expected_departure'] = ['required', 'date'];
            $rules['expected_arrival'][] = 'after:expected_departure';
            $rules['items'] = ['nullable', 'array', 'min:1'];
            $rules['items.*.item_name'] = ['required_with:items', 'string', 'max:255'];
            $rules['items.*.cargo_category'] = ['nullable', 'string', 'max:100'];
            $rules['items.*.quantity'] = ['required_with:items', 'integer', 'min:1'];
            $rules['items.*.weight'] = ['required_with:items', 'numeric', 'gt:0'];
        }

        return $rules;
    }

    /**
     * Pesan kesalahan kustom untuk validasi input.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'carrier_id.required' => 'Please select an active logistics carrier.',
            'carrier_id.exists' => 'The selected carrier is not active or does not exist.',
            'current_status.required' => 'Current status is required.',
            'destination_location_id.different' => 'Destination location must be different from the origin location.',
            'expected_arrival.after' => 'Expected arrival must be later than expected departure.',
            'items.*.item_name.required_with' => 'Item description/name is required.',
            'items.*.quantity.min' => 'Item quantity must be at least 1 unit.',
            'items.*.weight.gt' => 'Item weight must be greater than 0 kg.',
        ];
    }
}
