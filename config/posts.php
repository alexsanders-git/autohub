<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pre-moderation
    |--------------------------------------------------------------------------
    |
    | false: posts are published immediately; an admin can reject them later.
    | true:  when an author publishes a post it goes to "pending" until an
    |        admin activates it in the admin panel.
    |
    */

    'moderation' => (bool) env('POSTS_MODERATION', false),

];
