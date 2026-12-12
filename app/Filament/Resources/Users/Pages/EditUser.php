<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    private bool $passwordChanged = false;

    protected function beforeSave(): void
    {
        // Captured before saving: the toggles save the record again afterwards, which resets wasChanged().
        $this->passwordChanged = filled($this->data['password'] ?? null);
    }

    /**
     * When admins change their own password, keep the current session valid
     * (AuthenticateSession would otherwise log them out), as Filament's profile page does.
     */
    protected function afterSave(): void
    {
        if ($this->passwordChanged && $this->record->is(auth()->user()) && request()->hasSession()) {
            request()->session()->put([
                'password_hash_'.Filament::getAuthGuard() => $this->record->getAuthPassword(),
            ]);
        }
    }
}
