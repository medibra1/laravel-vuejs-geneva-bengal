<?php

namespace App\Notifications;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Double opt-in: sent right after a newsletter signup, before the address
 * counts as subscribed. Nothing else (welcome email, staff alert) happens
 * until the link is clicked — see Public\NewsletterController::confirm().
 *
 * On-demand (Notification::route('mail', ...)), same as
 * NewsletterSubscriptionConfirmedNotification. The link is built in
 * toMail(), where the notification's ->locale() is already active, so it
 * points at the visitor's /fr or /en URL.
 */
class NewsletterConfirmationRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Long enough for someone who checks their mail the next weekend;
     * signups left pending are pruned later anyway (see
     * NewsletterSubscriber::prunable()).
     */
    public const LINK_VALID_DAYS = 7;

    public function __construct(
        public NewsletterSubscriber $subscriber,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.newsletter_confirm_request.subject'))
            ->greeting(__('emails.newsletter_confirm_request.greeting'))
            ->line(__('emails.newsletter_confirm_request.line_confirm'))
            ->action(__('emails.newsletter_confirm_request.action_confirm'), $this->confirmationUrl())
            ->line(__('emails.newsletter_confirm_request.line_ignore', ['days' => self::LINK_VALID_DAYS]));
    }

    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute(
            'newsletter.confirm',
            now()->addDays(self::LINK_VALID_DAYS),
            ['subscriber' => $this->subscriber->id],
        );
    }
}
