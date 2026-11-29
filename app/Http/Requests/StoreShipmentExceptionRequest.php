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
     * Determine if the user is authorized to make this request.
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
     * Get the validation rules that apply to the request.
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
     * Custom attribute labels.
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
