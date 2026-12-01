<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreNewsletterSubscriberRequest;
use App\Models\NewsletterSubscriber;
use App\Notifications\Concerns\NotifiesStaff;
use App\Notifications\NewNewsletterSubscriberNotification;
use App\Notifications\NewsletterConfirmationRequestNotification;
use App\Notifications\NewsletterSubscriptionConfirmedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NewsletterController extends Controller
{
    use NotifiesStaff;

    /**
     * Double opt-in: a signup only records a pending subscriber and emails
     * a confirmation link. Staff alerts and the welcome email wait for
     * confirm(), so an address typed by a bot or by someone else never
     * triggers anything beyond that single confirmation request.
     *
     * Always answers with the same message, whatever the state of that
     * address, so the form can't be used to probe who is subscribed.
     */
    public function store(StoreNewsletterSubscriberRequest $request): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $request->validated('email')]);
        $alreadyActive = $subscriber->exists && $subscriber->isConfirmed() && ! $subscriber->isUnsubscribed();

        if (! $alreadyActive) {
            $subscriber->unsubscribe_token ??= Str::random(48);
            // Coming back after unsubscribing means proving ownership again.
            if ($subscriber->isUnsubscribed()) {
                $subscriber->confirmed_at = null;
                $subscriber->unsubscribed_at = null;
            }
            $subscriber->save();

            // ->locale() captures the visitor's current locale now and
            // carries it through the notification queue job — see the same
            // comment in Public\ContactController::store().
            Notification::route('mail', $subscriber->email)
                ->notify((new NewsletterConfirmationRequestNotification($subscriber))->locale(app()->getLocale()));
        }

        return back()->with('success', __('Please check your inbox to confirm your subscription.'));
    }

    /**
     * Target of the signed link in NewsletterConfirmationRequestNotification.
     * Renders a page in every case (expired/tampered link included) rather
     * than a bare 403/404. Idempotent: a second click (or a mail scanner
     * opening the link first) neither re-notifies staff nor re-sends the
     * welcome email.
     */
    public function confirm(Request $request, int $subscriber): Response
    {
        $model = $request->hasValidSignature() ? NewsletterSubscriber::find($subscriber) : null;

        if ($model === null) {
            return Inertia::render('Public/NewsletterConfirmed', ['status' => 'invalid']);
        }

        if (! $model->isConfirmed()) {
            $model->update(['confirmed_at' => now(), 'unsubscribed_at' => null]);

            Notification::send($this->activeStaff(), new NewNewsletterSubscriberNotification($model));
            Notification::route('mail', $model->email)
                ->notify((new NewsletterSubscriptionConfirmedNotification($model))->locale(app()->getLocale()));
        }

        return Inertia::render('Public/NewsletterConfirmed', ['status' => 'confirmed']);
    }

    /**
     * Always renders the same confirmation page, whether the token matched
     * or not, rather than a 404 (an expired/mistyped link shouldn't look
     * broken to the visitor).
     */
    public function unsubscribe(string $token): Response
    {
        $subscriber = NewsletterSubscriber::where('unsubscribe_token', $token)->first();

        if ($subscriber && ! $subscriber->isUnsubscribed()) {
            $subscriber->update(['unsubscribed_at' => now()]);
        }

        return Inertia::render('Public/NewsletterUnsubscribed', [
            'found' => $subscriber !== null,
        ]);
    }
}
