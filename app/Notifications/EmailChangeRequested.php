<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Security notice to the current address: someone asked to move the account to another email.
 */
class EmailChangeRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $newEmail) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your email address is being changed')
            ->greeting('Hello, '.$notifiable->first_name.'!')
            ->line('We received a request to change the email of your '.config('app.name').' account to '.$this->newEmail.'.')
            ->line('The change applies only after it is confirmed from the new address.')
            ->line('If it was not you, change your password right away.');
    }
}
