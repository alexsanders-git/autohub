<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /** @example ivan@example.com */
            'email' => ['required', 'string', 'email'],
            /** @example secret123 */
            'password' => ['required', 'string'],
            /**
             * Token name, e.g. the device or client name. Lets the user see and revoke sessions later.
             *
             * @example iPhone 15
             */
            'device_name' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
