<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTrackingEventDescriptionRequest extends FormRequest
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

        return $user->can('manageTrackingEvent', Shipment::class);
    }

    /**
     * Mendapatkan aturan validasi yang berlaku untuk permintaan ini.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:500'],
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
            'description' => 'event description',
        ];
    }
}
