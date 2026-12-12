<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pre-moderation
    |--------------------------------------------------------------------------
    |
    | false: posts are published immediately; an admin can reject them later.
    | true:  publishing puts a post into "pending" until an admin activates it.
    |
    */

    'moderation' => (bool) env('POSTS_MODERATION', false),

    /*
    |--------------------------------------------------------------------------
    | Listing
    |--------------------------------------------------------------------------
    */

    'per_page' => 20,

    /*
    |--------------------------------------------------------------------------
    | View counter
    |--------------------------------------------------------------------------
    |
    | A view is counted once per viewer (user or IP) within this many minutes.
    |
    */

    'unique_view_minutes' => 60 * 24,

];
