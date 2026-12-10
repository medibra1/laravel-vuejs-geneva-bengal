<?php

use App\Models\SiteSetting;
use Database\Seeders\SiteSettingsSeeder;

/**
 * Real site settings, always seeded (dev/staging/prod) — see
 * SiteSettingsSeeder and DatabaseSeeder. Without it, a fresh deploy would
 * go live with no social links/address in the footer/header and an empty
 * admin Settings form.
 */
it('seeds the real social links, address and pricing defaults', function () {
    $this->seed(SiteSettingsSeeder::class);

    expect(SiteSetting::get('social_facebook'))
        ->toBe('https://facebook.com/people/Geneva-Bengals/100076101586572');
    expect(SiteSetting::get('social_instagram'))->toBe('https://instagram.com/geneva_bengals/');
    expect(SiteSetting::get('address'))->toBe('1209 Genève, Suisse');
    expect(SiteSetting::get('deposit_amount'))->not->toBeNull();
    expect(SiteSetting::get('price_range_min'))->not->toBeNull();
    expect(SiteSetting::get('price_range_max'))->not->toBeNull();
    expect(SiteSetting::get('default_seo_title'))->not->toBeNull();
    expect(SiteSetting::get('default_seo_description'))->not->toBeNull();
});

it('seeds social_youtube, social_tiktok, phone and email as null — no real values provided yet', function () {
    $this->seed(SiteSettingsSeeder::class);

    expect(SiteSetting::get('social_youtube'))->toBeNull();
    expect(SiteSetting::get('social_tiktok'))->toBeNull();
    expect(SiteSetting::get('phone'))->toBeNull();
    expect(SiteSetting::get('email'))->toBeNull();
});

it('imports the current logo as the initial dynamic logo', function () {
    $this->seed(SiteSettingsSeeder::class);

    $logo = SiteSetting::where('key', 'logo')->first();

    expect($logo)->not->toBeNull();
    expect($logo->getFirstMedia('logo'))->not->toBeNull();
});

it('is idempotent — re-running does not duplicate rows', function () {
    $this->seed(SiteSettingsSeeder::class);
    $this->seed(SiteSettingsSeeder::class);

    expect(SiteSetting::where('key', 'social_facebook')->count())->toBe(1);
    expect(SiteSetting::where('key', 'logo')->count())->toBe(1);
});

it('never overwrites a value already edited in the admin (it runs on every deploy)', function () {
    $this->seed(SiteSettingsSeeder::class);
    SiteSetting::set('phone', '+41 22 000 00 00');
    SiteSetting::set('deposit_amount', 30000);

    $this->seed(SiteSettingsSeeder::class);

    expect(SiteSetting::get('phone'))->toBe('+41 22 000 00 00');
    expect(SiteSetting::get('deposit_amount'))->toBe(30000);
});
