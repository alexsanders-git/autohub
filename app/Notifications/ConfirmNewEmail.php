<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\FrontendLink;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;

/**
 * Sent to the new address when a user changes their email: the change applies after the link is opened.
 * Not queued, like the other auth emails, so the link arrives right away.
 */
class ConfirmNewEmail extends Notification
{
    use Queueable;

    public function __construct(public User $user) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) Config::get('auth.verification.expire', 60);
        $hash = sha1((string) $this->user->pending_email);

        // Frontend route: /confirm-email/{id}/{hash}?expires=...&signature=...
        // The frontend passes these values unchanged to GET /api/v1/auth/email/change/{id}/{hash}.
        $url = FrontendLink::signedRoute(
            'api.v1.auth.email-change.confirm',
            ['id' => $this->user->getKey(), 'hash' => $hash],
            "/confirm-email/{$this->user->getKey()}/{$hash}",
            $minutes,
        );

        return (new MailMessage)
            ->subject('Confirm your new email address')
            ->greeting('Hello, '.$this->user->first_name.'!')
            ->line('You asked to use this address for your '.config('app.name').' account.')
            ->action('Confirm email address', $url)
            ->line("The link is valid for {$minutes} minutes. Until then your current address keeps working.")
            ->line('If you did not ask for this, ignore this email.');
    }
}
