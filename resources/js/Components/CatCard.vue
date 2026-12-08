<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ResponsiveImage from '@/Components/ResponsiveImage.vue';
import type { Cat } from '@/types/models';

/**
 * Kitten card linking to its detail page — shared by the available
 * kittens listing and the CMS "available kittens" page block.
 */
withDefaults(
    defineProps<{
        cat: Cat;
        /** Load the photo eagerly (first row, above the fold). */
        eager?: boolean;
    }>(),
    { eager: false },
);
</script>

<template>
    <Link
        :href="route('cats.show', cat.slug)"
        class="group block overflow-hidden rounded-2xl border border-gray-200 bg-white text-center shadow-sm transition hover:shadow-lg"
    >
        <div class="aspect-square overflow-hidden bg-gray-100">
            <ResponsiveImage
                v-if="cat.photos.length"
                :sm="cat.photos[0].sm_url"
                :md="cat.photos[0].md_url"
                :fallback="cat.photos[0].url"
                :alt="cat.name"
                sizes="(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw"
                class="h-full w-full object-cover transition group-hover:scale-105"
                :eager="eager"
            />
            <div v-else class="flex h-full items-center justify-center text-gray-400">
                {{ $t('common.no_photo') }}
            </div>
        </div>
        <div class="p-5">
            <h3 class="font-heading text-brand-gray text-base font-bold uppercase tracking-wide">
                {{ cat.name }} — {{ cat.status === 'disponible' ? $t('common.status_available') : $t('common.status_waiting') }}
            </h3>
            <p class="text-brand-tan-contrast mt-1 text-sm">
                Bengal {{ cat.color?.name }} {{ cat.sex === 'male' ? $t('common.male_lower') : $t('common.female_lower') }}
            </p>
            <span class="text-brand-green-contrast mt-3 inline-block text-sm font-semibold uppercase tracking-wide">
                {{ $t('common.read_more') }} →
            </span>
        </div>
    </Link>
</template>
