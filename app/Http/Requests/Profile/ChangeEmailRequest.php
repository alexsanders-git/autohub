<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChangeEmailRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /**
             * The new address; a confirmation link is sent to it.
             *
             * @example ivan.new@example.com
             */
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::notIn([$this->user()->email]),
                Rule::unique('users', 'email')->withoutTrashed(),
            ],
            /**
             * Current password.
             *
             * @example secret123
             */
            'password' => ['required', 'string', 'current_password:sanctum'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.not_in' => 'This is already your email address.',
        ];
    }
}
