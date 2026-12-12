<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            /** A new email waiting for confirmation (see `PUT /profile/email`); null when there is none. */
            'pending_email' => $this->pending_email,
            'phone' => $this->phone,
            /** Whether the user has confirmed their email address. */
            'is_verified' => $this->hasVerifiedEmail(),
            /** Whether the user has access to the admin area. */
            'is_admin' => (bool) $this->is_admin,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
