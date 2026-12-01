<?php

use App\Models\FaqItem;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\Testimonial;

it('shows the published a-propos page with testimonials', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create(['slug' => 'a-propos', 'is_published' => true]);
    Testimonial::factory()->create(['is_published' => true]);

    $response = $this->get('/fr/a-propos');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Public/Page')
        ->where('page.slug', 'a-propos')
        ->has('testimonials', 1)
    );
});

it('shows the published contact page with the contact box', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create(['slug' => 'contact', 'is_published' => true]);
    SiteSetting::set('address', '1209 Genève, Suisse');

    $response = $this->get('/fr/contact');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Public/Page')
        ->where('page.slug', 'contact')
        ->where('address', '1209 Genève, Suisse')
    );
});

it('shares the site address on every public page, not just contact', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create(['slug' => 'a-propos', 'is_published' => true]);
    SiteSetting::set('address', '1209 Genève, Suisse');

    $response = $this->get('/fr/a-propos');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Public/Page')
        ->where('address', '1209 Genève, Suisse')
    );
});

it('shows the published faq page with faq items', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create(['slug' => 'faq', 'menu_group' => 'adoption', 'is_published' => true]);
    FaqItem::factory()->create([
        'question' => ['fr' => 'Livrez-vous à l\'international ?', 'en' => 'Do you ship internationally?'],
        'answer' => ['fr' => 'Oui, sous conditions.', 'en' => 'Yes, under conditions.'],
    ]);

    $response = $this->get('/fr/pages/faq');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Public/Page')
        ->has('faqItems', 1)
        ->where('faqItems.0.question', 'Livrez-vous à l\'international ?')
    );
});

it('404s on an unpublished page', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create(['slug' => 'a-propos', 'is_published' => false]);

    $response = $this->get('/fr/a-propos');

    $response->assertNotFound();
});

it('shares published legal pages for the footer and hides drafts', function () {
    refreshApplicationWithLocale('fr');
    Page::factory()->create(['slug' => 'contact', 'is_published' => true]);
    Page::factory()->create(['slug' => 'mentions-legales', 'menu_group' => 'legal', 'is_published' => true]);
    Page::factory()->create(['slug' => 'conditions-de-reservation', 'menu_group' => 'legal', 'is_published' => false]);

    $this->get('/fr/contact')->assertInertia(fn ($page) => $page
        ->where('menuPages', fn ($pages) => collect($pages)->pluck('slug')->all() === ['mentions-legales'])
    );

    $this->get('/fr/pages/conditions-de-reservation')->assertNotFound();
});
