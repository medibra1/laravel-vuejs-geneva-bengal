<?php

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\NewNewsletterSubscriberNotification;
use App\Notifications\NewsletterConfirmationRequestNotification;
use App\Notifications\NewsletterSubscriptionConfirmedNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\Honeypot\Honeypot;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // confirm() notifies active staff — see NotifiesStaff — which looks
    // these roles up.
    Role::findOrCreate('admin');
    Role::findOrCreate('super_admin');
});

function newsletterAdmin(): User
{
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('admin');

    return $admin;
}

it('records a signup as pending and only emails a confirmation link (double opt-in)', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();
    $admin = newsletterAdmin();

    $response = $this->post('/fr/newsletter', ['email' => 'fan@gmail.com']);

    $response->assertRedirect()->assertSessionHas('success', 'Merci ! Vérifiez votre boîte mail pour confirmer votre inscription.');
    $subscriber = NewsletterSubscriber::where('email', 'fan@gmail.com')->sole();
    expect($subscriber->isConfirmed())->toBeFalse();
    expect($subscriber->unsubscribe_token)->not->toBeNull();
    Notification::assertSentOnDemand(
        NewsletterConfirmationRequestNotification::class,
        fn ($notification, array $channels, object $notifiable) => $notifiable->routes['mail'] === 'fan@gmail.com'
            && $notification->locale === 'fr',
    );
    // Nothing else until the link is clicked.
    Notification::assertNotSentTo($admin, NewNewsletterSubscriberNotification::class);
    Notification::assertSentOnDemandTimes(NewsletterSubscriptionConfirmedNotification::class, 0);
});

it('does nothing for an address that is already confirmed and active', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();
    NewsletterSubscriber::factory()->create(['email' => 'fan@gmail.com']);

    $response = $this->post('/fr/newsletter', ['email' => 'fan@gmail.com']);

    // Same message as a new signup, so the form can't reveal who subscribed.
    $response->assertRedirect()->assertSessionHas('success', 'Merci ! Vérifiez votre boîte mail pour confirmer votre inscription.');
    expect(NewsletterSubscriber::where('email', 'fan@gmail.com')->count())->toBe(1);
    Notification::assertNothingSent();
});

it('sends a fresh confirmation link to an address still pending', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();
    NewsletterSubscriber::factory()->pending()->create(['email' => 'fan@gmail.com']);

    $this->post('/fr/newsletter', ['email' => 'fan@gmail.com'])->assertRedirect();

    expect(NewsletterSubscriber::where('email', 'fan@gmail.com')->count())->toBe(1);
    Notification::assertSentOnDemand(NewsletterConfirmationRequestNotification::class);
});

it('makes someone who had unsubscribed confirm again before being resubscribed', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();
    $admin = newsletterAdmin();
    NewsletterSubscriber::factory()->unsubscribed()->create(['email' => 'fan@gmail.com']);

    $this->post('/fr/newsletter', ['email' => 'fan@gmail.com'])->assertRedirect();

    $subscriber = NewsletterSubscriber::where('email', 'fan@gmail.com')->sole();
    expect($subscriber->isUnsubscribed())->toBeFalse();
    expect($subscriber->isConfirmed())->toBeFalse();
    Notification::assertSentOnDemand(NewsletterConfirmationRequestNotification::class);
    Notification::assertNotSentTo($admin, NewNewsletterSubscriberNotification::class);
});

it('confirms through the emailed link, then notifies staff and sends the welcome email', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();
    $admin = newsletterAdmin();

    $this->post('/fr/newsletter', ['email' => 'fan@gmail.com']);
    $url = null;
    Notification::assertSentOnDemand(NewsletterConfirmationRequestNotification::class, function ($notification) use (&$url) {
        $url = $notification->confirmationUrl();

        return true;
    });
    expect($url)->toContain('/fr/newsletter/confirm/');

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Public/NewsletterConfirmed')->where('status', 'confirmed'));

    expect(NewsletterSubscriber::where('email', 'fan@gmail.com')->sole()->isConfirmed())->toBeTrue();
    Notification::assertSentTo($admin, NewNewsletterSubscriberNotification::class);
    Notification::assertSentOnDemand(
        NewsletterSubscriptionConfirmedNotification::class,
        fn ($notification, array $channels, object $notifiable) => $notifiable->routes['mail'] === 'fan@gmail.com',
    );
});

it('does not notify twice when the confirmation link is opened again', function () {
    refreshApplicationWithLocale('fr');
    Notification::fake();
    $admin = newsletterAdmin();
    $subscriber = NewsletterSubscriber::factory()->pending()->create();
    $url = (new NewsletterConfirmationRequestNotification($subscriber))->confirmationUrl();

    $this->get($url)->assertOk();
    $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->where('status', 'confirmed'));

    Notification::assertSentToTimes($admin, NewNewsletterSubscriberNotification::class, 1);
    Notification::assertSentOnDemandTimes(NewsletterSubscriptionConfirmedNotification::class, 1);
});

it('rejects an expired or tampered confirmation link without confirming', function () {
    refreshApplicationWithLocale('fr');
    Notification::fake();
    $subscriber = NewsletterSubscriber::factory()->pending()->create();
    $url = (new NewsletterConfirmationRequestNotification($subscriber))->confirmationUrl();

    $this->get($url.'x')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Public/NewsletterConfirmed')->where('status', 'invalid'));

    $this->travel(NewsletterConfirmationRequestNotification::LINK_VALID_DAYS + 1)->days();
    $this->get($url)->assertInertia(fn ($page) => $page->where('status', 'invalid'));

    expect($subscriber->fresh()->isConfirmed())->toBeFalse();
    Notification::assertNothingSent();
});

it('prunes signups never confirmed after the retention period, and only those', function () {
    $oldPending = NewsletterSubscriber::factory()->pending()->create(['created_at' => now()->subDays(NewsletterSubscriber::PENDING_RETENTION_DAYS + 1)]);
    $recentPending = NewsletterSubscriber::factory()->pending()->create(['created_at' => now()->subDays(2)]);
    $oldConfirmed = NewsletterSubscriber::factory()->create(['created_at' => now()->subYear()]);

    $this->artisan('model:prune', ['--model' => [NewsletterSubscriber::class]])->assertSuccessful();

    expect(NewsletterSubscriber::find($oldPending->id))->toBeNull();
    expect(NewsletterSubscriber::find($recentPending->id))->not->toBeNull();
    expect(NewsletterSubscriber::find($oldConfirmed->id))->not->toBeNull();
});

it('validates the email field', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);

    $response = $this->post('/fr/newsletter', ['email' => 'not-an-email']);

    $response->assertSessionHasErrors('email');
});

it('accepts a normal signup carrying an empty honeypot and an elapsed timestamp', function () {
    refreshApplicationWithLocale('fr');
    Notification::fake();

    $honeypot = app(Honeypot::class);
    $validFrom = $honeypot->encryptedValidFrom();
    $this->travel(5)->seconds();

    $response = $this->post('/fr/newsletter', [
        'email' => 'fan@gmail.com',
        $honeypot->nameFieldName() => '',
        $honeypot->validFromFieldName() => $validFrom,
    ]);

    $response->assertRedirect();
    expect(NewsletterSubscriber::where('email', 'fan@gmail.com')->exists())->toBeTrue();
});

it('discards a direct POST that omits the honeypot fields entirely', function () {
    refreshApplicationWithLocale('fr');
    Notification::fake();

    $response = $this->post('/fr/newsletter', ['email' => 'bot@gmail.com']);

    $response->assertOk();
    expect(NewsletterSubscriber::count())->toBe(0);
    Notification::assertNothingSent();
});

it('discards a signup whose honeypot field was filled in', function () {
    refreshApplicationWithLocale('fr');

    $honeypot = app(Honeypot::class);
    $validFrom = $honeypot->encryptedValidFrom();
    $this->travel(5)->seconds();

    $response = $this->post('/fr/newsletter', [
        'email' => 'bot@gmail.com',
        $honeypot->nameFieldName() => 'i-am-a-bot',
        $honeypot->validFromFieldName() => $validFrom,
    ]);

    $response->assertOk();
    expect(NewsletterSubscriber::count())->toBe(0);
});

it('unsubscribes a subscriber via their token link', function () {
    refreshApplicationWithLocale('fr');
    $subscriber = NewsletterSubscriber::factory()->create(['unsubscribe_token' => 'valid-token']);

    $response = $this->get('/fr/newsletter/unsubscribe/valid-token');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Public/NewsletterUnsubscribed')->where('found', true));
    expect($subscriber->fresh()->isUnsubscribed())->toBeTrue();
});

it('renders the same confirmation page for an unknown token', function () {
    refreshApplicationWithLocale('fr');

    $response = $this->get('/fr/newsletter/unsubscribe/does-not-exist');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Public/NewsletterUnsubscribed')->where('found', false));
});
