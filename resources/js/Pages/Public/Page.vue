<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import NewsletterForm from '@/Components/NewsletterForm.vue';
import SectionHeading from '@/Components/SectionHeading.vue';
import SocialLinks from '@/Components/SocialLinks.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import LegalPageNotice from '@/Components/LegalPageNotice.vue';
import PageBanner from '@/Components/PageBanner.vue';
import Select from 'primevue/select';
import type { PageProps } from '@/types';
import type { BannerImage } from '@/types/models';

interface PublicTestimonial {
    id: number;
    author_name: string;
    quote: string;
    rating: number | null;
}

interface PublicFaqItem {
    id: number;
    question: string;
    answer: string;
}

interface SiblingPage {
    slug: string;
    title: string;
}

/** Only set when an admin previews the page from the back-office. */
interface PreviewInfo {
    is_published: boolean;
    edit_url: string;
}

interface PrefilledCat {
    id: number;
    name: string;
}

const props = defineProps<{
    page: {
        slug: string;
        title: string;
        intro: string | null;
        body: string | null;
        meta_title: string | null;
        meta_description: string | null;
        cover: BannerImage | null;
    };
    siblings?: SiblingPage[];
    preview?: PreviewInfo;
    testimonials?: PublicTestimonial[];
    prefilledCat?: PrefilledCat | null;
    faqItems?: PublicFaqItem[];
}>();

const pageCtx = usePage<PageProps>();
const honeypot = pageCtx.props.honeypot;
const address = computed(() => pageCtx.props.address);
const phone = computed(() => pageCtx.props.phone);
const email = computed(() => pageCtx.props.email);
const socialLinks = computed(() => pageCtx.props.socialLinks);
const { t } = useI18n();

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

// Single-open accordion, same on every breakpoint — the reference site
// (genevabengals.ch/chaton-bengal-a-vendre) only does this toggle on
// mobile and shows a flat grid on desktop; ours uses it everywhere.
const openFaqId = ref<number | null>(null);

function toggleFaq(id: number): void {
    openFaqId.value = openFaqId.value === id ? null : id;
}

const reasonOptions = computed(() => [
    { label: t('contact.reason_adopt'), value: 'adopt' },
    { label: t('contact.reason_waiting_list'), value: 'waiting_list' },
    { label: t('contact.reason_question'), value: 'question' },
]);

const contactForm = useForm({
    name: '',
    email: '',
    reason: props.prefilledCat ? 'adopt' : 'question',
    cat_id: props.prefilledCat?.id ?? null,
    city: '',
    message: props.prefilledCat ? t('contact.prefilled_message', { name: props.prefilledCat.name }) : '',
    [honeypot.nameFieldName]: '',
    [honeypot.validFromFieldName]: honeypot.encryptedValidFrom,
});

function submitContact(): void {
    contactForm.post(route('contact.store'), {
        preserveScroll: true,
        onSuccess: () => contactForm.reset('name', 'email', 'city', 'message'),
    });
}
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

        <article class="mx-auto max-w-4xl px-6 py-16 sm:py-24">
            <SectionHeading v-if="!coverSlides.length" :script="page.title" />
            <p v-if="page.intro" class="text-brand-gray mt-6 text-xl leading-relaxed whitespace-pre-line first:mt-0 sm:text-2xl">
                {{ page.intro }}
            </p>
            <div
                v-if="page.body"
                class="cms-content mt-6 max-w-none text-neutral-700"
                v-html="page.body"
            />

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
        </article>

        <section v-if="faqItems" class="border-t border-gray-200 py-16 sm:py-24">
            <div class="mx-auto flex max-w-3xl justify-center px-6">
                <div class="w-full">
                    <div v-if="faqItems.length" class="flex flex-col gap-4">
                        <div v-for="item in faqItems" :key="item.id" class="rounded-[10px] bg-white p-4 shadow-sm">
                            <h3
                                class="font-heading text-brand-gray flex h-[50px] cursor-pointer items-center justify-between gap-4 text-sm font-semibold tracking-wide uppercase"
                                @click="toggleFaq(item.id)"
                            >
                                {{ item.question }}
                                <span
                                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-brand-green text-white transition-transform duration-300 ease-in-out"
                                    :class="{ 'rotate-45': openFaqId === item.id }"
                                >
                                    <i class="pi pi-plus text-xs" />
                                </span>
                            </h3>
                            <div
                                class="grid transition-[grid-template-rows] duration-300 ease-in-out"
                                :class="openFaqId === item.id ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                            >
                                <div class="overflow-hidden">
                                    <p class="mt-2 text-neutral-700 opacity-0 transition-opacity duration-300 ease-in-out" :class="{ 'opacity-100': openFaqId === item.id }">
                                        {{ item.answer }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p v-else class="mt-4 text-neutral-500">{{ $t('faq.empty') }}</p>
                </div>
            </div>
        </section>

        <section v-if="testimonials" id="temoignages" class="bg-brand-canvas border-t border-gray-200 py-16 sm:py-24">
            <div class="mx-auto max-w-4xl px-6 text-center">
                <SectionHeading :script="$t('testimonials.section_script')" center />
                <div v-if="testimonials.length" class="mt-8 space-y-8 text-left">
                    <blockquote v-for="testimonial in testimonials" :key="testimonial.id">
                        <p class="text-lg italic text-neutral-700">&ldquo;{{ testimonial.quote }}&rdquo;</p>
                        <footer class="mt-2 text-sm text-neutral-500">
                            — {{ testimonial.author_name }}
                            <span v-if="testimonial.rating"> ({{ testimonial.rating }}/5)</span>
                        </footer>
                    </blockquote>
                </div>
                <p v-else class="mt-4 text-neutral-500">{{ $t('testimonials.empty') }}</p>
            </div>
        </section>

        <section v-if="testimonials" class="border-t border-gray-200 py-16 sm:py-24">
            <div class="mx-auto max-w-3xl px-6 text-center">
                <SectionHeading :script="$t('newsletter.section_script')" :title="$t('newsletter.section_title')" center />
                <div class="mt-6 flex justify-center">
                    <NewsletterForm class="w-full max-w-md" />
                </div>
            </div>
        </section>

        <section v-if="page.slug === 'contact'" class="bg-brand-canvas border-t border-gray-200 py-16 sm:py-24">
            <div class="mx-auto grid max-w-4xl gap-12 px-6 md:grid-cols-2">
                <div>
                    <h2 class="font-heading text-brand-gray text-2xl font-bold uppercase tracking-wide">{{ $t('contact.heading') }}</h2>
                    <p v-if="address" class="mt-4 text-neutral-700">{{ address }}</p>
                    <p v-if="phone" class="mt-2 text-neutral-700">
                        <a :href="`tel:${phone}`" class="hover:text-brand-green">{{ phone }}</a>
                    </p>
                    <p v-if="email" class="mt-2 text-neutral-700">
                        <a :href="`mailto:${email}`" class="hover:text-brand-green">{{ email }}</a>
                    </p>
                    <SocialLinks class="[&_a]:hover:text-brand-green mt-4 text-brand-gray" v-bind="socialLinks" />
                </div>

                <form class="space-y-4" @submit.prevent="submitContact">
                    <div v-if="honeypot.enabled" style="display: none" aria-hidden="true">
                        <input :id="honeypot.nameFieldName"
                            v-model="(contactForm as Record<string, string>)[honeypot.nameFieldName]" type="text"
                            tabindex="-1" autocomplete="off" />
                        <input v-model="(contactForm as Record<string, string>)[honeypot.validFromFieldName]"
                            type="text" tabindex="-1" autocomplete="off" />
                    </div>

                    <div v-if="prefilledCat" class="rounded-md bg-emerald-50 px-4 py-2 text-sm text-emerald-800">
                        {{ $t('contact.about_cat') }} <strong>{{ prefilledCat.name }}</strong>
                    </div>

                    <div>
                        <InputLabel for="name" :value="$t('contact.label_name')" />
                        <input id="name" v-model="contactForm.name" class="mt-1 w-full rounded-md border-gray-300" />
                        <InputError :message="contactForm.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="email" :value="$t('contact.label_email')" />
                        <input id="email" v-model="contactForm.email" type="email"
                            class="mt-1 w-full rounded-md border-gray-300" />
                        <InputError :message="contactForm.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="reason" :value="$t('contact.label_reason')" />
                        <Select id="reason" v-model="contactForm.reason" :options="reasonOptions" option-label="label"
                            option-value="value" class="mt-1 w-full" />
                        <InputError :message="contactForm.errors.reason" />
                    </div>

                    <div>
                        <InputLabel for="city" :value="$t('contact.label_city')" />
                        <input id="city" v-model="contactForm.city" class="mt-1 w-full rounded-md border-gray-300" />
                        <InputError :message="contactForm.errors.city" />
                    </div>

                    <div>
                        <InputLabel for="message" :value="$t('contact.label_message')" />
                        <textarea id="message" v-model="contactForm.message" rows="5"
                            class="mt-1 w-full rounded-md border-gray-300" />
                        <InputError :message="contactForm.errors.message" />
                    </div>

                    <LegalPageNotice slug="politique-de-confidentialite" text-key="legal.privacy_notice" link-key="legal.privacy_link" />
                    <button type="submit" class="btn-outline-brand" :disabled="contactForm.processing">{{ $t('contact.submit') }}</button>
                    <p v-if="contactForm.recentlySuccessful" class="text-brand-green-contrast text-sm">
                        {{ $t('contact.success') }}
                    </p>
                </form>
            </div>
        </section>
    </PublicLayout>
</template>

<style scoped>
/* Styles for the CMS body HTML (RichTextEditor.vue output, sanitized by
   the 'cms' purifier profile). :deep() because v-html content isn't
   compiled with this component's scope id. */
.cms-content :deep(h2) {
    margin-top: 2rem;
    font-family: var(--font-heading);
    font-size: 1.5rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.025em;
    color: var(--color-brand-gray);
}
.cms-content :deep(h3) {
    margin-top: 1.5rem;
    font-size: 1.125rem;
    font-weight: 600;
}
.cms-content :deep(p) {
    margin-top: 1rem;
    line-height: 1.75;
}
.cms-content > :deep(:first-child) {
    margin-top: 0;
}
.cms-content :deep(ul) {
    margin-top: 0.5rem;
    list-style: disc;
    padding-left: 1.5rem;
}
.cms-content :deep(ol) {
    margin-top: 0.5rem;
    list-style: decimal;
    padding-left: 1.5rem;
}
.cms-content :deep(li) {
    margin-top: 0.25rem;
}
.cms-content :deep(a) {
    color: var(--color-brand-green-contrast);
    text-decoration: underline;
}
.cms-content :deep(img) {
    margin-top: 1rem;
    max-width: 100%;
    height: auto;
    border-radius: 0.375rem;
}
/* Blockquote doubles as the editor's "Encadré" (callout box). */
.cms-content :deep(blockquote) {
    margin-top: 1.5rem;
    border-left: 4px solid var(--color-brand-green);
    border-radius: 0 10px 10px 0;
    /* White card on the public site's gray canvas, like the FAQ items. */
    background-color: #fff;
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.05);
    padding: 1rem 1.25rem;
}
.cms-content :deep(blockquote > :first-child) {
    margin-top: 0;
}
.cms-content :deep(hr) {
    margin: 2.5rem auto;
    width: 6rem;
    border: 0;
    border-top: 2px solid var(--color-brand-green);
}
.cms-content :deep(iframe) {
    margin-top: 1.5rem;
    width: 100%;
    height: auto;
    aspect-ratio: 16 / 9;
    border: 0;
    border-radius: 10px;
}
.cms-content :deep(a.cms-button) {
    /* Same look as the site's .btn-outline-brand (resources/css/app.css),
       the one CTA style used everywhere on the public site. */
    display: inline-flex;
    align-items: center;
    margin-top: 0.5rem;
    border: 2px solid var(--color-brand-green);
    border-radius: 14px;
    padding: 0.875rem 2rem;
    font-family: var(--font-heading);
    font-size: 0.875rem;
    font-weight: 600;
    letter-spacing: 0.025em;
    text-transform: uppercase;
    text-decoration: none;
    color: var(--color-brand-gray);
    transition:
        background-color 150ms,
        color 150ms;
}
.cms-content :deep(a.cms-button:hover) {
    background-color: var(--color-brand-green);
    color: #fff;
}
</style>
