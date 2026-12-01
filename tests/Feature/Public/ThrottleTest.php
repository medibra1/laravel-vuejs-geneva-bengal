<?php

use App\Enums\ContactReason;
use App\Models\ContactRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('super_admin');
});

function contactPayload(int $i): array
{
    return [
        'name' => "Visitor {$i}",
        'email' => "visitor{$i}@example.com",
        'reason' => ContactReason::Question->value,
        'message' => 'Bonjour',
    ];
}

it('blocks a 4th contact message within the hour from the same IP', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();

    foreach (range(1, 3) as $i) {
        $this->post('/fr/contact', contactPayload($i))->assertRedirect();
    }

    // Inertia request: sent back with a translated error, not a raw 429 page.
    $this->from('/fr/contact')
        ->withHeader('X-Inertia', 'true')
        ->post('/fr/contact', contactPayload(4))
        ->assertRedirect('/fr/contact')
        ->assertSessionHas('error', 'Trop de tentatives. Veuillez réessayer plus tard.')
        // Inertia's middleware reshapes the error bag, so only its presence
        // is checked here — it's what makes useForm fire onError.
        ->assertSessionHas('errors');

    // Plain request: standard 429. withHeader() sticks to later requests,
    // hence the flush.
    $this->flushHeaders()->post('/fr/contact', contactPayload(5))->assertStatus(429);

    expect(ContactRequest::count())->toBe(3);
});

it('blocks a 6th newsletter signup within the hour from the same IP', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();

    foreach (range(1, 5) as $i) {
        $this->post('/fr/newsletter', ['email' => "fan{$i}@example.com"])->assertRedirect();
    }

    $this->post('/fr/newsletter', ['email' => 'fan6@example.com'])->assertStatus(429);

    expect(NewsletterSubscriber::count())->toBe(5);
});

it('lets the visitor submit again once the hour has passed', function () {
    refreshApplicationWithLocale('fr');
    config(['honeypot.enabled' => false]);
    Notification::fake();

    foreach (range(1, 3) as $i) {
        $this->post('/fr/contact', contactPayload($i));
    }
    $this->post('/fr/contact', contactPayload(4))->assertStatus(429);

    $this->travel(61)->minutes();

    $this->post('/fr/contact', contactPayload(5))->assertRedirect();
    expect(ContactRequest::count())->toBe(4);
});
