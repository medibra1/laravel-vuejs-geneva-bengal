<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Real site settings (social links, address, deposit/price defaults, SEO
 * defaults) — always run (dev/staging/prod), unlike DemoDataSeeder's
 * Faker-generated content. Without this, a fresh production deploy would
 * go live with an empty admin Settings form and a footer/header with no
 * social links or address (SiteSetting::get() falls back to null).
 *
 * Initial values only: this seeder runs on every deploy (see deploy.sh),
 * so a key that already exists is left alone — otherwise each release
 * would wipe whatever the client entered in the Settings screen.
 */
class SiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedDefault('social_facebook', 'https://facebook.com/people/Geneva-Bengals/100076101586572');
        $this->seedDefault('social_instagram', 'https://instagram.com/geneva_bengals/');
        // No real YouTube URL provided — the placeholder that used to live
        // here (carried over from DemoDataSeeder's original
        // seedSiteSettings()) was never actually the client's channel,
        // left null until a real one is given, same as social_tiktok below.
        $this->seedDefault('social_youtube', null);
        // No real TikTok URL provided yet — left null until the client
        // gives one, fillable via the admin Settings form in the meantime.
        $this->seedDefault('social_tiktok', null);
        $this->seedDefault('address', '1209 Genève, Suisse');
        // No real phone/email provided yet — left null until the client
        // gives them, fillable via the admin Settings form in the
        // meantime. Public\PublicLayout.vue/Contact only render these when
        // set, same convention as social_tiktok/social_youtube above.
        $this->seedDefault('phone', null);
        $this->seedDefault('email', null);
        $this->seedDefault('deposit_amount', 50000);
        $this->seedDefault('price_range_min', 150000);
        $this->seedDefault('price_range_max', 350000);
        $this->seedDefault('default_seo_title', 'Geneva Bengal | Éleveur de chats Bengal à Genève');
        $this->seedDefault(
            'default_seo_description',
            "Élevage de chats Bengal à Genève, Suisse. Chatons en parfaite santé, élevés avec amour, disponibles à l'adoption.",
        );

        $this->seedLogo();
    }

    private function seedDefault(string $key, mixed $value): void
    {
        SiteSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Imports the current hardcoded header logo as the initial value of
     * the dynamic one — firstOrCreate() + wasRecentlyCreated (same pattern
     * as HomeGallerySeeder) so a second run never re-imports it once an
     * admin has replaced it through the Settings screen.
     */
    private function seedLogo(): void
    {
        $logo = SiteSetting::query()->firstOrCreate(['key' => 'logo']);

        if (! $logo->wasRecentlyCreated) {
            return;
        }

        $logo->addMedia(resource_path('images/shared/logo-gb.png'))
            ->preservingOriginal()
            ->toMediaCollection('logo');
    }
}
