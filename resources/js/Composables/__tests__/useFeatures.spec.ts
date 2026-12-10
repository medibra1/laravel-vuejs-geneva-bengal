import { describe, expect, it, vi } from 'vitest';

const { props } = vi.hoisted(() => ({ props: {} as Record<string, unknown> }));

vi.mock('@inertiajs/vue3', async () => {
    const actual = await vi.importActual<typeof import('@inertiajs/vue3')>('@inertiajs/vue3');

    return { ...actual, usePage: () => ({ props }) };
});

import { useFeatures } from '../useFeatures';

describe('useFeatures', () => {
    it('treats every module as on when the prop is missing', () => {
        delete props.features;

        expect(Object.values(useFeatures().value).every(Boolean)).toBe(true);
    });

    it('reflects the switches shared by the server', () => {
        props.features = { newsletter: false, littersPage: false };

        const features = useFeatures().value;

        expect(features.newsletter).toBe(false);
        expect(features.littersPage).toBe(false);
        expect(features.onlineDeposits).toBe(true);
    });
});
