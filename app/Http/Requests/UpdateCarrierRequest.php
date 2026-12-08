<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCarrierRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna memiliki otorisasi untuk membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Mempersiapkan dan menormalkan data sebelum proses validasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
                'is_active' => $this->boolean('is_active'),
            ]);
        }
    }

    /**
     * Mendapatkan aturan validasi yang berlaku untuk permintaan ini.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $carrierId = $this->route('carrier') instanceof \App\Models\Carrier
            ? $this->route('carrier')->id
            : $this->route('carrier');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('carriers', 'code')->ignore($carrierId),
            ],
            'type' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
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
            'name.required' => 'Carrier name is required.',
            'code.required' => 'Carrier code is required.',
            'code.unique' => 'This carrier code has already been taken by another carrier.',
            'type.required' => 'Carrier service type is required.',
        ];
    }
}
