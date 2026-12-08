<script setup lang="ts">
import { ref } from 'vue';
import Button from 'primevue/button';
import InputError from '@/Components/InputError.vue';
import { useImageUpload } from '@/Composables/useImageUpload';

/**
 * Image choice for image/gallery blocks: uploads straight away and hands
 * back the media id — the block stores ids, the public page resolves them
 * to responsive URLs. `thumbnails` maps id → preview URL (from the server
 * for existing images, from the upload response for new ones).
 */
const props = withDefaults(
    defineProps<{
        thumbnails: Record<number, string>;
        multiple?: boolean;
        error?: string;
    }>(),
    { multiple: false, error: undefined },
);

const ids = defineModel<number[]>({ required: true });

const emit = defineEmits<{
    uploaded: [id: number, url: string];
}>();

const input = ref<HTMLInputElement>();
const { upload, uploading, error: uploadError } = useImageUpload();

async function onFilesSelected(event: Event): Promise<void> {
    const target = event.target as HTMLInputElement;
    const files = Array.from(target.files ?? []);
    target.value = '';

    for (const file of props.multiple ? files : files.slice(0, 1)) {
        const uploaded = await upload(file);
        if (!uploaded) break;

        emit('uploaded', uploaded.id, uploaded.url);
        ids.value = props.multiple ? [...ids.value, uploaded.id] : [uploaded.id];
    }
}

function remove(index: number): void {
    ids.value = ids.value.filter((_, i) => i !== index);
}

function move(index: number, offset: -1 | 1): void {
    const next = [...ids.value];
    const [moved] = next.splice(index, 1);
    next.splice(index + offset, 0, moved);
    ids.value = next;
}
</script>

<template>
    <div>
        <div v-if="ids.length" class="flex flex-wrap gap-3">
            <div v-for="(id, index) in ids" :key="`${id}-${index}`" class="group relative">
                <img
                    :src="thumbnails[id]"
                    alt=""
                    class="h-24 w-24 rounded border border-gray-200 bg-gray-100 object-cover dark:border-neutral-600"
                />
                <div class="absolute inset-x-0 bottom-0 flex justify-center gap-0.5 rounded-b bg-black/50 opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100">
                    <Button
                        v-if="multiple && index > 0"
                        type="button"
                        icon="pi pi-arrow-left"
                        text
                        size="small"
                        class="!text-white"
                        aria-label="Déplacer à gauche"
                        @click="move(index, -1)"
                    />
                    <Button type="button" icon="pi pi-trash" text size="small" class="!text-white" aria-label="Retirer l'image" @click="remove(index)" />
                    <Button
                        v-if="multiple && index < ids.length - 1"
                        type="button"
                        icon="pi pi-arrow-right"
                        text
                        size="small"
                        class="!text-white"
                        aria-label="Déplacer à droite"
                        @click="move(index, 1)"
                    />
                </div>
            </div>
        </div>

        <Button
            type="button"
            :label="multiple ? 'Ajouter des photos' : ids.length ? 'Remplacer la photo' : 'Choisir une photo'"
            icon="pi pi-upload"
            severity="secondary"
            outlined
            size="small"
            :loading="uploading"
            :class="{ 'mt-3': ids.length }"
            @click="input?.click()"
        />
        <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" :multiple="multiple" @change="onFilesSelected" />
        <InputError :message="error || uploadError" />
    </div>
</template>
