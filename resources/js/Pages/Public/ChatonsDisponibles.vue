<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import PageBanner from '@/Components/PageBanner.vue';
import SectionHeading from '@/Components/SectionHeading.vue';
import NewsletterForm from '@/Components/NewsletterForm.vue';
import { useFeatures } from '@/Composables/useFeatures';
import CatCard from '@/Components/CatCard.vue';
import type { PageProps } from '@/types';
import type { Cat, Gallery } from '@/types/models';

const props = defineProps<{
    cats: Cat[];
    activeColorSlug: string | null;
    heroSlides: Gallery[];
}>();
const features = useFeatures();

const page = usePage<PageProps>();
const activeColor = computed(() => page.props.colors.find((color) => color.slug === props.activeColorSlug));

const waitingListHref = computed(() =>
    route('pages.contact', activeColor.value ? { raison: 'liste-attente', couleur: activeColor.value.slug } : { raison: 'liste-attente' }),
);
</script>

<template>
    <Head :title="$t('catsList.meta_title')">
        <meta
            head-key="description"
            name="description"
            :content="$t('catsList.meta_description')"
        />
    </Head>

    <PublicLayout>
        <PageBanner :script="$t('catsList.banner_script')" :subtitle="$t('catsList.banner_subtitle')" :slides="heroSlides" />

        <section id="nos-chatons" class="mx-auto max-w-7xl px-6 py-16 sm:py-24">
            <SectionHeading :script="$t('catsList.heading_script')" :title="$t('catsList.heading_title')" center />

            <div v-if="activeColor" class="mt-8 flex items-center justify-center gap-3 text-sm">
                <span class="text-brand-gray">
                    {{ $t('catsList.filtered_by_color') }} <strong>{{ activeColor.name }}</strong>
                </span>
                <Link :href="route('cats.index')" class="text-brand-green-contrast font-semibold underline hover:no-underline">
                    {{ $t('catsList.reset') }}
                </Link>
            </div>

            <div v-if="cats.length" class="mt-12 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <CatCard v-for="(cat, index) in cats" :key="cat.id" :cat="cat" :eager="index < 4" />
            </div>

            <div v-else class="mt-12 pt-16 text-center">
                <h2 class="text-xl font-semibold text-neutral-900">{{ $t('catsList.no_results_heading') }}</h2>
                <p class="mt-2 text-neutral-600">
                    <template v-if="activeColor">
                        {{ $t('catsList.no_results_color', { color: activeColor.name }) }}
                    </template>
                    <template v-else>
                        {{ $t('catsList.no_results_generic') }}
                    </template>
                </p>
            </div>

            <!-- A kitten of the wanted color may only come with a future
                 litter: always offer the waiting list, prefilled with the
                 color being browsed. -->
            <div class="mx-auto mt-12 max-w-2xl rounded-[10px] bg-white px-6 py-8 text-center shadow-sm">
                <h2 class="font-heading text-brand-gray text-lg font-bold tracking-wide uppercase">{{ $t('catsList.waiting_list_title') }}</h2>
                <p class="mt-3 text-neutral-700">
                    {{
                        activeColor
                            ? $t('catsList.waiting_list_text_color', { color: activeColor.name })
                            : $t('catsList.waiting_list_text')
                    }}
                </p>
                <Link :href="waitingListHref" class="btn-outline-brand mt-6">{{ $t('catsList.waiting_list_button') }}</Link>
            </div>
        </section>

        <section v-if="features.newsletter" class="bg-brand-canvas border-t border-gray-200 py-16 sm:py-24">
            <div class="mx-auto max-w-3xl px-6 text-center">
                <SectionHeading :script="$t('newsletter.section_script')" :title="$t('newsletter.section_title')" center />
                <div class="mt-6 flex justify-center">
                    <NewsletterForm class="w-full max-w-md" />
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
