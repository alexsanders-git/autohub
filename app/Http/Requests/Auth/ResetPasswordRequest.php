<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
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
            /** Token from the password reset email link. */
            'token' => ['required', 'string'],
            /** @example ivan@example.com */
            'email' => ['required', 'string', 'email'],
            /**
             * At least 8 characters, letters and numbers.
             *
             * @example newSecret123
             */
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            /** @example newSecret123 */
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
