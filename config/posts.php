<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pre-moderation
    |--------------------------------------------------------------------------
    |
    | false: posts are published immediately; an admin can reject them later.
    | true:  when an author publishes a post it goes to "pending" until an
    |        admin activates it in the admin panel. Editing an active post
    |        sends it back to "pending" as well.
    |
    */

    'moderation' => (bool) env('POSTS_MODERATION', false),

    /*
    |--------------------------------------------------------------------------
    | Life cycle (days)
    |--------------------------------------------------------------------------
    |
    | active_days:              an active post is archived automatically after this
    |                           many days (posts:archive-expired); the author can renew it.
    | sold_visible_days:        a sold post stays reachable by its link (marked as sold)
    |                           for this many days, then the API returns 410 Gone.
    | prune_deleted_after_days: deleted posts are removed permanently after this many days.
    |
    */

    'active_days' => (int) env('POSTS_ACTIVE_DAYS', 60),

    'sold_visible_days' => (int) env('POSTS_SOLD_VISIBLE_DAYS', 60),

    'prune_deleted_after_days' => (int) env('POSTS_PRUNE_DELETED_AFTER_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Frontend page with the author's posts
    |--------------------------------------------------------------------------
    |
    | Path on FRONTEND_URL used in emails (e.g. "your post has expired").
    |
    */

    'my_posts_path' => env('POSTS_MY_POSTS_PATH', '/profile/posts'),

];
