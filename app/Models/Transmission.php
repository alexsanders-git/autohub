<?php

namespace App\Models;

use App\Models\Concerns\FlushesApiCache;
use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\HasSortOrder;
use App\Models\Concerns\PreventsDeletionWhenInUse;
use Database\Factories\TransmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Manual, automatic, CVT, ...
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class Transmission extends Model
{
    /** @use HasFactory<TransmissionFactory> */
    use FlushesApiCache, GeneratesSlug, HasFactory, HasSortOrder, PreventsDeletionWhenInUse;

    /**
     * Part of GET /api/v1/specifications.
     */
    public static function apiCacheGroup(): string
    {
        return 'specifications';
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    protected function deletionBlockers(): array
    {
        return [
            'posts' => 'This transmission is used by posts.',
        ];
    }
}
