<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import Select from 'primevue/select';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import LegalPageNotice from '@/Components/LegalPageNotice.vue';
import SocialLinks from '@/Components/SocialLinks.vue';
import type { PageProps } from '@/types';

const props = defineProps<{
    /** Kitten preselected via /contact?chaton={slug} ("Adopte moi" button). */
    prefilledCat?: { id: number; name: string } | null;
    /** Waiting list preselected via /contact?raison=liste-attente[&couleur={slug}]. */
    prefilledWaitingList?: { color: string | null } | null;
}>();

const pageCtx = usePage<PageProps>();
const honeypot = pageCtx.props.honeypot;
const address = computed(() => pageCtx.props.address);
const phone = computed(() => pageCtx.props.phone);
const email = computed(() => pageCtx.props.email);
const socialLinks = computed(() => pageCtx.props.socialLinks);
const { t } = useI18n();

const reasonOptions = computed(() => [
    { label: t('contact.reason_adopt'), value: 'adopt' },
    { label: t('contact.reason_waiting_list'), value: 'waiting_list' },
    { label: t('contact.reason_question'), value: 'question' },
]);

function initialMessage(): string {
    if (props.prefilledCat) {
        return t('contact.prefilled_message', { name: props.prefilledCat.name });
    }

    if (props.prefilledWaitingList) {
        return props.prefilledWaitingList.color
            ? t('contact.waiting_list_message_color', { color: props.prefilledWaitingList.color })
            : t('contact.waiting_list_message');
    }

    return '';
}

const contactForm = useForm({
    name: '',
    email: '',
    reason: props.prefilledCat ? 'adopt' : props.prefilledWaitingList ? 'waiting_list' : 'question',
    cat_id: props.prefilledCat?.id ?? null,
    city: '',
    message: initialMessage(),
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
    <section class="bg-brand-canvas border-t border-gray-200 py-16 sm:py-24">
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
</template>
