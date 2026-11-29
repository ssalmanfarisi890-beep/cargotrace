<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentEtaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $shipment = $this->route('shipment');
        if ($shipment instanceof Shipment) {
            return $user->can('updateEta', $shipment);
        }

        return $user->isAdmin() || $user->isOperator();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_eta' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Custom attribute labels.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'current_eta' => 'estimated arrival date & time',
            'reason' => 'adjustment remarks',
        ];
    }
}
