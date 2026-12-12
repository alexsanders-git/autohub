<?php

use App\Models\Post;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Post life cycle (see config/posts.php). In production the scheduler runs from cron:
| * * * * * php /path/to/artisan schedule:run
*/
Schedule::command('posts:archive-expired')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [Post::class]])->dailyAt('03:30');
