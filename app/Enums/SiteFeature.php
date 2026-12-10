<?php

namespace App\Enums;

use App\Models\SiteSetting;

/**
 * Public-site modules the super_admin can switch on and off from the
 * Settings screen, so turning one of them off (Stripe account not ready
 * yet, no litter planned, no newsletter wanted...) never needs a code
 * change or a deploy.
 *
 * Stored as plain boolean site_settings rows, keyed by the case value.
 * A missing row means "on": that's how the site behaved before these
 * switches existed, and it's why SiteSettingsSeeder deliberately doesn't
 * seed them (it runs on every deploy, see DEPLOY.md).
 *
 * Only the public side is gated. The admin keeps every screen (deposits,
 * litters, breeders, subscribers) whatever the switches say: switching a
 * module off hides it from visitors, it doesn't delete or freeze its data.
 */
enum SiteFeature: string
{
    /** Stripe/TWINT deposit form on a kitten's page. */
    case OnlineDeposits = 'feature_online_deposits';

    /** Newsletter signup forms on the public site. */
    case Newsletter = 'feature_newsletter';

    /** Signup confirmed through an emailed link (off: subscribed straight away). */
    case NewsletterDoubleOptIn = 'feature_newsletter_double_opt_in';

    /** "Portées prévues" page and its menu link. */
    case LittersPage = 'feature_litters_page';

    /** "Nos chats reproducteurs" page and its menu link. */
    case BreedersPage = 'feature_breeders_page';

    public function enabled(): bool
    {
        return (bool) SiteSetting::get($this->value, true);
    }

    /**
     * Every switch in one query (shared on each public page by
     * HandleInertiaRequests, and read by the Settings screen).
     *
     * @return array<string, bool> keyed by case value
     */
    public static function states(): array
    {
        // Read through the models (not a query-builder pluck) so the
        // 'value' => 'array' cast decodes the stored JSON: a raw pluck
        // would hand back the string "false", which casts to true.
        $stored = SiteSetting::query()
            ->whereIn('key', array_column(self::cases(), 'value'))
            ->get()
            ->mapWithKeys(fn (SiteSetting $setting) => [$setting->key => $setting->value]);

        return collect(self::cases())
            ->mapWithKeys(fn (self $feature) => [$feature->value => (bool) ($stored[$feature->value] ?? true)])
            ->all();
    }
}
