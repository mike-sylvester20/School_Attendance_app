<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreAttendanceScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'teacher'
            && $this->user()?->teacher !== null;
    }

    public function rules(): array
    {
        return [
            'qr_payload' => ['present', 'nullable', 'string', 'max:255'],
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json(['status' => 'invalid_request'], 422)
        );
    }
}