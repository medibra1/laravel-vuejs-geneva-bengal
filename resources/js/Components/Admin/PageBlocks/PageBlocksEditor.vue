<script setup lang="ts">
import { computed, ref } from 'vue';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Popover from 'primevue/popover';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import RichTextEditor from '@/Components/RichTextEditor.vue';
import BlockImagePicker from '@/Components/Admin/PageBlocks/BlockImagePicker.vue';
import { createBlock } from '@/Components/Admin/PageBlocks/blockDefaults';
import type { EditablePageBlock, PageBlockType, PageBlockTypeOption } from '@/types/models';

/**
 * Builds a page from the fixed catalog of block types
 * (App\Enums\PageBlockType): add, reorder (drag handle or arrows), edit,
 * remove. One language at a time, switched for the whole page, so the
 * admin writes the French version end to end and then the English one.
 */
const props = defineProps<{
    blockTypes: PageBlockTypeOption[];
    colors: Array<{ id: number; name: string }>;
    /** Thumbnail URL per media id, for blocks saved earlier. */
    initialMedia: Record<number, string>;
    /** The page form's errors — block keys look like `blocks.2.data.title.fr`. */
    errors: Record<string, string | undefined>;
}>();

const blocks = defineModel<EditablePageBlock[]>({ required: true });

type Locale = 'fr' | 'en';
const locale = ref<Locale>('fr');

const thumbnails = ref<Record<number, string>>({ ...props.initialMedia });

const blockErrorKeys = computed(() => Object.keys(props.errors).filter((key) => key.startsWith('blocks') && props.errors[key]));

function localeHasErrors(code: Locale): boolean {
    return blockErrorKeys.value.some((key) => key.endsWith(`.${code}`));
}

const localeOptions = computed(() => [
    { value: 'fr', label: localeHasErrors('fr') ? 'Français •' : 'Français' },
    { value: 'en', label: localeHasErrors('en') ? 'English •' : 'English' },
]);

/** First error under `blocks.{index}.{path}` (path prefix match, for lists). */
function errorFor(index: number, path: string): string | undefined {
    const prefix = `blocks.${index}.${path}`;
    const key = blockErrorKeys.value.find((candidate) => candidate === prefix || candidate.startsWith(`${prefix}.`));

    return key ? props.errors[key] : undefined;
}

function blockHasErrors(index: number): boolean {
    return blockErrorKeys.value.some((key) => key.startsWith(`blocks.${index}.`));
}

const typeLabels = computed(() => Object.fromEntries(props.blockTypes.map((type) => [type.value, type.label])) as Record<PageBlockType, string>);

const typeIcons: Record<PageBlockType, string> = {
    rich_text: 'pi pi-align-left',
    image_text: 'pi pi-image',
    gallery: 'pi pi-images',
    cta: 'pi pi-megaphone',
    cats: 'pi pi-heart',
    faq: 'pi pi-question-circle',
    testimonials: 'pi pi-comments',
    contact_form: 'pi pi-envelope',
    newsletter: 'pi pi-send',
};

// --- Adding --------------------------------------------------------------

const addMenu = ref();
/** Insert position for the next added block (null = at the end). */
const insertAt = ref<number | null>(null);

function openAddMenu(event: Event, position: number | null): void {
    insertAt.value = position;
    addMenu.value?.toggle(event);
}

function addBlock(type: PageBlockType): void {
    const block = createBlock(type);
    const next = [...blocks.value];
    next.splice(insertAt.value ?? next.length, 0, block);
    blocks.value = next;
    addMenu.value?.hide();
}

// --- Reordering / removing -------------------------------------------------

function move(index: number, offset: -1 | 1): void {
    const target = index + offset;
    if (target < 0 || target >= blocks.value.length) return;

    const next = [...blocks.value];
    const [moved] = next.splice(index, 1);
    next.splice(target, 0, moved);
    blocks.value = next;
}

function remove(index: number): void {
    if (!window.confirm(`Supprimer le bloc « ${typeLabels.value[blocks.value[index].type]} » ?`)) return;

    blocks.value = blocks.value.filter((_, i) => i !== index);
}

// Native drag & drop, started from each card's handle only (dragging from
// inside a text field would fight with text selection).
const dragIndex = ref<number | null>(null);
const dropIndex = ref<number | null>(null);

function onDragStart(event: DragEvent, index: number): void {
    dragIndex.value = index;
    event.dataTransfer?.setData('text/plain', String(index));
    if (event.dataTransfer) event.dataTransfer.effectAllowed = 'move';
}

function onDragOver(index: number): void {
    if (dragIndex.value !== null) dropIndex.value = index;
}

function onDrop(index: number): void {
    if (dragIndex.value !== null && dragIndex.value !== index) {
        const next = [...blocks.value];
        const [moved] = next.splice(dragIndex.value, 1);
        next.splice(index, 0, moved);
        blocks.value = next;
    }
    onDragEnd();
}

function onDragEnd(): void {
    dragIndex.value = null;
    dropIndex.value = null;
}

// --- Images ----------------------------------------------------------------

function rememberThumbnail(id: number, url: string): void {
    thumbnails.value = { ...thumbnails.value, [id]: url };
}

/** The image/text block stores one id; the picker works on a list. */
function setSingleImage(block: Extract<EditablePageBlock, { type: 'image_text' }>, ids: number[]): void {
    block.data.media_id = ids[0] ?? null;
}

const imagePositionOptions = [
    { value: 'left', label: 'Photo à gauche' },
    { value: 'right', label: 'Photo à droite' },
];

const defaultTitles: Partial<Record<PageBlockType, string>> = {
    faq: 'aucun titre',
    testimonials: 'titre par défaut du site',
    cats: 'titre par défaut du site',
};
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <SelectButton
                v-model="locale"
                :options="localeOptions"
                option-label="label"
                option-value="value"
                :allow-empty="false"
                aria-label="Langue des textes"
            />
            <p class="text-xs text-gray-500">Les blocs et leur ordre sont communs aux deux langues ; seuls les textes changent.</p>
        </div>

        <p v-if="!blocks.length" class="mt-4 rounded-md border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500 dark:border-neutral-600">
            Aucun bloc pour l'instant. Ajoutez-en un pour construire la page.
        </p>

        <ol class="mt-4 space-y-4">
            <li
                v-for="(block, index) in blocks"
                :key="block.id"
                class="rounded-lg border bg-white transition dark:bg-neutral-800"
                :class="[
                    blockHasErrors(index) ? 'border-red-400' : 'border-gray-200 dark:border-neutral-600',
                    dropIndex === index && dragIndex !== index ? 'ring-2 ring-emerald-500' : '',
                    dragIndex === index ? 'opacity-50' : '',
                ]"
                @dragover.prevent="onDragOver(index)"
                @drop.prevent="onDrop(index)"
            >
                <div class="flex items-center gap-2 border-b border-gray-200 px-3 py-2 dark:border-neutral-600">
                    <span
                        class="cursor-grab px-1 text-gray-400 hover:text-gray-600 active:cursor-grabbing"
                        draggable="true"
                        title="Glisser pour déplacer"
                        @dragstart="onDragStart($event, index)"
                        @dragend="onDragEnd"
                    >
                        <i class="pi pi-bars" />
                    </span>
                    <i :class="typeIcons[block.type]" class="text-emerald-600" />
                    <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ typeLabels[block.type] }}</span>
                    <div class="ml-auto flex items-center">
                        <Button type="button" icon="pi pi-arrow-up" text size="small" severity="secondary" aria-label="Monter" :disabled="index === 0" @click="move(index, -1)" />
                        <Button
                            type="button"
                            icon="pi pi-arrow-down"
                            text
                            size="small"
                            severity="secondary"
                            aria-label="Descendre"
                            :disabled="index === blocks.length - 1"
                            @click="move(index, 1)"
                        />
                        <Button type="button" icon="pi pi-trash" text size="small" severity="danger" aria-label="Supprimer le bloc" @click="remove(index)" />
                    </div>
                </div>

                <div class="space-y-4 p-4">
                    <!-- Title shared by most block types -->
                    <div v-if="'title' in block.data">
                        <InputLabel :for="`block-${block.id}-title`" :value="`Titre (${locale.toUpperCase()})`" />
                        <InputText
                            :id="`block-${block.id}-title`"
                            v-model="block.data.title[locale]"
                            class="mt-1 w-full"
                            :placeholder="defaultTitles[block.type] ? `Facultatif — ${defaultTitles[block.type]} si vide` : 'Facultatif'"
                        />
                        <InputError :message="errorFor(index, `data.title.${locale}`)" />
                    </div>

                    <template v-if="block.type === 'rich_text'">
                        <RichTextEditor
                            :key="`${block.id}-${locale}`"
                            v-model="block.data.html[locale]"
                            :placeholder="locale === 'fr' ? 'Texte du bloc…' : 'Block text…'"
                            :error="errorFor(index, `data.html.${locale}`)"
                        />
                    </template>

                    <template v-else-if="block.type === 'image_text'">
                        <div class="grid gap-4 sm:grid-cols-[auto_1fr] sm:items-start">
                            <BlockImagePicker
                                :model-value="block.data.media_id ? [block.data.media_id] : []"
                                @update:model-value="setSingleImage(block, $event)"
                                :thumbnails="thumbnails"
                                :error="errorFor(index, 'data.media_id')"
                                @uploaded="rememberThumbnail"
                            />
                            <SelectButton
                                v-model="block.data.image_position"
                                :options="imagePositionOptions"
                                option-label="label"
                                option-value="value"
                                :allow-empty="false"
                                size="small"
                            />
                        </div>
                        <RichTextEditor
                            :key="`${block.id}-${locale}`"
                            v-model="block.data.html[locale]"
                            :placeholder="locale === 'fr' ? 'Texte à côté de la photo…' : 'Text next to the photo…'"
                            :error="errorFor(index, `data.html.${locale}`)"
                        />
                    </template>

                    <template v-else-if="block.type === 'gallery'">
                        <BlockImagePicker
                            v-model="block.data.media_ids"
                            multiple
                            :thumbnails="thumbnails"
                            :error="errorFor(index, 'data.media_ids')"
                            @uploaded="rememberThumbnail"
                        />
                    </template>

                    <template v-else-if="block.type === 'cta'">
                        <div>
                            <InputLabel :for="`block-${block.id}-text`" :value="`Phrase (${locale.toUpperCase()})`" />
                            <textarea
                                :id="`block-${block.id}-text`"
                                v-model="block.data.text[locale]"
                                rows="2"
                                maxlength="500"
                                class="mt-1 w-full rounded-md border-gray-300"
                            />
                            <InputError :message="errorFor(index, `data.text.${locale}`)" />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel :for="`block-${block.id}-label`" :value="`Texte du bouton (${locale.toUpperCase()})`" />
                                <InputText :id="`block-${block.id}-label`" v-model="block.data.button_label[locale]" class="mt-1 w-full" />
                                <InputError :message="errorFor(index, `data.button_label.${locale}`)" />
                            </div>
                            <div>
                                <InputLabel :for="`block-${block.id}-url`" :value="`Lien du bouton (${locale.toUpperCase()})`" />
                                <InputText
                                    :id="`block-${block.id}-url`"
                                    v-model="block.data.button_url[locale]"
                                    class="mt-1 w-full"
                                    :placeholder="locale === 'fr' ? '/fr/contact ou https://…' : '/en/contact or https://…'"
                                />
                                <InputError :message="errorFor(index, `data.button_url.${locale}`)" />
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">Le bouton n'apparaît que si son texte et son lien sont remplis.</p>
                    </template>

                    <template v-else-if="block.type === 'cats'">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel :for="`block-${block.id}-color`" value="Couleur" />
                                <Select
                                    v-model="block.data.color_id"
                                    :input-id="`block-${block.id}-color`"
                                    :options="colors"
                                    option-label="name"
                                    option-value="id"
                                    placeholder="Toutes les couleurs"
                                    show-clear
                                    class="mt-1 w-full"
                                />
                                <InputError :message="errorFor(index, 'data.color_id')" />
                            </div>
                            <div>
                                <InputLabel :for="`block-${block.id}-limit`" value="Nombre maximum de chatons" />
                                <InputNumber
                                    v-model="block.data.limit"
                                    :input-id="`block-${block.id}-limit`"
                                    :min="1"
                                    :max="12"
                                    show-buttons
                                    class="mt-1 w-full"
                                />
                                <InputError :message="errorFor(index, 'data.limit')" />
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">Seuls les chatons au statut « disponible » s'affichent, mis à jour automatiquement.</p>
                    </template>

                    <p v-else-if="block.type === 'faq'" class="text-sm text-gray-500">Affiche toutes les questions gérées dans le menu « FAQ ».</p>
                    <p v-else-if="block.type === 'testimonials'" class="text-sm text-gray-500">Affiche les témoignages publiés (menu « Témoignages »).</p>
                    <p v-else-if="block.type === 'contact_form'" class="text-sm text-gray-500">
                        Formulaire de contact avec l'adresse, le téléphone et les réseaux sociaux des réglages du site. Aucun réglage ici.
                    </p>
                    <p v-else-if="block.type === 'newsletter'" class="text-sm text-gray-500">Formulaire d'inscription à la newsletter. Aucun réglage ici.</p>
                </div>

                <div class="flex justify-center border-t border-dashed border-gray-200 py-1 dark:border-neutral-600">
                    <Button type="button" label="Insérer un bloc ici" icon="pi pi-plus" text size="small" severity="secondary" @click="openAddMenu($event, index + 1)" />
                </div>
            </li>
        </ol>

        <Button type="button" label="Ajouter un bloc" icon="pi pi-plus" class="mt-4" outlined @click="openAddMenu($event, null)" />
        <InputError :message="errors.blocks" />

        <Popover ref="addMenu">
            <ul class="grid w-[min(36rem,85vw)] gap-1 sm:grid-cols-2">
                <li v-for="type in blockTypes" :key="type.value">
                    <button
                        type="button"
                        class="flex w-full items-start gap-3 rounded-md p-2 text-left hover:bg-emerald-50 dark:hover:bg-neutral-700"
                        @click="addBlock(type.value)"
                    >
                        <i :class="typeIcons[type.value]" class="mt-0.5 text-emerald-600" />
                        <span>
                            <span class="block text-sm font-semibold text-gray-800 dark:text-gray-100">{{ type.label }}</span>
                            <span class="block text-xs text-gray-500">{{ type.description }}</span>
                        </span>
                    </button>
                </li>
            </ul>
        </Popover>
    </div>
</template>
