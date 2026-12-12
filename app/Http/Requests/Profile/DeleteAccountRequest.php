<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class DeleteAccountRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /**
             * Current password, to confirm the deletion.
             *
             * @example secret123
             */
            'password' => ['required', 'string', 'current_password:sanctum'],
        ];
    }
}
