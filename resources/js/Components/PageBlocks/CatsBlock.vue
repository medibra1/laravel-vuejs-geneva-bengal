<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import CatCard from '@/Components/CatCard.vue';
import SectionHeading from '@/Components/SectionHeading.vue';
import type { Cat } from '@/types/models';

defineProps<{
    data: { title: string; cats: Cat[]; color: { name: string; slug: string } | null };
}>();
</script>

<template>
    <section class="border-t border-gray-200 py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-6">
            <SectionHeading :script="data.title || $t('catsList.heading_script')" center />
            <template v-if="data.cats.length">
                <div class="mt-12 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <CatCard v-for="cat in data.cats" :key="cat.id" :cat="cat" />
                </div>
                <div class="mt-10 text-center">
                    <Link :href="data.color ? route('cats.index.color', data.color.slug) : route('cats.index')" class="btn-outline-brand">
                        {{ $t('pageBlocks.all_kittens') }}
                    </Link>
                </div>
            </template>
            <!-- Nothing to list: point to the waiting list rather than a bare "no results". -->
            <div v-else class="mx-auto mt-8 max-w-xl text-center">
                <p class="text-neutral-600">{{ $t('pageBlocks.no_kittens') }}</p>
                <Link :href="route('pages.contact', { raison: 'liste-attente' })" class="btn-outline-brand mt-6">{{ $t('pageBlocks.join_waiting_list') }}</Link>
            </div>
        </div>
    </section>
</template>
