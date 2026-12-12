<?php

namespace App\Notifications;

use App\Models\Post;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the author when their post has been archived because it expired.
 */
class PostExpired extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Post $post) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $baseUrl = config('app.frontend_url') ?: config('app.url');

        return (new MailMessage)
            ->subject('Your post has expired: '.$this->post->title)
            ->greeting('Hello, '.$notifiable->first_name.'!')
            ->line('Your post "'.$this->post->title.'" was published '.config('posts.active_days').' days ago and has been moved to the archive.')
            ->line('If the vehicle is still for sale, renew the post and it will be shown in search again.')
            ->action('Renew the post', rtrim($baseUrl, '/').config('posts.my_posts_path'))
            ->line('If you have already sold it, mark it as sold or simply ignore this email.');
    }
}
