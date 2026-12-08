<?php

namespace App\Http\Requests;

use App\Enums\ExceptionStatus;
use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentExceptionRequest extends FormRequest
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

        $exception = $this->route('exception');
        if ($exception instanceof ShipmentException) {
            return $user->can('update', $exception);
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
            'status' => ['required', Rule::enum(ExceptionStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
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
            'status' => 'exception status',
            'notes' => 'resolution / operational notes',
        ];
    }
}
