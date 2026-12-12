<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * International phone number in E.164 format: "+", country code, up to 15 digits.
     */
    public const PHONE_REGEX = '/^\+[1-9]\d{7,14}$/';

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            // Accept "+380 (50) 123-45-67" and store "+380501234567".
            'phone' => preg_replace('/[\s\-().]/', '', (string) $this->input('phone')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /** @example Ivan */
            'first_name' => ['required', 'string', 'max:100'],
            /** @example Petrenko */
            'last_name' => ['required', 'string', 'max:100'],
            /** @example ivan@example.com */
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            /**
             * International format (E.164). Spaces, dashes and brackets are stripped.
             *
             * @example +380501234567
             */
            'phone' => ['required', 'string', 'regex:'.self::PHONE_REGEX, 'unique:users,phone'],
            /**
             * At least 8 characters, letters and numbers.
             *
             * @example secret123
             */
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            /** @example secret123 */
            'password_confirmation' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone must be in international format, e.g. +380501234567.',
        ];
    }
}
