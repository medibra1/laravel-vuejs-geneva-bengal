import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';

/**
 * Published CMS pages in the "legal" menu group (legal notice, privacy
 * policy, reservation terms…), read from the globally shared `menuPages`
 * prop. Drafts are never shared, so a link built from here only exists
 * once the admin has actually published that page — the forms and the
 * footer degrade to no link at all rather than a 404.
 */
export function useLegalPages() {
    const page = usePage<PageProps>();

    const legalPages = computed(() => (page.props.menuPages ?? []).filter((item) => item.menu_group === 'legal'));

    function legalPageUrl(slug: string): string | null {
        return legalPages.value.some((item) => item.slug === slug) ? route('pages.show', slug) : null;
    }

    return { legalPages, legalPageUrl };
}
