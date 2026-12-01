<?php

use App\Models\Page;
use App\Models\User;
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
