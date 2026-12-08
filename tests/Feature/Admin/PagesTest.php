<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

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
        'body' => ['fr' => 'Texte', 'en' => 'Text'],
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
        'body' => ['fr' => 'x', 'en' => 'y'],
        'is_published' => false,
    ]);

    $response->assertRedirect(route('admin.pages.index'));
    expect($page->fresh()->is_published)->toBeFalse();
});

it('sanitizes body HTML on create, stripping tags outside the cms allowlist', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)->post(route('admin.pages.store'), [
        'title' => ['fr' => 'Titre', 'en' => 'Title'],
        'body' => [
            'fr' => '<p onclick="alert(1)">Texte <script>alert(1)</script></p>',
            'en' => '<p>Text</p>',
        ],
        'is_published' => true,
    ]);

    $page = Page::first();
    expect($page->getTranslation('body', 'fr'))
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
        'body' => [
            'fr' => '<p style="text-align: center; color: red">Centré</p>'
                .'<a href="https://genevabengals.ch" class="cms-button evil">Voir</a>'
                .'<iframe src="https://www.youtube-nocookie.com/embed/abc123"></iframe>'
                .'<iframe src="https://evil.example/embed/x"></iframe>',
            'en' => '',
        ],
    ]);

    $body = Page::first()->getTranslation('body', 'fr');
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
