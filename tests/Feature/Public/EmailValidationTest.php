<?php

use App\Enums\ContactReason;
use App\Models\ContactRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

// These tests do a real DNS lookup (that's the point of the rule):
// gmail.com has MX records, and the .invalid TLD is reserved by RFC 2606
// to never resolve, so neither depends on a domain we don't control.

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('super_admin');
});

const UNKNOWN_DOMAIN_EMAIL = 'visitor@domaine-inexistant-zq81.invalid';

it('rejects a contact email whose domain does not exist, with a French message', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);

    $this->post('/fr/contact', [
        'name' => 'Bot',
        'email' => UNKNOWN_DOMAIN_EMAIL,
        'reason' => ContactReason::Question->value,
        'message' => 'Bonjour',
    ])->assertSessionHasErrors(['email' => 'Veuillez saisir une adresse e-mail valide.']);

    expect(ContactRequest::count())->toBe(0);
});

it('rejects a contact email whose domain does not exist, with an English message', function () {
    refreshApplicationWithLocale('en');
    config(['honeypot.enabled' => false]);

    $this->post('/en/contact', [
        'name' => 'Bot',
        'email' => UNKNOWN_DOMAIN_EMAIL,
        'reason' => ContactReason::Question->value,
        'message' => 'Hello',
    ])->assertSessionHasErrors(['email' => 'Please enter a valid email address.']);
});

it('accepts a contact email on a domain with real MX records', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();

    $this->post('/fr/contact', [
        'name' => 'Marie Dupont',
        'email' => 'marie.dupont@gmail.com',
        'reason' => ContactReason::Question->value,
        'message' => 'Bonjour',
    ])->assertSessionHasNoErrors();

    expect(ContactRequest::count())->toBe(1);
});

it('rejects a newsletter email whose domain does not exist', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);

    $this->post('/fr/newsletter', ['email' => UNKNOWN_DOMAIN_EMAIL])
        ->assertSessionHasErrors(['email' => 'Veuillez saisir une adresse e-mail valide.']);

    expect(NewsletterSubscriber::count())->toBe(0);
});

it('accepts a newsletter email on a domain with real MX records', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();

    $this->post('/fr/newsletter', ['email' => 'fan@gmail.com'])->assertSessionHasNoErrors();

    expect(NewsletterSubscriber::count())->toBe(1);
});

it('rejects a disposable email address on both forms, with a translated message', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);

    $this->post('/fr/newsletter', ['email' => 'visitor@yopmail.com'])
        ->assertSessionHasErrors(['email' => 'Les adresses e-mail jetables ne sont pas acceptées.']);

    $this->post('/fr/contact', [
        'name' => 'Bot',
        'email' => 'visitor@mailinator.com',
        'reason' => ContactReason::Question->value,
        'message' => 'Bonjour',
    ])->assertSessionHasErrors(['email' => 'Les adresses e-mail jetables ne sont pas acceptées.']);

    expect(NewsletterSubscriber::count())->toBe(0);
    expect(ContactRequest::count())->toBe(0);
});
