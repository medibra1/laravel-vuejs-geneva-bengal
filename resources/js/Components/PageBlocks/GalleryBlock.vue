<script setup lang="ts">
import { ref } from 'vue';
import PhotoLightbox from '@/Components/PhotoLightbox.vue';
import ResponsiveImage from '@/Components/ResponsiveImage.vue';
import type { BlockImage } from '@/types/models';

defineProps<{ data: { title: string; images: BlockImage[] } }>();

const openIndex = ref<number | null>(null);
</script>

<template>
    <div v-if="data.images.length" class="mx-auto max-w-5xl px-6">
        <h2 v-if="data.title" class="font-heading text-brand-gray mb-6 text-2xl font-bold tracking-wide uppercase">
            {{ data.title }}
        </h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
            <button
                v-for="(image, index) in data.images"
                :key="image.url"
                type="button"
                class="group aspect-square overflow-hidden rounded-[10px] bg-gray-100"
                :aria-label="$t('pageBlocks.open_photo', { index: index + 1 })"
                @click="openIndex = index"
            >
                <ResponsiveImage
                    :sm="image.sm_url"
                    :md="image.md_url"
                    :fallback="image.url"
                    alt=""
                    sizes="(min-width: 640px) 33vw, 50vw"
                    class="h-full w-full object-cover transition group-hover:scale-105"
                />
            </button>
        </div>

        <PhotoLightbox v-model="openIndex" :photos="data.images.map((image) => ({ url: image.lg_url ?? image.url }))" />
    </div>
</template>
