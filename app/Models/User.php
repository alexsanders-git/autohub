<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * Admins sign in to the Filament panel (session); regular users use the API (Sanctum tokens).
 * A user registered through the API exists right away; until the email is confirmed,
 * email_verified_at is null and routes protected by the "verified" middleware respond with 403.
 */
#[Fillable(['first_name', 'last_name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasName, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * International phone number in E.164 format: "+", country code, up to 15 digits.
     */
    public const PHONE_REGEX = '/^\+[1-9]\d{7,14}$/';

    /**
     * Separators accepted in phone input and removed before saving: "+380 (50) 123-45-67" -> "+380501234567".
     *
     * @var list<string>
     */
    public const PHONE_SEPARATORS = [' ', '-', '(', ')', '.'];

    /**
     * Default attribute values for new models.
     * "is_admin" and "email_verified_at" are intentionally not fillable: they can only be set
     * explicitly (forceFill / seeder / admin panel), never from request data.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

    protected static function booted(): void
    {
        // API tokens are linked polymorphically (no foreign key), so remove them explicitly.
        static::deleting(fn (User $user) => $user->tokens()->delete());
    }

    /**
     * Posts of the user. Deleting the user deletes them (foreign key cascade).
     *
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Only administrators may enter the Filament admin panel.
     * Without this method Filament lets any logged-in user in while APP_ENV=local.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin;
    }

    /**
     * Name shown in the admin panel (user menu, widgets).
     */
    public function getFilamentName(): string
    {
        return $this->full_name;
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => trim($this->first_name.' '.$this->last_name));
    }

    /**
     * Emails are stored in lower case, so uniqueness and login do not depend on letter case.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : Str::lower(trim($value)));
    }

    /**
     * Phones are stored without separators, whatever the input looked like.
     *
     * @return Attribute<string, string>
     */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : str_replace(self::PHONE_SEPARATORS, '', $value));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }
}
