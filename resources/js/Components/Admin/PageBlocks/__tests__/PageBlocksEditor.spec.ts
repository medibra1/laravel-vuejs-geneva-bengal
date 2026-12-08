import { afterEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import PrimeVue from 'primevue/config';
import PageBlocksEditor from '../PageBlocksEditor.vue';
import type { EditablePageBlock, PageBlockTypeOption } from '@/types/models';

const blockTypes: PageBlockTypeOption[] = [
    { value: 'faq', label: 'Questions fréquentes (FAQ)', description: '' },
    { value: 'newsletter', label: 'Inscription newsletter', description: '' },
    { value: 'contact_form', label: 'Formulaire de contact', description: '' },
];

function mountEditor(blocks: EditablePageBlock[], errors: Record<string, string> = {}) {
    let current = blocks;
    const wrapper = mount(PageBlocksEditor, {
        global: {
            plugins: [PrimeVue],
            // The rich-text editor (TipTap) isn't exercised by these
            // block-list tests and needs a real DOM selection API.
            stubs: { RichTextEditor: true, Popover: { template: '<div><slot /></div>', methods: { toggle() {}, hide() {} } } },
        },
        props: {
            modelValue: blocks,
            'onUpdate:modelValue': (value: EditablePageBlock[]) => {
                current = value;
                wrapper.setProps({ modelValue: value });
            },
            blockTypes,
            colors: [],
            initialMedia: {},
            errors,
        },
    });

    return { wrapper, blocks: () => current };
}

const faq: EditablePageBlock = { id: 'a', type: 'faq', data: { title: { fr: '', en: '' } } };
const newsletter: EditablePageBlock = { id: 'b', type: 'newsletter', data: {} };

afterEach(() => vi.restoreAllMocks());

describe('PageBlocksEditor', () => {
    it('adds a block of the chosen type at the end', async () => {
        const { wrapper, blocks } = mountEditor([faq]);

        await wrapper.findAll('button').find((button) => button.text() === 'Ajouter un bloc')!.trigger('click');
        await wrapper.findAll('button').find((button) => button.text().includes('Formulaire de contact'))!.trigger('click');

        expect(blocks().map((block) => block.type)).toEqual(['faq', 'contact_form']);
    });

    it('moves a block down', async () => {
        const { wrapper, blocks } = mountEditor([faq, newsletter]);

        await wrapper.findAll('button[aria-label="Descendre"]')[0].trigger('click');

        expect(blocks().map((block) => block.id)).toEqual(['b', 'a']);
    });

    it('removes a block only after confirmation', async () => {
        const confirm = vi.spyOn(window, 'confirm').mockReturnValueOnce(false).mockReturnValueOnce(true);
        const { wrapper, blocks } = mountEditor([faq, newsletter]);

        await wrapper.findAll('button[aria-label="Supprimer le bloc"]')[0].trigger('click');
        expect(blocks()).toHaveLength(2);

        await wrapper.findAll('button[aria-label="Supprimer le bloc"]')[0].trigger('click');
        expect(blocks().map((block) => block.id)).toEqual(['b']);
        expect(confirm).toHaveBeenCalledTimes(2);
    });

    it('shows the server error of a block field', () => {
        const { wrapper } = mountEditor([faq], { 'blocks.0.data.title.fr': 'Le titre est trop long.' });

        expect(wrapper.text()).toContain('Le titre est trop long.');
    });
});
