<?php

use App\Enums\PageBlockType;
use App\Models\FaqItem;
use App\Models\Page;
use App\Services\Pages\PageBlocks;
use Database\Seeders\ContentPagesSeeder;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The seeder attaches real photos (covers, image blocks): copy them to a
 * fake disk, never into the real storage/app/public, and skip generating
 * their responsive sizes — that takes minutes per run and is
 * medialibrary's job, not what these tests check.
 */
beforeEach(function () {
    Storage::fake('public');
    $this->mock(FileManipulator::class)->shouldReceive('createDerivedFiles');
});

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

it('seeds a full layout for every menu page: intro, cover photo and blocks', function () {
    $this->seed(ContentPagesSeeder::class);

    $menuPages = Page::whereNotNull('menu_group')->where('menu_group', '!=', 'legal')->get();

    foreach ($menuPages as $page) {
        expect($page->getTranslation('intro', 'fr'))->not->toBeEmpty();
        expect($page->getTranslation('intro', 'en'))->not->toBeEmpty();
        expect($page->getTranslation('meta_description', 'fr'))->not->toBeEmpty();
        expect($page->hasMedia('cover'))->toBeTrue();
        expect($page->blocks)->not->toBeEmpty();
    }

    // A real content bug (e.g. a copy/paste mistake reusing the same intro
    // everywhere) would collapse these to fewer distinct values.
    $intros = $menuPages->map(fn (Page $page) => $page->getTranslation('intro', 'fr'));
    expect($intros->unique())->toHaveCount($menuPages->count());
});

it('fills every text in both languages and points every image block at a real upload', function () {
    $this->seed(ContentPagesSeeder::class);

    foreach (Page::where('menu_group', '!=', 'legal')->orWhereNull('menu_group')->get() as $page) {
        foreach ($page->blocks as $block) {
            foreach (['html', 'title', 'text', 'button_label', 'button_url'] as $field) {
                if (isset($block['data'][$field]) && $block['data'][$field]['fr'] !== '') {
                    expect($block['data'][$field]['en'])->not->toBeEmpty("{$page->slug}: {$block['type']}.{$field} has no English text");
                }
            }

            if ($block['type'] === 'image_text') {
                expect(Media::find($block['data']['media_id']))->not->toBeNull();
            }
        }
    }
});

it('links call-to-action buttons to the page of the matching language', function () {
    $this->seed(ContentPagesSeeder::class);

    $cta = collect(Page::where('slug', 'a-propos')->first()->blocks)->firstWhere('type', 'cta');

    expect($cta['data']['button_url'])->toBe(['fr' => '/fr/chatons-disponibles', 'en' => '/en/chatons-disponibles']);
});

it('upgrades a page still in its original single-text layout', function () {
    // The FAQ page exactly as the seeder first created it, before blocks
    // had a layout of their own (fingerprint in LEGACY_LAYOUTS).
    $page = Page::create([
        'slug' => 'faq',
        'menu_group' => 'adoption',
        'order' => 3,
        'title' => ['fr' => 'FAQ', 'en' => 'FAQ'],
        'blocks' => [
            PageBlocks::richText([
                'fr' => "<p>Vous avez une question sur nos chatons ou le processus d'adoption ? Vous trouverez peut-être déjà la réponse ci-dessous.</p>",
                'en' => '<p>Have a question about our kittens or the adoption process? You might already find the answer below.</p>',
            ]),
            PageBlocks::make(PageBlockType::Faq, ['title' => ['fr' => '', 'en' => '']]),
        ],
        'is_published' => true,
    ]);

    $this->seed(ContentPagesSeeder::class);

    $page->refresh();
    expect(array_column($page->blocks, 'type'))->toBe(['faq', 'cta']);
    expect($page->getTranslation('intro', 'fr'))->toStartWith('Vous avez une question');
    expect($page->hasMedia('cover'))->toBeTrue();
});

it('never touches a page whose text the admin already edited', function () {
    $page = Page::create([
        'slug' => 'faq',
        'title' => ['fr' => 'FAQ', 'en' => 'FAQ'],
        'blocks' => [
            PageBlocks::richText(['fr' => '<p>Texte revu par le client.</p>', 'en' => '<p>Edited.</p>']),
            PageBlocks::make(PageBlockType::Faq, ['title' => ['fr' => '', 'en' => '']]),
        ],
        'is_published' => true,
    ]);

    $this->seed(ContentPagesSeeder::class);

    $page->refresh();
    expect(array_column($page->blocks, 'type'))->toBe(['rich_text', 'faq']);
    expect($page->blocks[0]['data']['html']['fr'])->toBe('<p>Texte revu par le client.</p>');
    expect($page->hasMedia('cover'))->toBeFalse();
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

it('keeps the sections the about, contact and faq pages depend on', function () {
    $this->seed(ContentPagesSeeder::class);

    $types = fn (string $slug) => array_column(Page::where('slug', $slug)->first()->blocks, 'type');

    expect($types('a-propos'))->toContain('testimonials', 'newsletter');
    expect($types('contact'))->toContain('contact_form');
    expect($types('faq'))->toContain('faq');
});
