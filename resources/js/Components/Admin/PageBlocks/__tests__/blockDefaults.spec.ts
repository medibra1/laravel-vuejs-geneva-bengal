import { describe, expect, it } from 'vitest';
import { createBlock, normalizeBlock } from '../blockDefaults';
import type { EditablePageBlock } from '@/types/models';

describe('blockDefaults', () => {
    it('creates a block with every field of its type and a unique id', () => {
        const first = createBlock('cta');
        const second = createBlock('cta');

        expect(first.data).toEqual({
            title: { fr: '', en: '' },
            text: { fr: '', en: '' },
            button_label: { fr: '', en: '' },
            button_url: { fr: '', en: '' },
        });
        expect(first.id).not.toBe(second.id);
    });

    it('fills fields a stored block is missing without overwriting stored values', () => {
        const stored = {
            id: 'faq-1',
            type: 'image_text',
            data: { title: { fr: 'Nos chats' }, media_id: 12, unknown: 'dropped' },
        } as unknown as EditablePageBlock;

        expect(normalizeBlock(stored)).toEqual({
            id: 'faq-1',
            type: 'image_text',
            data: {
                title: { fr: 'Nos chats', en: '' },
                html: { fr: '', en: '' },
                media_id: 12,
                image_position: 'left',
            },
        });
    });

    it('gives a block stored without data (e.g. contact form) its empty defaults', () => {
        const stored = { id: 'c', type: 'faq' } as unknown as EditablePageBlock;

        expect(normalizeBlock(stored).data).toEqual({ title: { fr: '', en: '' } });
    });
});
