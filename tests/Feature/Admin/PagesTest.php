<?php

use App\Enums\PageBlockType;
use App\Models\EditorUpload;
use App\Models\Page;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

/**
 * A rich-text block as the admin form submits it.
 *
 * @return array<string, mixed>
 */
function textBlock(string $fr, string $en = ''): array
{
    return ['id' => 'block-'.md5($fr.$en), 'type' => 'rich_text', 'data' => ['html' => ['fr' => $fr, 'en' => $en]]];
}

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('super_admin');
});

it('redirects guests to login', function () {
    $response = $this->get(route('admin.pages.index'));

    $response->assertRedirect(route('login'));
});

it('denies users without the admin or super_admin role', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $response = $this->actingAs($user)->get(route('admin.pages.index'));

    $response->assertForbidden();
});

it('lets an admin list pages', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');
    Page::factory()->count(2)->create();

    $response = $this->actingAs($admin)->get(route('admin.pages.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Admin/Pages/Index')
        ->has('pages.data', 2)
    );
});

it('lets an admin create a page with a slug generated from the French title', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->post(route('admin.pages.store'), [
        'menu_group' => 'race_info',
        'order' => 1,
        'title' => ['fr' => 'Caractéristiques de la race', 'en' => 'Breed characteristics'],
        'blocks' => [textBlock('<p>Texte</p>', '<p>Text</p>')],
        'is_published' => true,
    ]);

    $response->assertRedirect(route('admin.pages.index'));
    $page = Page::first();
    expect($page->slug)->toBe('caracteristiques-de-la-race');
    expect($page->getTranslation('title', 'en'))->toBe('Breed characteristics');
});

it('lets an admin update a page', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');
    $page = Page::factory()->create();

    $response = $this->actingAs($admin)->put(route('admin.pages.update', $page), [
        'menu_group' => $page->menu_group,
        'order' => $page->order,
        'title' => ['fr' => 'Titre modifié', 'en' => 'Updated title'],
        'blocks' => [textBlock('<p>x</p>', '<p>y</p>')],
        'is_published' => false,
    ]);

    $response->assertRedirect(route('admin.pages.index'));
    expect($page->fresh()->is_published)->toBeFalse();
});

it('sanitizes block HTML on create, stripping tags outside the cms allowlist', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'blocks' => [textBlock('<p onclick="alert(1)">Texte <script>alert(1)</script></p>', '<p>Text</p>')],
        'is_published' => true,
    ]);

    $page = Page::first();
    expect($page->blocks[0]['data']['html']['fr'])
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->toContain('Texte');
});

it('lets an admin delete a page', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');
    $page = Page::factory()->create();

    $response = $this->actingAs($admin)->delete(route('admin.pages.destroy', $page));

    $response->assertRedirect(route('admin.pages.index'));
    expect(Page::find($page->id))->toBeNull();
});

it('rejects a menu group the public nav does not render', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->post(route('admin.pages.store'), [
        'menu_group' => 'Nouveau groupe',
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'is_published' => true,
    ]);

    $response->assertSessionHasErrors('menu_group');
    expect(Page::count())->toBe(0);
});

it('lets an admin create a page outside any menu group', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'menu_group' => null,
        'title' => ['fr' => 'Mentions légales', 'en' => 'Legal notice'],
        'is_published' => true,
    ])->assertRedirect(route('admin.pages.index'));

    expect(Page::first()->menu_group)->toBeNull();
});

it('passes the available menu groups to the page form', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->get(route('admin.pages.create'))
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Pages/Form')
            ->has('menuGroups', 3)
            ->where('menuGroups.0.value', 'race_info')
            ->where('menuGroups.1.value', 'adoption')
            ->where('menuGroups.2.value', 'legal')
        );
});

it('stores the intro and a cover image on create', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'intro' => ['fr' => 'Accroche', 'en' => 'Lead'],
        'is_published' => true,
        'cover' => UploadedFile::fake()->image('cover.jpg', 1600, 900),
    ])->assertRedirect(route('admin.pages.index'));

    $page = Page::first();
    expect($page->getTranslation('intro', 'en'))->toBe('Lead');
    expect($page->getFirstMedia('cover'))->not->toBeNull();
    expect($page->coverImage())->toHaveKeys(['image_url', 'image_lg_url']);
});

it('removes the cover when asked and no new file is sent', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');
    $page = Page::factory()->create();
    $page->addMedia(UploadedFile::fake()->image('cover.jpg'))->toMediaCollection('cover');

    $this->actingAs($admin)->put(route('admin.pages.update', $page), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'is_published' => true,
        'remove_cover' => true,
    ])->assertRedirect(route('admin.pages.index'));

    expect($page->fresh()->getFirstMedia('cover'))->toBeNull();
});

it('rejects a cover that is not an image', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'cover' => UploadedFile::fake()->create('cover.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('cover');

    expect(Page::count())->toBe(0);
});

it('keeps youtube embeds, alignment and button links but drops other iframes', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'blocks' => [textBlock(
            '<p style="text-align: center; color: red">Centré</p>'
                .'<a href="https://genevabengals.ch" class="cms-button evil">Voir</a>'
                .'<iframe src="https://www.youtube-nocookie.com/embed/abc123"></iframe>'
                .'<iframe src="https://evil.example/embed/x"></iframe>',
        )],
    ]);

    $body = Page::first()->blocks[0]['data']['html']['fr'];
    expect($body)
        ->toContain('text-align:center')
        ->not->toContain('color')
        ->toContain('class="cms-button"')
        ->toContain('youtube-nocookie.com/embed/abc123')
        ->not->toContain('evil.example');
});

it('lets an admin preview an unpublished page in either language', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');
    $page = Page::factory()->create([
        'is_published' => false,
        'title' => ['fr' => 'Brouillon', 'en' => 'Draft'],
    ]);

    $this->actingAs($admin)->get(route('admin.pages.preview', ['page' => $page, 'locale' => 'en']))
        ->assertOk()
        ->assertInertia(fn ($inertia) => $inertia
            ->component('Public/Page')
            ->where('page.title', 'Draft')
            ->where('locale', 'en')
            ->where('preview.is_published', false)
        );
});

it('does not let guests preview a page', function () {
    $page = Page::factory()->create(['is_published' => false]);

    $this->get(route('admin.pages.preview', $page))->assertRedirect(route('login'));
});

it('stores blocks in the submitted order and drops fields a block type does not declare', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'blocks' => [
            ['id' => 'a', 'type' => 'cta', 'data' => [
                'title' => ['fr' => 'Réservez', 'en' => 'Book'],
                'button_label' => ['fr' => 'Voir', 'en' => 'See'],
                'button_url' => ['fr' => '/fr/chatons-disponibles', 'en' => 'https://example.com/kittens'],
                'injected' => '<script>x</script>',
            ]],
            ['id' => 'b', 'type' => 'faq'],
            ['id' => 'c', 'type' => 'contact_form'],
        ],
    ])->assertSessionHasNoErrors();

    $blocks = Page::first()->blocks;
    expect(array_column($blocks, 'type'))->toBe(['cta', 'faq', 'contact_form']);
    expect($blocks[0]['data'])->not->toHaveKey('injected')
        ->and($blocks[0]['data']['text'])->toBe(['fr' => '', 'en' => ''])
        ->and($blocks[0]['data']['button_url'])->toBe(['fr' => '/fr/chatons-disponibles', 'en' => 'https://example.com/kittens']);
    expect($blocks[2]['data'])->toBe([]);
});

it('rejects an unknown block type', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'blocks' => [['id' => 'a', 'type' => 'raw_html', 'data' => ['html' => '<script></script>']]],
    ])->assertSessionHasErrors('blocks.0.type');

    expect(Page::count())->toBe(0);
});

it('rejects a call-to-action link that is not a site path or an http(s) URL', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'blocks' => [['id' => 'a', 'type' => 'cta', 'data' => ['button_url' => ['fr' => 'javascript:alert(1)']]]],
    ])->assertSessionHasErrors('blocks.0.data.button_url.fr');
});

it('rejects gallery images that do not exist', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'blocks' => [['id' => 'a', 'type' => 'gallery', 'data' => ['media_ids' => [999999]]]],
    ])->assertSessionHasErrors('blocks.0.data.media_ids.0');
});

it('passes the block catalog and thumbnails of block images to the form', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');
    $media = EditorUpload::create()->addMedia(UploadedFile::fake()->image('chat.jpg'))->toMediaCollection('editor-uploads');
    $page = Page::factory()->create(['blocks' => [
        ['id' => 'a', 'type' => 'gallery', 'data' => ['title' => ['fr' => '', 'en' => ''], 'media_ids' => [$media->id]]],
    ]]);

    $this->actingAs($admin)->get(route('admin.pages.edit', $page))
        ->assertInertia(fn ($inertia) => $inertia
            ->has('blockTypes', count(PageBlockType::cases()))
            ->has('page.blocks', 1)
            ->has('page.block_media.'.$media->id)
        );
});
