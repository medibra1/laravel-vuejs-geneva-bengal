<script setup lang="ts">
import CmsHtml from '@/Components/CmsHtml.vue';
import ResponsiveImage from '@/Components/ResponsiveImage.vue';
import type { BlockImage } from '@/types/models';

defineProps<{
    data: { title: string; html: string; image: BlockImage | null; image_position: 'left' | 'right' };
}>();
</script>

<template>
    <div class="mx-auto max-w-4xl px-6">
        <div class="grid items-center gap-8 md:grid-cols-2 md:gap-12">
            <div v-if="data.image" :class="{ 'md:order-2': data.image_position === 'right' }">
                <ResponsiveImage
                    :sm="data.image.sm_url"
                    :md="data.image.md_url"
                    :lg="data.image.lg_url"
                    :fallback="data.image.url"
                    :alt="data.title"
                    sizes="(min-width: 768px) 420px, 100vw"
                    class="aspect-[4/3] w-full rounded-[10px] object-cover shadow-sm"
                />
            </div>
            <div :class="{ 'md:col-span-2': !data.image }">
                <h2 v-if="data.title" class="font-heading text-brand-gray text-2xl font-bold tracking-wide uppercase">
                    {{ data.title }}
                </h2>
                <CmsHtml v-if="data.html" :html="data.html" :class="{ 'mt-4': data.title }" />
            </div>
        </div>
    </div>
</template>
