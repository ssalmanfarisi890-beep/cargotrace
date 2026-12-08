<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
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
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('role', UserRole::CUSTOMER->value);
                }),
            ],
            'carrier_id' => [
                'required',
                'integer',
                Rule::exists('carriers', 'id')->where(function ($query) {
                    $query->where('is_active', true);
                }),
            ],
            'origin_location_id' => ['required', 'integer', 'exists:locations,id'],
            'destination_location_id' => [
                'required',
                'integer',
                'exists:locations,id',
                'different:origin_location_id',
            ],
            'cargo_category' => ['required', 'string', 'max:100'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.cargo_category' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.weight' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * Pesan kesalahan kustom untuk validasi input.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Please select a registered customer.',
            'customer_id.exists' => 'The selected customer is invalid or does not have customer role privileges.',
            'carrier_id.required' => 'Please select an active logistics carrier.',
            'carrier_id.exists' => 'The selected carrier is not active or does not exist.',
            'origin_location_id.required' => 'Origin location is required.',
            'destination_location_id.required' => 'Destination location is required.',
            'destination_location_id.different' => 'Destination location must be different from the origin location.',
            'cargo_category.required' => 'Cargo category classification is required.',
            'expected_departure.required' => 'Expected departure date and time is required.',
            'expected_arrival.required' => 'Expected arrival date and time is required.',
            'expected_arrival.after' => 'Expected arrival must be later than expected departure.',
            'items.required' => 'At least one cargo item line must be included.',
            'items.min' => 'At least one cargo item line must be included.',
            'items.*.item_name.required' => 'Item description/name is required.',
            'items.*.quantity.min' => 'Item quantity must be at least 1 unit.',
            'items.*.weight.gt' => 'Item weight must be greater than 0 kg.',
        ];
    }
}
