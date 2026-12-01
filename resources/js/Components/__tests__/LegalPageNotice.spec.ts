import { describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createI18n } from 'vue-i18n';

const { menuPages } = vi.hoisted(() => ({
    menuPages: [] as { id: number; slug: string; menu_group: string; order: number; title: string }[],
}));

vi.mock('@inertiajs/vue3', async () => {
    const actual = await vi.importActual<typeof import('@inertiajs/vue3')>('@inertiajs/vue3');

    return {
        ...actual,
        usePage: () => ({ props: { menuPages } }),
    };
});

import LegalPageNotice from '../LegalPageNotice.vue';

(globalThis as unknown as { route: (name: string, slug: string) => string }).route = (_name, slug) => `/fr/pages/${slug}`;

function mountNotice() {
    const i18n = createI18n({
        legacy: false,
        locale: 'fr',
        messages: {
            fr: { legal: { privacy_notice: 'Vos données sont traitées selon notre {link}.', privacy_link: 'politique de confidentialité' } },
        },
    });

    return mount(LegalPageNotice, {
        props: { slug: 'politique-de-confidentialite', textKey: 'legal.privacy_notice', linkKey: 'legal.privacy_link' },
        global: { plugins: [i18n], stubs: { Link: { props: ['href'], template: '<a :href="href"><slot /></a>' } } },
    });
}

describe('LegalPageNotice', () => {
    it('renders nothing while the legal page is not published', () => {
        menuPages.splice(0);

        expect(mountNotice().html()).not.toContain('<p');
    });

    it('links to the legal page once it is published', () => {
        menuPages.splice(0, menuPages.length, {
            id: 1,
            slug: 'politique-de-confidentialite',
            menu_group: 'legal',
            order: 0,
            title: 'Politique de confidentialité',
        });

        const link = mountNotice().find('a');

        expect(link.attributes('href')).toBe('/fr/pages/politique-de-confidentialite');
        expect(link.text()).toBe('politique de confidentialité');
    });
});
