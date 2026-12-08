import type { EditablePageBlock, Localized, PageBlockType } from '@/types/models';

const emptyText = (): Localized => ({ fr: '', en: '' });

/** Fresh, empty data for a block of the given type — every field present. */
function emptyData(type: PageBlockType): EditablePageBlock['data'] {
    switch (type) {
        case 'rich_text':
            return { html: emptyText() };
        case 'image_text':
            return { title: emptyText(), html: emptyText(), media_id: null, image_position: 'left' };
        case 'gallery':
            return { title: emptyText(), media_ids: [] };
        case 'cta':
            return { title: emptyText(), text: emptyText(), button_label: emptyText(), button_url: emptyText() };
        case 'cats':
            return { title: emptyText(), color_id: null, limit: 4 };
        case 'faq':
        case 'testimonials':
            return { title: emptyText() };
        case 'contact_form':
        case 'newsletter':
            return {};
    }
}

/**
 * Stable-enough unique id for a new block (only used as a Vue key and to
 * tell blocks apart in the stored JSON). crypto.randomUUID() needs a
 * secure context; the fallback covers plain-http local setups.
 */
function newId(): string {
    if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) {
        return crypto.randomUUID();
    }

    return `block-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
}

export function createBlock(type: PageBlockType): EditablePageBlock {
    return { id: newId(), type, data: emptyData(type) } as EditablePageBlock;
}

/**
 * Fills in any field a stored block is missing (older blocks, or blocks
 * written by the migration/seeder with fewer fields), so the form can bind
 * every input without null checks. Stored values always win.
 */
export function normalizeBlock(block: EditablePageBlock): EditablePageBlock {
    const defaults = emptyData(block.type) as Record<string, unknown>;
    const stored = (block.data ?? {}) as Record<string, unknown>;
    const data: Record<string, unknown> = { ...defaults };

    for (const [key, value] of Object.entries(stored)) {
        if (!(key in defaults)) continue;

        const fallback = defaults[key];
        data[key] =
            fallback !== null && typeof fallback === 'object' && !Array.isArray(fallback) && value !== null && typeof value === 'object'
                ? { ...fallback, ...(value as object) }
                : (value ?? fallback);
    }

    return { id: block.id, type: block.type, data } as EditablePageBlock;
}
