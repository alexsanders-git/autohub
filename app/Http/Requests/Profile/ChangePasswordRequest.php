<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /** @example secret123 */
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            /**
             * At least 8 characters, letters and numbers; must differ from the current one.
             *
             * @example newSecret123
             */
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
            /** @example newSecret123 */
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
