<?php

use App\Models\FaqItem;
use App\Models\Page;
use App\Services\Pages\PageBlocks;
use Database\Seeders\ContentPagesSeeder;

/**
 * Real editorial content, always seeded (dev/staging/prod) — see
 * ContentPagesSeeder and DatabaseSeeder. Without it, a fresh deploy would
 * go live with "a-propos"/"contact" 404ing (routes/web.php's own literal
 * routes) and empty "Informations sur le Bengal"/"Adoption" nav dropdowns.
 */
it('seeds the two pages routes/web.php depends on by exact slug', function () {
    // Must come before seeding: it rebuilds the whole application
    // container (tearDown + setUp), which would otherwise discard
    // anything seeded first. See tests/Pest.php.
    refreshApplicationWithLocale('fr');
    $this->seed(ContentPagesSeeder::class);

    expect(Page::where('slug', 'a-propos')->exists())->toBeTrue();
    expect(Page::where('slug', 'contact')->exists())->toBeTrue();

    $response = $this->get('/fr/a-propos');
    $response->assertOk();

    $response = $this->get('/fr/contact');
    $response->assertOk();
});

it('seeds every CMS page for both public menu dropdowns', function () {
    $this->seed(ContentPagesSeeder::class);

    // 5 race_info pages (characteristics, patterns/colors, personality,
    // diet, health) and 4 adoption-group pages (steps, introducing a
    // kitten, pricing, FAQ) — see ContentPagesSeeder::raceInfoPages()/
    // adoptionPages().
    expect(Page::where('menu_group', 'race_info')->count())->toBe(5);
    expect(Page::where('menu_group', 'adoption')->count())->toBe(4);
    expect(Page::where('slug', 'faq')->where('menu_group', 'adoption')->exists())->toBeTrue();
});

it('seeds real body content for every menu page, not placeholder text', function () {
    $this->seed(ContentPagesSeeder::class);

    $menuPages = Page::whereNotNull('menu_group')->get();

    foreach ($menuPages as $page) {
        expect($page->blocks[0]['type'])->toBe('rich_text');
        expect($page->blocks[0]['data']['html']['fr'])->not->toBeEmpty();
        expect($page->blocks[0]['data']['html']['en'])->not->toBeEmpty();
        expect($page->getTranslation('meta_description', 'fr'))->not->toBeEmpty();
    }

    // A real content bug (e.g. a copy/paste mistake reusing the same
    // paragraph everywhere) would collapse these to fewer distinct values.
    $bodies = $menuPages->map(fn (Page $page) => $page->blocks[0]['data']['html']['fr']);
    expect($bodies->unique())->toHaveCount($menuPages->count());
});

it('seeds the FAQ items with real answers', function () {
    $this->seed(ContentPagesSeeder::class);

    expect(FaqItem::count())->toBe(4);
    FaqItem::all()->each(function (FaqItem $item) {
        expect($item->getTranslation('answer', 'fr'))->not->toBeEmpty();
        expect($item->getTranslation('answer', 'en'))->not->toBeEmpty();
    });
});

it('is idempotent — safe to run more than once without duplicating content', function () {
    $this->seed(ContentPagesSeeder::class);
    $this->seed(ContentPagesSeeder::class);

    expect(Page::count())->toBe(14); // a-propos + contact + 5 race_info + 4 adoption + 3 legal
    expect(FaqItem::count())->toBe(4);
});

it('seeds the legal pages as unpublished drafts in the footer group', function () {
    $this->seed(ContentPagesSeeder::class);

    $legal = Page::where('menu_group', 'legal')->orderBy('order')->get();

    expect($legal->pluck('slug')->all())->toBe([
        'mentions-legales',
        'politique-de-confidentialite',
        'conditions-de-reservation',
    ]);
    // They carry "[À COMPLÉTER …]" placeholders only the client can fill
    // in — they must never go live straight from a deploy.
    $legal->each(fn (Page $page) => expect($page->is_published)->toBeFalse());
});

it('never republishes or overwrites a legal page the admin already edited', function () {
    $this->seed(ContentPagesSeeder::class);
    $page = Page::where('slug', 'mentions-legales')->first();
    $page->update(['is_published' => true, 'blocks' => [PageBlocks::richText(['fr' => '<p>Final</p>', 'en' => '<p>Final</p>'])]]);

    $this->seed(ContentPagesSeeder::class);

    $page->refresh();
    expect($page->is_published)->toBeTrue();
    expect($page->blocks[0]['data']['html']['fr'])->toBe('<p>Final</p>');
    expect(Page::where('menu_group', 'legal')->count())->toBe(3);
});

it('gives the about, contact and faq pages the sections they used to hardcode', function () {
    $this->seed(ContentPagesSeeder::class);

    $types = fn (string $slug) => array_column(Page::where('slug', $slug)->first()->blocks, 'type');

    expect($types('a-propos'))->toBe(['rich_text', 'testimonials', 'newsletter']);
    expect($types('contact'))->toBe(['rich_text', 'contact_form']);
    expect($types('faq'))->toBe(['rich_text', 'faq']);
});
