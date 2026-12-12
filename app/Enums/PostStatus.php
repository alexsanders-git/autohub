<?php

namespace App\Enums;

enum PostStatus: string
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
