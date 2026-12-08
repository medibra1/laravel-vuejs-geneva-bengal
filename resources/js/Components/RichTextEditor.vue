<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { useEditor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';
import TextAlign from '@tiptap/extension-text-align';
import Youtube from '@tiptap/extension-youtube';
import Button from 'primevue/button';
import Popover from 'primevue/popover';
import InputText from 'primevue/inputtext';
import Checkbox from 'primevue/checkbox';
import InputError from '@/Components/InputError.vue';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        placeholder?: string;
        error?: string;
    }>(),
    { placeholder: '', error: undefined },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        // StarterKit bundles the Link extension itself (since tiptap 3) —
        // registering @tiptap/extension-link separately on top of it
        // triggered a "Duplicate extension names: ['link']" warning.
        StarterKit.configure({
            link: { openOnClick: false, autolink: false },
        }),
        // Drag-handle resizing is built into the extension itself (tiptap
        // 3) — width/height end up as real attributes on the <img>, which
        // config/purifier.php's 'cms' profile already allows through.
        Image.configure({
            resize: {
                enabled: true,
                directions: ['bottom-right', 'bottom-left', 'top-right', 'top-left'],
                minWidth: 60,
                alwaysPreserveAspectRatio: true,
            },
        }),
        Placeholder.configure({ placeholder: props.placeholder }),
        // Inline style="text-align: …" on paragraphs/headings — the only
        // CSS property config/purifier.php's 'cms' profile lets through.
        TextAlign.configure({ types: ['heading', 'paragraph'] }),
        // The server-side purifier strips the extension's own
        // <div data-youtube-video> wrapper (no data-* support), so stored
        // HTML is a bare <iframe>: also parse that back, otherwise
        // re-opening a saved page in the editor would silently drop every
        // video. youtube-nocookie keeps YouTube's tracking cookies off
        // until the visitor actually plays the video.
        Youtube.extend({
            parseHTML() {
                return [{ tag: 'div[data-youtube-video] iframe' }, { tag: 'iframe[src*="youtube"]' }];
            },
        }).configure({ nocookie: true, width: 640, height: 360 }),
    ],
    onUpdate: ({ editor: instance }) => {
        emit('update:modelValue', instance.getHTML());
    },
});

// The form can reset/reload the page's data (e.g. after a failed submit
// with server-transformed values) without the editor instance itself
// being recreated — keep it in sync, but only when the value actually
// diverged from what TipTap already holds, otherwise every keystroke
// would trigger a redundant setContent() and reset the cursor position.
watch(
    () => props.modelValue,
    (value) => {
        if (editor.value && value !== editor.value.getHTML()) {
            editor.value.commands.setContent(value, { emitUpdate: false });
        }
    },
);

onBeforeUnmount(() => {
    editor.value?.destroy();
});

// For RichTextEditor.spec.ts only: driving real ProseMirror commands
// (e.g. selecting text before toggling a mark) needs the actual editor
// instance — there's no other way to reach it from outside the component.
defineExpose({ editor });

function toggleBold(): void {
    editor.value?.chain().focus().toggleBold().run();
}

function toggleItalic(): void {
    editor.value?.chain().focus().toggleItalic().run();
}

function toggleHeading(level: 2 | 3): void {
    editor.value?.chain().focus().toggleHeading({ level }).run();
}

function toggleBulletList(): void {
    editor.value?.chain().focus().toggleBulletList().run();
}

function toggleOrderedList(): void {
    editor.value?.chain().focus().toggleOrderedList().run();
}

function toggleBlockquote(): void {
    editor.value?.chain().focus().toggleBlockquote().run();
}

function insertHorizontalRule(): void {
    editor.value?.chain().focus().setHorizontalRule().run();
}

type Alignment = 'left' | 'center' | 'right';

function setAlignment(alignment: Alignment): void {
    editor.value?.chain().focus().setTextAlign(alignment).run();
}

const alignments: Array<{ value: Alignment; icon: string; label: string }> = [
    { value: 'left', icon: 'pi pi-align-left', label: 'Aligner à gauche' },
    { value: 'center', icon: 'pi pi-align-center', label: 'Centrer' },
    { value: 'right', icon: 'pi pi-align-right', label: 'Aligner à droite' },
];

/** CSS class the public page styles as a call-to-action button. */
const BUTTON_LINK_CLASS = 'cms-button';

const linkPopover = ref();
const linkUrl = ref('');
const linkAsButton = ref(false);

function openLinkPopover(event: Event): void {
    const attributes = editor.value?.getAttributes('link') ?? {};
    linkUrl.value = attributes.href ?? '';
    linkAsButton.value = attributes.class === BUTTON_LINK_CLASS;
    linkPopover.value?.toggle(event);
}

function applyLink(): void {
    if (linkUrl.value) {
        editor.value
            ?.chain()
            .focus()
            .extendMarkRange('link')
            .setLink({ href: linkUrl.value, class: linkAsButton.value ? BUTTON_LINK_CLASS : null })
            .run();
    } else {
        editor.value?.chain().focus().extendMarkRange('link').unsetLink().run();
    }
    linkPopover.value?.hide();
}

const videoPopover = ref();
const videoUrl = ref('');
const videoError = ref('');

function openVideoPopover(event: Event): void {
    videoUrl.value = '';
    videoError.value = '';
    videoPopover.value?.toggle(event);
}

function applyVideo(): void {
    // setYoutubeVideo() returns false (and inserts nothing) for anything
    // that isn't a recognizable YouTube URL.
    const inserted = editor.value?.chain().focus().setYoutubeVideo({ src: videoUrl.value }).run();

    if (inserted) {
        videoPopover.value?.hide();
    } else {
        videoError.value = 'Lien YouTube non reconnu.';
    }
}

const imageInput = ref<HTMLInputElement>();
const uploadingImage = ref(false);
const uploadError = ref('');

function pickImage(): void {
    imageInput.value?.click();
}

function readXsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function onImageSelected(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file) return;

    uploadingImage.value = true;
    uploadError.value = '';

    try {
        const body = new FormData();
        body.append('image', file);

        const response = await fetch(route('admin.media.upload'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': readXsrfToken(),
            },
            body,
        });

        if (!response.ok) {
            throw new Error(`Upload failed with status ${response.status}`);
        }

        const { url } = (await response.json()) as { url: string };
        editor.value?.chain().focus().setImage({ src: url }).run();
    } catch {
        uploadError.value = "L'image n'a pas pu être envoyée.";
    } finally {
        uploadingImage.value = false;
    }
}
</script>

<template>
    <div class="rounded-md border border-gray-300 dark:border-neutral-600">
        <div v-if="editor" class="flex flex-wrap gap-1 border-b border-gray-300 p-1 dark:border-neutral-600">
            <Button
                type="button"
                label="G"
                text
                size="small"
                class="font-bold"
                :severity="editor.isActive('bold') ? 'primary' : 'secondary'"
                aria-label="Gras"
                @click="toggleBold"
            />
            <Button
                type="button"
                label="I"
                text
                size="small"
                class="italic"
                :severity="editor.isActive('italic') ? 'primary' : 'secondary'"
                aria-label="Italique"
                @click="toggleItalic"
            />
            <Button
                type="button"
                label="H2"
                text
                size="small"
                :severity="editor.isActive('heading', { level: 2 }) ? 'primary' : 'secondary'"
                aria-label="Titre 2"
                @click="toggleHeading(2)"
            />
            <Button
                type="button"
                label="H3"
                text
                size="small"
                :severity="editor.isActive('heading', { level: 3 }) ? 'primary' : 'secondary'"
                aria-label="Titre 3"
                @click="toggleHeading(3)"
            />
            <Button
                type="button"
                icon="pi pi-list"
                text
                size="small"
                :severity="editor.isActive('bulletList') ? 'primary' : 'secondary'"
                aria-label="Liste à puces"
                @click="toggleBulletList"
            />
            <Button
                type="button"
                icon="pi pi-sort-numeric-down"
                text
                size="small"
                :severity="editor.isActive('orderedList') ? 'primary' : 'secondary'"
                aria-label="Liste numérotée"
                @click="toggleOrderedList"
            />
            <Button
                type="button"
                icon="pi pi-comment"
                text
                size="small"
                :severity="editor.isActive('blockquote') ? 'primary' : 'secondary'"
                aria-label="Encadré / citation"
                title="Encadré / citation"
                @click="toggleBlockquote"
            />
            <Button
                type="button"
                icon="pi pi-minus"
                text
                size="small"
                severity="secondary"
                aria-label="Séparateur"
                title="Séparateur"
                @click="insertHorizontalRule"
            />
            <Button
                v-for="alignment in alignments"
                :key="alignment.value"
                type="button"
                :icon="alignment.icon"
                text
                size="small"
                :severity="editor.isActive({ textAlign: alignment.value }) ? 'primary' : 'secondary'"
                :aria-label="alignment.label"
                @click="setAlignment(alignment.value)"
            />
            <Button
                type="button"
                icon="pi pi-link"
                text
                size="small"
                :severity="editor.isActive('link') ? 'primary' : 'secondary'"
                aria-label="Lien"
                @click="openLinkPopover"
            />
            <Button
                type="button"
                icon="pi pi-image"
                text
                size="small"
                severity="secondary"
                :loading="uploadingImage"
                aria-label="Insérer une image"
                @click="pickImage"
            />
            <Button
                type="button"
                icon="pi pi-youtube"
                text
                size="small"
                severity="secondary"
                aria-label="Insérer une vidéo YouTube"
                @click="openVideoPopover"
            />
            <input ref="imageInput" type="file" accept="image/*" class="hidden" @change="onImageSelected" />

            <Popover ref="linkPopover">
                <div class="flex items-center gap-2 p-1">
                    <InputText v-model="linkUrl" placeholder="https://…" class="w-64" @keydown.enter.prevent="applyLink" />
                    <Button type="button" label="Appliquer" size="small" @click="applyLink" />
                </div>
                <label class="flex items-center gap-2 p-1 text-sm">
                    <Checkbox v-model="linkAsButton" binary input-id="link-as-button" />
                    Afficher comme bouton
                </label>
            </Popover>

            <Popover ref="videoPopover">
                <div class="flex items-center gap-2 p-1">
                    <InputText
                        v-model="videoUrl"
                        placeholder="https://www.youtube.com/watch?v=…"
                        class="w-72"
                        @keydown.enter.prevent="applyVideo"
                    />
                    <Button type="button" label="Insérer" size="small" @click="applyVideo" />
                </div>
                <p v-if="videoError" class="px-1 text-xs text-red-600">{{ videoError }}</p>
            </Popover>
        </div>

        <EditorContent
            class="max-w-none px-3 py-2 text-sm text-neutral-900 dark:text-white [&_.ProseMirror]:min-h-[10rem] [&_.ProseMirror]:outline-none [&_.ProseMirror_a]:text-emerald-600 [&_.ProseMirror_a]:underline [&_.ProseMirror_h2]:mt-3 [&_.ProseMirror_h2]:text-lg [&_.ProseMirror_h2]:font-semibold [&_.ProseMirror_h3]:mt-2 [&_.ProseMirror_h3]:text-base [&_.ProseMirror_h3]:font-semibold [&_.ProseMirror_img]:max-w-full [&_.ProseMirror_img]:rounded [&_.ProseMirror_ol]:list-decimal [&_.ProseMirror_ol]:pl-5 [&_.ProseMirror_p]:my-2 [&_.ProseMirror_ul]:list-disc [&_.ProseMirror_ul]:pl-5 [&_.ProseMirror_blockquote]:my-3 [&_.ProseMirror_blockquote]:border-l-4 [&_.ProseMirror_blockquote]:border-emerald-500 [&_.ProseMirror_blockquote]:bg-emerald-50 [&_.ProseMirror_blockquote]:px-3 [&_.ProseMirror_blockquote]:py-1 dark:[&_.ProseMirror_blockquote]:bg-emerald-950 [&_.ProseMirror_hr]:my-4 [&_.ProseMirror_hr]:border-gray-300 [&_.ProseMirror_iframe]:aspect-video [&_.ProseMirror_iframe]:h-auto [&_.ProseMirror_iframe]:w-full [&_.ProseMirror_iframe]:max-w-xl [&_.ProseMirror_a.cms-button]:inline-block [&_.ProseMirror_a.cms-button]:rounded [&_.ProseMirror_a.cms-button]:bg-emerald-600 [&_.ProseMirror_a.cms-button]:px-3 [&_.ProseMirror_a.cms-button]:py-1 [&_.ProseMirror_a.cms-button]:text-white [&_.ProseMirror_a.cms-button]:no-underline [&_.ProseMirror_p.is-editor-empty:first-child::before]:pointer-events-none [&_.ProseMirror_p.is-editor-empty:first-child::before]:float-left [&_.ProseMirror_p.is-editor-empty:first-child::before]:h-0 [&_.ProseMirror_p.is-editor-empty:first-child::before]:text-neutral-400 [&_.ProseMirror_p.is-editor-empty:first-child::before]:content-[attr(data-placeholder)]"
            :editor="editor"
        />
    </div>

    <InputError :message="error || uploadError" />
</template>

<style scoped>
/* The resize handles are plain DOM nodes tiptap injects itself (not
   through Vue's template), so scoped styles need :deep() to reach them.
   The library only sets position:absolute inline — no size/color/cursor —
   so without this they're invisible 0×0 elements. */
:deep([data-resize-handle]) {
    width: 0.65rem;
    height: 0.65rem;
    border-radius: 9999px;
    background-color: var(--p-emerald-600, #059669);
    border: 2px solid white;
    opacity: 0;
    transition: opacity 100ms;
}

/* :active (not just wrapper :hover) keeps the handle visible for the
   whole drag even once the pointer moves past the wrapper's bounds while
   enlarging the image — :hover alone would fade it mid-drag. */
:deep([data-resize-wrapper]:hover [data-resize-handle]),
:deep([data-resize-handle]:active) {
    opacity: 1;
}

:deep([data-resize-handle='top-left']) {
    cursor: nwse-resize;
    transform: translate(-50%, -50%);
}

:deep([data-resize-handle='top-right']) {
    cursor: nesw-resize;
    transform: translate(50%, -50%);
}

:deep([data-resize-handle='bottom-left']) {
    cursor: nesw-resize;
    transform: translate(-50%, 50%);
}

:deep([data-resize-handle='bottom-right']) {
    cursor: nwse-resize;
    transform: translate(50%, 50%);
}
</style>
