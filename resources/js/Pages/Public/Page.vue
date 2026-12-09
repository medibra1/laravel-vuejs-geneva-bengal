<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, type Component } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import SectionHeading from '@/Components/SectionHeading.vue';
import PageBanner from '@/Components/PageBanner.vue';
import RichTextBlock from '@/Components/PageBlocks/RichTextBlock.vue';
import ImageTextBlock from '@/Components/PageBlocks/ImageTextBlock.vue';
import GalleryBlock from '@/Components/PageBlocks/GalleryBlock.vue';
import CtaBlock from '@/Components/PageBlocks/CtaBlock.vue';
import CatsBlock from '@/Components/PageBlocks/CatsBlock.vue';
import FaqBlock from '@/Components/PageBlocks/FaqBlock.vue';
import TestimonialsBlock from '@/Components/PageBlocks/TestimonialsBlock.vue';
import ContactFormBlock from '@/Components/PageBlocks/ContactFormBlock.vue';
import NewsletterBlock from '@/Components/PageBlocks/NewsletterBlock.vue';
import type { BannerImage, PageBlockType, PublicPageBlock } from '@/types/models';

interface SiblingPage {
    slug: string;
    title: string;
}

/** Only set when an admin previews the page from the back-office. */
interface PreviewInfo {
    is_published: boolean;
    edit_url: string;
}

const props = defineProps<{
    page: {
        slug: string;
        title: string;
        intro: string | null;
        meta_title: string | null;
        meta_description: string | null;
        cover: BannerImage | null;
    };
    blocks: PublicPageBlock[];
    siblings?: SiblingPage[];
    preview?: PreviewInfo;
    prefilledCat?: { id: number; name: string } | null;
    prefilledWaitingList?: { color: string | null } | null;
}>();

/** One public component per block type — see App\Enums\PageBlockType. */
const blockComponents: Record<PageBlockType, Component> = {
    rich_text: RichTextBlock,
    image_text: ImageTextBlock,
    gallery: GalleryBlock,
    cta: CtaBlock,
    cats: CatsBlock,
    faq: FaqBlock,
    testimonials: TestimonialsBlock,
    contact_form: ContactFormBlock,
    newsletter: NewsletterBlock,
};

/**
 * Full-width sections (own background, borders and vertical padding)
 * versus blocks that sit in the page's reading column. Drives the spacing
 * between blocks so consecutive text blocks flow like one article.
 */
const sectionTypes: PageBlockType[] = ['cats', 'faq', 'testimonials', 'contact_form', 'newsletter'];

function isSection(block: PublicPageBlock): boolean {
    return sectionTypes.includes(block.type);
}

function blockProps(block: PublicPageBlock): Record<string, unknown> {
    return block.type === 'contact_form'
        ? { prefilledCat: props.prefilledCat ?? null, prefilledWaitingList: props.prefilledWaitingList ?? null }
        : { data: block.data };
}

const coverSlides = computed<BannerImage[]>(() => (props.page.cover ? [props.page.cover] : []));
const ogImage = computed(() => props.page.cover?.image_lg_url ?? props.page.cover?.image_url ?? null);

// Previous/next within the page's menu group. A previewed draft isn't in
// the (published-only) sibling list, so it simply gets no prev/next.
const siblings = computed(() => props.siblings ?? []);
const siblingIndex = computed(() => siblings.value.findIndex((sibling) => sibling.slug === props.page.slug));
const previousSibling = computed(() => (siblingIndex.value > 0 ? siblings.value[siblingIndex.value - 1] : null));
const nextSibling = computed(() =>
    siblingIndex.value >= 0 && siblingIndex.value < siblings.value.length - 1 ? siblings.value[siblingIndex.value + 1] : null,
);

// A trailing full-width section already brings its own bottom padding.
const endsWithSection = computed(() => {
    const last = props.blocks[props.blocks.length - 1];

    return siblings.value.length <= 1 && last !== undefined && isSection(last);
});
</script>

<template>
    <Head :title="page.meta_title ?? page.title">
        <meta v-if="page.meta_description" head-key="description" name="description" :content="page.meta_description" />
        <meta head-key="og:title" property="og:title" :content="page.meta_title ?? page.title" />
        <meta v-if="page.meta_description" head-key="og:description" property="og:description" :content="page.meta_description" />
        <meta v-if="ogImage" head-key="og:image" property="og:image" :content="ogImage" />
    </Head>

    <PublicLayout>
        <!-- Admin preview strip: French only, like the rest of the back-office. -->
        <div v-if="preview" class="sticky top-0 z-50 flex flex-wrap items-center justify-center gap-3 bg-amber-100 px-4 py-2 text-sm text-amber-900">
            <span>
                <i class="pi pi-eye mr-1" />
                Aperçu — {{ preview.is_published ? 'page publiée' : 'brouillon, non visible sur le site' }}
            </span>
            <a :href="preview.edit_url" class="font-semibold underline">Retour à l'édition</a>
        </div>

        <PageBanner v-if="coverSlides.length" :script="page.title" :slides="coverSlides" />

        <article class="pt-16 sm:pt-24" :class="endsWithSection ? '' : 'pb-16 sm:pb-24'">
            <header class="mx-auto max-w-4xl px-6">
                <SectionHeading v-if="!coverSlides.length" :script="page.title" />
                <p v-if="page.intro" class="text-brand-gray mt-6 text-xl leading-relaxed whitespace-pre-line first:mt-0 sm:text-2xl">
                    {{ page.intro }}
                </p>
            </header>

            <component
                :is="blockComponents[block.type]"
                v-for="block in blocks"
                :key="block.id"
                v-bind="blockProps(block)"
                :class="isSection(block) ? 'mt-16 sm:mt-24' : 'mt-10'"
            />

            <div v-if="siblings.length > 1" class="mx-auto max-w-4xl px-6">
                <nav
                    v-if="siblings.length > 1"
                    class="mt-16 border-t border-gray-200 pt-8"
                    :aria-label="$t('page.in_this_section')"
                >
                    <div class="flex flex-wrap justify-between gap-4">
                        <Link
                            v-if="previousSibling"
                            :href="route('pages.show', previousSibling.slug)"
                            class="hover:text-brand-green group flex max-w-[45%] flex-col text-left"
                        >
                            <span class="text-xs tracking-widest text-neutral-500 uppercase"><i class="pi pi-arrow-left mr-1 text-xs" />{{ $t('page.previous') }}</span>
                            <span class="font-heading text-brand-gray group-hover:text-brand-green mt-1 font-semibold">{{ previousSibling.title }}</span>
                        </Link>
                        <span v-else />
                        <Link
                            v-if="nextSibling"
                            :href="route('pages.show', nextSibling.slug)"
                            class="hover:text-brand-green group ml-auto flex max-w-[45%] flex-col text-right"
                        >
                            <span class="text-xs tracking-widest text-neutral-500 uppercase">{{ $t('page.next') }}<i class="pi pi-arrow-right ml-1 text-xs" /></span>
                            <span class="font-heading text-brand-gray group-hover:text-brand-green mt-1 font-semibold">{{ nextSibling.title }}</span>
                        </Link>
                    </div>
    
                    <div class="mt-8 rounded-[10px] bg-white p-6 shadow-sm">
                        <h2 class="font-heading text-brand-gray text-sm font-bold tracking-wide uppercase">{{ $t('page.in_this_section') }}</h2>
                        <ul class="mt-3 space-y-2">
                            <li v-for="sibling in siblings" :key="sibling.slug">
                                <span v-if="sibling.slug === page.slug" class="text-brand-green-contrast font-semibold" aria-current="page">
                                    {{ sibling.title }}
                                </span>
                                <Link v-else :href="route('pages.show', sibling.slug)" class="hover:text-brand-green text-neutral-700">
                                    {{ sibling.title }}
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
        </article>
    </PublicLayout>
</template>
