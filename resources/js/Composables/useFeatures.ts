import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import type { SiteFeatures } from '@/types/models';

// Same default as the server (SiteFeature): a module is on unless switched off.
const ALL_ON: SiteFeatures = {
    onlineDeposits: true,
    newsletter: true,
    newsletterDoubleOptIn: true,
    littersPage: true,
    breedersPage: true,
};

/**
 * Public-site module switches set in the admin Settings screen (see
 * App\Enums\SiteFeature). Hiding here is only cosmetic: the server 404s a
 * switched-off module's routes on its own.
 */
export function useFeatures() {
    const page = usePage<PageProps>();

    return computed<SiteFeatures>(() => ({ ...ALL_ON, ...(page.props.features ?? {}) }));
}
