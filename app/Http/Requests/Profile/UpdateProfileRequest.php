<?php

namespace App\Http\Requests\Profile;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Same name and phone rules as registration; send only the fields to change.
 */
class UpdateProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            // Accept "+380 (50) 123-45-67" and validate "+380501234567".
            $this->merge(['phone' => str_replace(User::PHONE_SEPARATORS, '', (string) $this->input('phone'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /** @example Ivan */
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            /** @example Petrenko */
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            /**
             * International format (E.164). Spaces, dashes and brackets are stripped.
             *
             * @example +380501234567
             */
            'phone' => ['sometimes', 'required', 'string', 'regex:'.User::PHONE_REGEX, Rule::unique('users', 'phone')->ignore($this->user()->id)],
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
