<?php

namespace App\Http\Requests;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionType;
use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentExceptionRequest extends FormRequest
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

        return $user->can('create', ShipmentException::class);
    }

    /**
     * Mendapatkan aturan validasi yang berlaku untuk permintaan ini.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exception_type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::enum(DelaySeverity::class)],
            'description' => ['required', 'string', 'max:1000'],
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
            'exception_type' => 'incident type',
            'severity' => 'severity classification',
            'description' => 'incident description',
        ];
    }
}
