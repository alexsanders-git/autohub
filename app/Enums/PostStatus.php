<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Life cycle of a post (listing). Used by the posts table, the admin panel and the API.
 */
enum PostStatus: string implements HasColor, HasLabel
{
    /** Saved by the author, not visible to others. */
    case Draft = 'draft';

    /** Waiting for admin approval (only when moderation is enabled). */
    case Pending = 'pending';

    /** Published and visible to everyone. */
    case Active = 'active';

    /** Blocked by an administrator. */
    case Rejected = 'rejected';

    /** The vehicle has been sold. */
    case Sold = 'sold';

    /** Hidden by the author. */
    case Archived = 'archived';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            default => ucfirst($this->value),
        };
    }

    /**
     * Badge color in the admin panel.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Draft, self::Archived => 'gray',
            self::Pending => 'warning',
            self::Active => 'success',
            self::Rejected => 'danger',
            self::Sold => 'info',
        };
    }

    /**
     * Statuses an author may set on their own post.
     *
     * @return list<self>
     */
    public static function authorSelectable(): array
    {
        return [self::Draft, self::Active, self::Sold, self::Archived];
    }
}
