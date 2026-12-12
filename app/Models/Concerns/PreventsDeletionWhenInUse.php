<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Blocks deleting a model while related records still exist (e.g. a region with cities).
 *
 * The check runs in the "deleting" model event, so it applies everywhere: admin panel
 * (row and bulk delete), API and code. A blocked delete() returns false; Filament then shows
 * the action's failure notification (see deletionBlockedReason()).
 *
 * Models using this trait implement deletionBlockers(): relation name => message.
 */
trait PreventsDeletionWhenInUse
{
    /**
     * @return array<string, string> relation name => reason shown to the user
     */
    abstract protected function deletionBlockers(): array;

    public static function bootPreventsDeletionWhenInUse(): void
    {
        static::deleting(fn (self $model) => $model->deletionBlockedReason() === null);
    }

    /**
     * Why the model cannot be deleted right now, or null if it can.
     */
    public function deletionBlockedReason(): ?string
    {
        foreach ($this->deletionBlockers() as $relation => $reason) {
            $query = $this->{$relation}();

            // Soft-deleted rows (e.g. deleted posts) still reference this record in the database.
            if (in_array(SoftDeletes::class, class_uses_recursive($query->getRelated()), true)) {
                $query->withTrashed();
            }

            if ($query->exists()) {
                return $reason;
            }
        }

        return null;
    }
}
