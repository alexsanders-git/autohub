<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posts\PostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostStatusService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

#[Group('Posts', weight: 5)]
class PostController extends Controller
{
    /**
     * Relations returned with every post.
     */
    private const RELATIONS = [
        'user', 'vehicleType', 'brand', 'vehicleModel', 'bodyType',
        'transmission', 'fuelType', 'condition', 'region', 'city',
    ];

    public function __construct(private readonly PostStatusService $statuses) {}

    /**
     * List posts
     *
     * Published posts, newest first. Filters will be added later.
     *
     * @unauthenticated
     */
    public function index(): AnonymousResourceCollection
    {
        $posts = Post::published()
            ->with(self::RELATIONS)
            ->latest('published_at')
            ->latest('id')
            ->paginate(config('posts.per_page'));

        return PostResource::collection($posts);
    }

    /**
     * My posts
     *
     * All posts of the authenticated user in any status, newest first.
     */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $posts = $request->user()->posts()
            ->with(self::RELATIONS)
            ->latest('id')
            ->paginate(config('posts.per_page'));

        return PostResource::collection($posts);
    }

    /**
     * Get post
     *
     * `{post}` is the post id or slug. Published posts are public; other statuses are
     * visible only to the author and admins (404 for everyone else).
     * Opening a published post counts a view (once per viewer per 24 hours, the author is not counted).
     *
     * @unauthenticated
     */
    public function show(Request $request, Post $post): PostResource
    {
        // Public route: the token is optional, so resolve the user explicitly.
        $user = $request->user('sanctum');

        abort_unless(Gate::forUser($user)->allows('view', $post), 404);

        $this->countView($request, $post);

        return new PostResource($post->load(self::RELATIONS));
    }

    /**
     * Create post
     *
     * Available to users with a verified email only (403 otherwise).
     */
    public function store(PostRequest $request): JsonResponse
    {
        $post = new Post($request->safe()->except('status'));
        $post->user()->associate($request->user());

        $this->statuses->apply(
            $post,
            PostStatus::from($request->validated('status', PostStatus::Active->value)),
            $request->user(),
        );

        $post->save();

        return (new PostResource($post->load(self::RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update post
     *
     * Full update: send all fields, as when creating. Only the author or an admin.
     */
    public function update(PostRequest $request, Post $post): PostResource
    {
        Gate::authorize('update', $post);

        $post->fill($request->safe()->except('status'));

        $this->statuses->apply(
            $post,
            $request->has('status') ? PostStatus::from($request->validated('status')) : null,
            $request->user(),
        );

        $post->save();

        return new PostResource($post->load(self::RELATIONS));
    }

    /**
     * Delete post
     *
     * Soft delete: the post disappears from the site but stays in the database. Only the author or an admin.
     */
    public function destroy(Post $post): Response
    {
        Gate::authorize('delete', $post);

        $post->delete();

        return response()->noContent();
    }

    private function countView(Request $request, Post $post): void
    {
        $user = $request->user('sanctum');

        if (! $post->isPublished() || $user?->id === $post->user_id) {
            return;
        }

        $viewer = $user ? 'user:'.$user->id : 'ip:'.$request->ip();
        $key = "post-view:{$post->id}:{$viewer}";

        // Cache::add() returns false if the key already exists, i.e. the view was already counted.
        if (Cache::add($key, true, now()->addMinutes(config('posts.unique_view_minutes')))) {
            // Query builder increment: does not touch updated_at.
            DB::table('posts')->where('id', $post->id)->increment('views_count');
            $post->views_count++;
        }
    }
}
