<?php

namespace App\Filament\Support;

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Database\Eloquent\Model;

/**
 * Delete actions for every admin table (row button + bulk action).
 *
 * Models with PreventsDeletionWhenInUse refuse to be deleted while in use;
 * the row action then shows the model's reason, the bulk action reports
 * how many records could not be deleted.
 */
class DeleteActions
{
    public static function row(): DeleteAction
    {
        return DeleteAction::make()
            ->failureNotificationTitle(fn (Model $record) => method_exists($record, 'deletionBlockedReason')
                ? ($record->deletionBlockedReason() ?? 'The record could not be deleted.')
                : 'The record could not be deleted.');
    }

    public static function bulk(): DeleteBulkAction
    {
        return DeleteBulkAction::make();
    }
}
