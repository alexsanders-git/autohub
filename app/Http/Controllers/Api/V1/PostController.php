<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posts\PostRequest;
use App\Http\Requests\Posts\SearchPostsRequest;
use App\Http\Resources\PostResource;
use App\Http\Resources\PostSummaryResource;
use App\Models\Post;
use App\Services\PostSearch;
use App\Services\PostStatusService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Posts (vehicle ads). Reading is public; creating requires a confirmed email;
 * authors edit and delete their own posts.
 * The post page is addressed by slug, changes by id (the slug follows the title).
 */
#[Group('Posts', weight: 7)]
class PostController extends Controller
{
    /** Relations shown in lists. */
    private const SUMMARY_RELATIONS = ['transmission', 'fuelType', 'city', 'region'];

    /** Relations shown on the post page. */
    private const DETAIL_RELATIONS = [
        'user', 'vehicleType', 'brand', 'vehicleModel', 'bodyType', 'condition',
        'transmission', 'fuelType', 'region', 'city',
    ];

    /**
     * Search posts
     *
     * Published posts with filters, sorting and pagination (`data`, `links`, `meta`).
     *
     * @unauthenticated
     */
    public function index(SearchPostsRequest $request, PostSearch $search): AnonymousResourceCollection
    {
        $posts = $search->query($request->validated())
            ->with(self::SUMMARY_RELATIONS)
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return PostSummaryResource::collection($posts);
    }

    /**
     * Get a post
     *
     * Published posts are public. A sold post stays reachable for a while (status `sold`,
     * no contacts), then returns 410 Gone: show a search for the same brand and model instead.
     * Drafts and other statuses are returned only to their author (send the bearer token);
     * others get 404. Each visitor's view is counted once an hour, the author's views are not counted.
     * The seller's phone and the VIN are not included: see `/phone` and `/vin`.
     *
     * @unauthenticated
     */
    public function show(Request $request, Post $post): PostResource
    {
        $viewer = $request->user('sanctum');

        if (Gate::forUser($viewer)->denies('view', $post)) {
            abort($post->status === PostStatus::Sold ? Response::HTTP_GONE : Response::HTTP_NOT_FOUND);
        }

        if ($post->isPublished() && $viewer?->id !== $post->user_id) {
            $this->countView($request, $post);
        }

        return new PostResource($post->load(self::DETAIL_RELATIONS));
    }

    /**
     * Get the seller's phone
     *
     * Requested when the visitor clicks "Show phone", so the number is not exposed to scrapers
     * with the post page. Only for published posts (404 otherwise); limited to 20 requests a minute.
     *
     * @unauthenticated
     */
    public function phone(Request $request, Post $post): JsonResponse
    {
        $this->authorizeContacts($request, $post);

        return response()->json([
            'data' => [
                /** @example +380501234567 */
                'phone' => $post->user->phone,
            ],
        ]);
    }

    /**
     * Get the VIN
     *
     * Requested when the visitor clicks "Show VIN" (the post page has `has_vin`).
     * Only for published posts (404 otherwise); limited to 20 requests a minute.
     *
     * @unauthenticated
     */
    public function vin(Request $request, Post $post): JsonResponse
    {
        $this->authorizeContacts($request, $post);

        return response()->json([
            'data' => [
                /** @example JTDBT4K30A1234567 */
                'vin' => $post->vin,
            ],
        ]);
    }

    /**
     * List similar posts
     *
     * Up to 8 published posts of the same brand: the same model and region first.
     * Works for sold posts too, including ones whose page is already gone (410).
     *
     * @unauthenticated
     */
    public function similar(Request $request, Post $post): AnonymousResourceCollection
    {
        abort_unless(
            $post->status === PostStatus::Sold || Gate::forUser($request->user('sanctum'))->allows('view', $post),
            Response::HTTP_NOT_FOUND,
        );

        $posts = Post::query()
            ->published()
            ->where('brand_id', $post->brand_id)
            ->whereKeyNot($post->id)
            ->orderByRaw('vehicle_model_id = ? desc', [$post->vehicle_model_id])
            ->orderByRaw('region_id = ? desc', [$post->region_id])
            ->orderByDesc('published_at')
            ->with(self::SUMMARY_RELATIONS)
            ->limit(8)
            ->get();

        return PostSummaryResource::collection($posts);
    }

    /**
     * Create a post
     *
     * Requires a confirmed email (403 otherwise). The title and slug are generated from
     * brand, model and year. Returns the created post (201).
     */
    public function store(PostRequest $request, PostStatusService $statuses): PostResource
    {
        $post = new Post($request->postAttributes());
        $post->user()->associate($request->user());
        $statuses->apply($post, $request->status() ?? PostStatus::Active, $request->user());
        $post->save();

        return new PostResource($post->load(self::DETAIL_RELATIONS));
    }

    /**
     * Update a post
     *
     * Only the author. Send only the fields to change; the dependent pairs (model and brand,
     * body type and vehicle type, city and region) are checked against the resulting post.
     * A post rejected by moderation keeps its status. With moderation enabled, changing the content
     * of an active post sends it back to review (`pending`).
     */
    public function update(PostRequest $request, Post $post, PostStatusService $statuses): PostResource
    {
        $post->fill($request->postAttributes());
        $statuses->apply($post, $request->status(), $request->user());
        $statuses->afterContentEdit($post, $request->user());
        $post->save();

        return new PostResource($post->load(self::DETAIL_RELATIONS));
    }

    /**
     * Renew a post
     *
     * Only the author. An active post is extended for another period (`expires_at`);
     * an archived one (e.g. archived automatically after expiry) is published again,
     * through moderation when it is enabled.
     */
    public function renew(Request $request, Post $post, PostStatusService $statuses): PostResource
    {
        Gate::authorize('update', $post);

        $statuses->renew($post, $request->user());
        $post->save();

        return new PostResource($post->load(self::DETAIL_RELATIONS));
    }

    /**
     * Delete a post
     *
     * Only the author. The post disappears for everyone (an admin can restore it).
     */
    public function destroy(Request $request, Post $post): Response
    {
        Gate::authorize('delete', $post);

        $post->delete();

        return response()->noContent();
    }

    /**
     * List my posts
     *
     * Posts of the authenticated user in any status (except deleted), recently updated first.
     */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            /** Only posts with this status. */
            'status' => ['sometimes', Rule::enum(PostStatus::class)],
            /** Posts per page, 1–50 (default 20). */
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $posts = $request->user()->posts()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->with(self::SUMMARY_RELATIONS)
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return PostSummaryResource::collection($posts);
    }

    /**
     * 404 rather than 403, so unpublished posts are not revealed.
     */
    private function authorizeContacts(Request $request, Post $post): void
    {
        abort_unless(Gate::forUser($request->user('sanctum'))->allows('viewContacts', $post), Response::HTTP_NOT_FOUND);
    }

    /**
     * Count my posts by status
     *
     * For the tabs of "My posts": the number of the user's posts in each status (deleted ones excluded).
     */
    public function mineCounts(Request $request): JsonResponse
    {
        $counts = $request->user()->posts()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $data = [];
        foreach (PostStatus::cases() as $status) {
            $data[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return response()->json([
            /** @var array{draft: int, pending: int, active: int, rejected: int, sold: int, archived: int, total: int} */
            'data' => $data + ['total' => array_sum($data)],
        ]);
    }

    /**
     * One view per visitor (user or IP) and post per hour; updated_at is not touched.
     */
    private function countView(Request $request, Post $post): void
    {
        $visitor = $request->user('sanctum')?->id ?? $request->ip();

        if (Cache::add("posts.view.{$post->id}.{$visitor}", true, now()->addHour())) {
            DB::table('posts')->where('id', $post->id)->increment('views_count');
            $post->views_count++;
        }
    }
}
