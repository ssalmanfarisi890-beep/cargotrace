<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna memiliki otorisasi untuk membuat permintaan ini.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $shipment = $this->route('shipment');
        if ($shipment instanceof Shipment) {
            return $user->can('addTrackingEvent', $shipment);
        }

        return $user->isAdmin() || $user->isOperator();
    }

    /**
     * Mendapatkan aturan validasi yang berlaku untuk permintaan ini.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'location_id' => ['required', 'exists:locations,id'],
            'description' => ['required', 'string', 'max:500'],
            'event_timestamp' => ['required', 'date'],
            'new_eta' => ['nullable', 'date'],
        ];
    }

    /**
     * Label kustom untuk nama atribut dalam pesan validasi.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'shipment status',
            'location_id' => 'location checkpoint',
            'description' => 'checkpoint remarks',
            'event_timestamp' => 'event timestamp',
            'new_eta' => 'adjusted estimated arrival',
        ];
    }
}
