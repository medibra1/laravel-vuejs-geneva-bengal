<?php

use App\Enums\SiteFeature;
use App\Models\NewsletterSubscriber;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\NewNewsletterSubscriberNotification;
use App\Notifications\NewsletterConfirmationRequestNotification;
use App\Notifications\NewsletterSubscriptionConfirmedNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

/**
 * Module switches from the admin Settings screen — see SiteFeature and
 * EnsureFeatureEnabled.
 */
beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('super_admin');
    config(['honeypot.enabled' => false]);
});

function switchOff(SiteFeature $feature): void
{
    SiteSetting::set($feature->value, false);
}

it('treats every module as on until a switch has been saved', function () {
    expect(collect(SiteFeature::cases())->every(fn (SiteFeature $feature) => $feature->enabled()))->toBeTrue();
    expect(SiteFeature::states())->each->toBeTrue();
});

it('shares the switches with every public page', function () {
    switchOff(SiteFeature::LittersPage);

    $this->get('/fr')->assertInertia(fn ($page) => $page
        ->where('features.littersPage', false)
        ->where('features.breedersPage', true)
        ->where('features.newsletter', true)
        ->where('features.newsletterDoubleOptIn', true)
        ->where('features.onlineDeposits', true));
});

it('404s the litters and breeders pages once switched off', function () {
    $this->get('/fr/portees-prevues')->assertOk();
    $this->get('/fr/nos-chats-reproducteurs')->assertOk();

    switchOff(SiteFeature::LittersPage);
    switchOff(SiteFeature::BreedersPage);

    $this->get('/fr/portees-prevues')->assertNotFound();
    $this->get('/fr/nos-chats-reproducteurs')->assertNotFound();
});

it('drops switched-off pages from the sitemap', function () {
    switchOff(SiteFeature::LittersPage);
    switchOff(SiteFeature::BreedersPage);

    $xml = $this->get('/sitemap.xml')->getContent();

    expect($xml)->not->toContain('/portees-prevues');
    expect($xml)->not->toContain('/nos-chats-reproducteurs');
    expect($xml)->toContain('<loc>'.url('/fr/galerie').'</loc>');
});

it('closes the deposit endpoints once online deposits are switched off', function () {
    switchOff(SiteFeature::OnlineDeposits);

    $this->post('/fr/deposits', ['name' => 'Marie', 'email' => 'marie@gmail.com'])->assertNotFound();
    $this->postJson('/fr/deposits/confirm-intent', ['name' => 'Marie', 'email' => 'marie@gmail.com'])->assertNotFound();
});

it('refuses newsletter signups once the newsletter is switched off, but keeps the unsubscribe link working', function () {
    $subscriber = NewsletterSubscriber::factory()->create();
    switchOff(SiteFeature::Newsletter);

    $this->post('/fr/newsletter', ['email' => 'fan@gmail.com'])->assertNotFound();
    expect(NewsletterSubscriber::where('email', 'fan@gmail.com')->exists())->toBeFalse();

    $this->get("/fr/newsletter/unsubscribe/{$subscriber->unsubscribe_token}")->assertOk();
    expect($subscriber->fresh()->isUnsubscribed())->toBeTrue();
});

it('subscribes straight away when double opt-in is switched off', function () {
    Notification::fake();
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('admin');
    switchOff(SiteFeature::NewsletterDoubleOptIn);

    $response = $this->post('/fr/newsletter', ['email' => 'fan@gmail.com']);

    $response->assertRedirect()->assertSessionHas('success', 'Merci, vous êtes maintenant inscrit à notre infolettre.');
    $subscriber = NewsletterSubscriber::where('email', 'fan@gmail.com')->sole();
    expect($subscriber->isConfirmed())->toBeTrue();
    expect($subscriber->unsubscribe_token)->not->toBeNull();
    Notification::assertSentOnDemandTimes(NewsletterConfirmationRequestNotification::class, 0);
    Notification::assertSentOnDemand(
        NewsletterSubscriptionConfirmedNotification::class,
        fn ($notification, array $channels, object $notifiable) => $notifiable->routes['mail'] === 'fan@gmail.com',
    );
    Notification::assertSentTo($admin, NewNewsletterSubscriberNotification::class);
});

it('resubscribes someone who had unsubscribed without a new confirmation when double opt-in is off', function () {
    Notification::fake();
    $subscriber = NewsletterSubscriber::factory()->unsubscribed()->create(['email' => 'fan@gmail.com']);
    switchOff(SiteFeature::NewsletterDoubleOptIn);

    $this->post('/fr/newsletter', ['email' => 'fan@gmail.com'])->assertRedirect();

    $subscriber->refresh();
    expect($subscriber->isUnsubscribed())->toBeFalse();
    expect($subscriber->isConfirmed())->toBeTrue();
    Notification::assertSentOnDemandTimes(NewsletterSubscriptionConfirmedNotification::class, 1);
});

it('does nothing for an address already active, whatever the double opt-in switch', function () {
    Notification::fake();
    NewsletterSubscriber::factory()->create(['email' => 'fan@gmail.com']);
    switchOff(SiteFeature::NewsletterDoubleOptIn);

    $this->post('/fr/newsletter', ['email' => 'fan@gmail.com'])->assertRedirect();

    Notification::assertNothingSent();
});

it('lets a super_admin switch modules on and off from the settings form', function () {
    $superAdmin = User::factory()->create(['email_verified_at' => now()]);
    $superAdmin->assignRole('super_admin');

    $this->actingAs($superAdmin)->get(route('admin.settings.edit'))
        ->assertInertia(fn ($page) => $page->where('features.feature_newsletter_double_opt_in', true));

    // A multipart form posts booleans as "0"/"1".
    $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
        'features' => [
            'feature_newsletter_double_opt_in' => '0',
            'feature_litters_page' => '0',
            'feature_online_deposits' => '1',
        ],
    ])->assertRedirect(route('admin.settings.edit'));

    expect(SiteFeature::NewsletterDoubleOptIn->enabled())->toBeFalse();
    expect(SiteFeature::LittersPage->enabled())->toBeFalse();
    expect(SiteFeature::OnlineDeposits->enabled())->toBeTrue();
    expect(SiteSetting::get('feature_litters_page'))->toBeFalse();

    // A switch left out of the request keeps its value.
    $this->actingAs($superAdmin)->put(route('admin.settings.update'), ['address' => 'Genève']);
    expect(SiteFeature::LittersPage->enabled())->toBeFalse();
});

it('rejects an unknown module key', function () {
    $superAdmin = User::factory()->create(['email_verified_at' => now()]);
    $superAdmin->assignRole('super_admin');

    $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
        'features' => ['feature_unknown' => '1'],
    ])->assertSessionHasErrors('features');
});
