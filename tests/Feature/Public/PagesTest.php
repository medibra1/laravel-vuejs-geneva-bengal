<?php

use App\Enums\PageBlockType;
use App\Models\Cat;
use App\Models\Color;
use App\Models\EditorUpload;
use App\Models\FaqItem;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Services\Pages\PageBlocks;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('shows the published a-propos page with testimonials', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create([
        'slug' => 'a-propos',
        'is_published' => true,
        'blocks' => [PageBlocks::richText(['fr' => '<p>Notre histoire</p>']), PageBlocks::make(PageBlockType::Testimonials)],
    ]);
    Testimonial::factory()->create(['is_published' => true]);
    Testimonial::factory()->create(['is_published' => false]);

    $response = $this->get('/fr/a-propos');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Public/Page')
        ->where('page.slug', 'a-propos')
        ->where('blocks.0.type', 'rich_text')
        ->where('blocks.1.type', 'testimonials')
        ->has('blocks.1.data.items', 1)
    );
});

it('shows the published contact page with the contact box', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create([
        'slug' => 'contact',
        'is_published' => true,
        'blocks' => [PageBlocks::make(PageBlockType::ContactForm)],
    ]);
    SiteSetting::set('address', '1209 Genève, Suisse');

    $response = $this->get('/fr/contact');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Public/Page')
        ->where('page.slug', 'contact')
        ->where('blocks.0.type', 'contact_form')
        ->where('prefilledCat', null)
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

    Page::factory()->create([
        'slug' => 'faq',
        'menu_group' => 'adoption',
        'is_published' => true,
        'blocks' => [PageBlocks::make(PageBlockType::Faq)],
    ]);
    FaqItem::factory()->create([
        'question' => ['fr' => 'Livrez-vous à l\'international ?', 'en' => 'Do you ship internationally?'],
        'answer' => ['fr' => 'Oui, sous conditions.', 'en' => 'Yes, under conditions.'],
    ]);

    $response = $this->get('/fr/pages/faq');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Public/Page')
        ->has('blocks.0.data.items', 1)
        ->where('blocks.0.data.items.0.question', 'Livrez-vous à l\'international ?')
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

it('passes the intro, cover and published sibling pages of the same menu group', function () {
    refreshApplicationWithLocale('fr');

    $first = Page::factory()->create(['menu_group' => 'race_info', 'order' => 1, 'title' => ['fr' => 'Origines', 'en' => 'Origins']]);
    $current = Page::factory()->create([
        'menu_group' => 'race_info',
        'order' => 2,
        'title' => ['fr' => 'Couleurs', 'en' => 'Colours'],
        'intro' => ['fr' => 'Une robe unique', 'en' => 'A unique coat'],
    ]);
    Page::factory()->create(['menu_group' => 'race_info', 'order' => 3, 'is_published' => false]);
    Page::factory()->create(['menu_group' => 'adoption', 'order' => 1]);

    $response = $this->get('/fr/pages/'.$current->slug);

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('page.intro', 'Une robe unique')
        ->where('page.cover', null)
        ->has('siblings', 2)
        ->where('siblings.0.slug', $first->slug)
        ->where('siblings.1.slug', $current->slug)
        ->missing('preview')
    );
});

it('passes no siblings for a page outside any menu group', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create(['slug' => 'a-propos', 'menu_group' => null]);

    $this->get('/fr/a-propos')->assertInertia(fn ($page) => $page->has('siblings', 0));
});

it('resolves block texts in the current locale, falling back to French', function () {
    refreshApplicationWithLocale('en');

    $page = Page::factory()->create([
        'menu_group' => null,
        'blocks' => [
            PageBlocks::make(PageBlockType::CallToAction, [
                'title' => ['fr' => 'Réservez', 'en' => 'Book now'],
                'text' => ['fr' => 'Texte seulement en français', 'en' => ''],
                'button_label' => ['fr' => 'Voir', 'en' => 'See'],
                'button_url' => ['fr' => '/fr/chatons-disponibles', 'en' => '/en/available-kittens'],
            ]),
        ],
    ]);

    $this->get('/en/pages/'.$page->slug)->assertInertia(fn ($inertia) => $inertia
        ->where('blocks.0.data.title', 'Book now')
        ->where('blocks.0.data.text', 'Texte seulement en français')
        ->where('blocks.0.data.button_url', '/en/available-kittens')
    );
});

it('lists only available kittens of the chosen color in a kittens block, up to its limit', function () {
    refreshApplicationWithLocale('fr');

    $brown = Color::factory()->create(['name' => 'Brown']);
    $silver = Color::factory()->create(['name' => 'Silver']);
    foreach (range(1, 3) as $i) {
        Cat::factory()->create(['type' => 'chaton', 'color_id' => $brown->id])->setStatus('disponible');
    }
    Cat::factory()->create(['type' => 'chaton', 'color_id' => $silver->id])->setStatus('disponible');
    Cat::factory()->create(['type' => 'chaton', 'color_id' => $brown->id])->setStatus('adopte');

    $page = Page::factory()->create([
        'blocks' => [PageBlocks::make(PageBlockType::Cats, ['title' => ['fr' => 'Nos brown', 'en' => ''], 'color_id' => $brown->id, 'limit' => 2])],
    ]);

    $this->get('/fr/pages/'.$page->slug)->assertInertia(fn ($inertia) => $inertia
        ->where('blocks.0.data.title', 'Nos brown')
        ->where('blocks.0.data.color.name', 'Brown')
        ->has('blocks.0.data.cats', 2)
    );
});

it('turns image block media ids into URLs and skips images that no longer exist', function () {
    Storage::fake('public');
    refreshApplicationWithLocale('fr');

    $upload = EditorUpload::create();
    $media = $upload->addMedia(UploadedFile::fake()->image('chat.jpg', 1200, 800))->toMediaCollection('editor-uploads');

    $page = Page::factory()->create([
        'blocks' => [
            PageBlocks::make(PageBlockType::ImageText, [
                'title' => ['fr' => 'Titre', 'en' => ''],
                'html' => ['fr' => '<p>Texte</p>', 'en' => ''],
                'media_id' => $media->id,
                'image_position' => 'right',
            ]),
            PageBlocks::make(PageBlockType::Gallery, ['title' => ['fr' => '', 'en' => ''], 'media_ids' => [$media->id, 999999]]),
        ],
    ]);

    $this->get('/fr/pages/'.$page->slug)->assertInertia(fn ($inertia) => $inertia
        ->where('blocks.0.data.image.url', $media->getUrl())
        ->whereNot('blocks.0.data.image.md_url', null)
        ->where('blocks.0.data.image_position', 'right')
        ->has('blocks.1.data.images', 1)
    );
});

it('preselects the waiting list on the contact page, with the color asked for', function () {
    refreshApplicationWithLocale('fr');

    Page::factory()->create([
        'slug' => 'contact',
        'is_published' => true,
        'blocks' => [PageBlocks::make(PageBlockType::ContactForm)],
    ]);
    $silver = Color::factory()->create(['name' => 'Silver']);

    $this->get('/fr/contact?raison=liste-attente&couleur='.$silver->slug)
        ->assertInertia(fn ($page) => $page->where('prefilledWaitingList.color', 'Silver'));

    $this->get('/fr/contact?raison=liste-attente')
        ->assertInertia(fn ($page) => $page->where('prefilledWaitingList.color', null));

    $this->get('/fr/contact')
        ->assertInertia(fn ($page) => $page->where('prefilledWaitingList', null));
});
