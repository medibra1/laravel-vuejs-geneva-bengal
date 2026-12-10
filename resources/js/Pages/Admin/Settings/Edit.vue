<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import ToggleSwitch from 'primevue/toggleswitch';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import type { SiteFeatureSettings, SiteSettings } from '@/types/models';

const props = defineProps<{
    settings: SiteSettings;
    features: SiteFeatureSettings;
    logoUrl: string | null;
}>();

/**
 * Public-site module switches (App\Enums\SiteFeature). Turning one off
 * hides it from visitors and closes its URLs; nothing in the admin or in
 * the database is removed.
 */
const modules: { key: keyof SiteFeatureSettings; label: string; help: string; parent?: keyof SiteFeatureSettings }[] = [
    {
        key: 'feature_online_deposits',
        label: 'Réservation en ligne avec acompte',
        help: "Formulaire de paiement (carte, TWINT) sur la fiche d'un chaton. Désactivé : les visiteurs passent par le formulaire de contact. Les réservations saisies dans l'admin restent possibles.",
    },
    {
        key: 'feature_newsletter',
        label: 'Newsletter',
        help: "Formulaires d'inscription sur le site. Désactivé : les formulaires disparaissent ; les abonnés existants et leur lien de désinscription sont conservés.",
    },
    {
        key: 'feature_newsletter_double_opt_in',
        label: 'Confirmation de l\'inscription par e-mail',
        help: "Recommandé. L'inscription n'est validée qu'après un clic sur le lien reçu par e-mail, ce qui bloque les inscriptions faites par des robots ou avec l'adresse de quelqu'un d'autre. Désactivé : l'inscription est immédiate.",
        parent: 'feature_newsletter',
    },
    {
        key: 'feature_litters_page',
        label: 'Page « Portées prévues »',
        help: 'Page et lien du menu. Désactivé : la page renvoie une erreur 404 et sort du sitemap.',
    },
    {
        key: 'feature_breeders_page',
        label: 'Page « Nos chats reproducteurs »',
        help: 'Page et lien du menu. Désactivé : la page renvoie une erreur 404 et sort du sitemap.',
    },
];

const form = useForm({
    social_facebook: props.settings.social_facebook ?? '',
    social_instagram: props.settings.social_instagram ?? '',
    social_youtube: props.settings.social_youtube ?? '',
    social_tiktok: props.settings.social_tiktok ?? '',
    address: props.settings.address ?? '',
    phone: props.settings.phone ?? '',
    email: props.settings.email ?? '',
    deposit_amount: props.settings.deposit_amount ?? null,
    price_range_min: props.settings.price_range_min ?? null,
    price_range_max: props.settings.price_range_max ?? null,
    default_seo_title: props.settings.default_seo_title ?? '',
    default_seo_description: props.settings.default_seo_description ?? '',
    features: { ...props.features },
    logo: null as File | null,
});

function onLogoSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    form.logo = input.files?.[0] ?? null;
}

// form.* stays in centimes (what's stored and what admin.settings.update
// validates) — PrimeVue's InputNumber in currency mode reads/writes whole
// CHF, so it can't bind to those fields directly without silently
// truncating every amount to 1/100th of what was typed (100 CHF entered ->
// 100 saved -> "1.00 CHF" shown on the public site, which is exactly the
// bug this fixes).
function chfModel(key: 'deposit_amount' | 'price_range_min' | 'price_range_max') {
    return computed({
        get: () => (form[key] !== null ? form[key]! / 100 : null),
        set: (value: number | null) => {
            form[key] = value !== null ? Math.round(value * 100) : null;
        },
    });
}

const depositAmountChf = chfModel('deposit_amount');
const priceRangeMinChf = chfModel('price_range_min');
const priceRangeMaxChf = chfModel('price_range_max');

// Site information and module switches are two different concerns, so
// they get a tab each — but stay one form with one save button. The active
// tab survives the save (preserveState below), and a validation error
// sends the admin to the tab that holds it, since a hidden TabPanel's
// <InputError> would otherwise never show.
const activeTab = ref<'general' | 'modules'>('general');
const modulesHasError = computed(() => Object.keys(form.errors).some((key) => key.startsWith('features')));
const generalHasError = computed(() => Object.keys(form.errors).some((key) => !key.startsWith('features')));

watch(
    () => form.errors,
    () => {
        if (activeTab.value === 'general' && !generalHasError.value && modulesHasError.value) {
            activeTab.value = 'modules';
        } else if (activeTab.value === 'modules' && !modulesHasError.value && generalHasError.value) {
            activeTab.value = 'general';
        }
    },
);

// _method spoofing + forceFormData: a real PUT can't carry a file upload —
// same pattern as Admin/Galleries/Form.vue's update.
function submit(): void {
    form.transform((data) => ({ ...data, _method: 'put' })).post(route('admin.settings.update'), {
        forceFormData: true,
        preserveState: true,
        preserveScroll: true,
        // Otherwise the same file would be uploaded again on the next save.
        onSuccess: () => form.reset('logo'),
    });
}
</script>

<template>

    <Head title="Réglages du site" />

    <AdminLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-white">Réglages du site</h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
                <form class="bg-white dark:bg-neutral-800 p-6 shadow-sm sm:rounded-lg" @submit.prevent="submit">
                    <Tabs v-model:value="activeTab">
                        <TabList>
                            <Tab value="general">
                                Informations du site
                                <span v-if="generalHasError" class="ml-1 inline-block h-1.5 w-1.5 rounded-full bg-red-500" aria-label="Erreur" />
                            </Tab>
                            <Tab value="modules">
                                Modules du site
                                <span v-if="modulesHasError" class="ml-1 inline-block h-1.5 w-1.5 rounded-full bg-red-500" aria-label="Erreur" />
                            </Tab>
                        </TabList>
                        <TabPanels class="px-0!">
                            <TabPanel value="general" class="space-y-8">
                                <section>
                                    <h3 class="font-semibold text-gray-800">Logo</h3>
                                    <div class="mt-4">
                                        <input
                                            id="logo"
                                            type="file"
                                            accept="image/*"
                                            class="block w-full text-sm"
                                            @change="onLogoSelected"
                                        />
                                        <InputError :message="form.errors.logo" />

                                        <img
                                            v-if="logoUrl"
                                            :src="logoUrl"
                                            alt="Logo actuel"
                                            class="mt-3 h-16 w-auto"
                                        />
                                    </div>
                                </section>

                                <section>
                                    <h3 class="font-semibold text-gray-800">Réseaux sociaux</h3>
                                    <div class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-2">
                                        <div>
                                            <InputLabel for="social_facebook" value="Facebook" />
                                            <InputText id="social_facebook" v-model="form.social_facebook" class="mt-1 w-full" />
                                            <InputError :message="form.errors.social_facebook" />
                                        </div>
                                        <div>
                                            <InputLabel for="social_instagram" value="Instagram" />
                                            <InputText id="social_instagram" v-model="form.social_instagram" class="mt-1 w-full" />
                                            <InputError :message="form.errors.social_instagram" />
                                        </div>
                                        <div>
                                            <InputLabel for="social_youtube" value="YouTube" />
                                            <InputText id="social_youtube" v-model="form.social_youtube" class="mt-1 w-full" />
                                            <InputError :message="form.errors.social_youtube" />
                                        </div>
                                        <div>
                                            <InputLabel for="social_tiktok" value="TikTok" />
                                            <InputText id="social_tiktok" v-model="form.social_tiktok" class="mt-1 w-full" />
                                            <InputError :message="form.errors.social_tiktok" />
                                        </div>
                                    </div>
                                </section>

                                <section>
                                    <h3 class="font-semibold text-gray-800">Coordonnées</h3>
                                    <div class="mt-4 space-y-4">
                                        <div>
                                            <InputLabel for="address" value="Adresse" />
                                            <InputText id="address" v-model="form.address" class="mt-1 w-full" />
                                            <InputError :message="form.errors.address" />
                                        </div>
                                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                            <div>
                                                <InputLabel for="phone" value="Téléphone" />
                                                <InputText id="phone" v-model="form.phone" class="mt-1 w-full" />
                                                <InputError :message="form.errors.phone" />
                                            </div>
                                            <div>
                                                <InputLabel for="email" value="E-mail" />
                                                <InputText id="email" v-model="form.email" class="mt-1 w-full" />
                                                <InputError :message="form.errors.email" />
                                            </div>
                                        </div>
                                    </div>
                                </section>

                                <section>
                                    <h3 class="font-semibold text-gray-800">Acompte et prix (CHF)</h3>
                                    <div class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-3">
                                        <div>
                                            <InputLabel for="deposit_amount" value="Montant de l'acompte" />
                                            <InputNumber id="deposit_amount" v-model="depositAmountChf" mode="currency"
                                                currency="CHF" locale="fr-CH" class="mt-1 w-full" />
                                            <InputError :message="form.errors.deposit_amount" />
                                        </div>
                                        <div>
                                            <InputLabel for="price_range_min" value="Prix minimum" />
                                            <InputNumber id="price_range_min" v-model="priceRangeMinChf" mode="currency"
                                                currency="CHF" locale="fr-CH" class="mt-1 w-full" />
                                            <InputError :message="form.errors.price_range_min" />
                                        </div>
                                        <div>
                                            <InputLabel for="price_range_max" value="Prix maximum" />
                                            <InputNumber id="price_range_max" v-model="priceRangeMaxChf" mode="currency"
                                                currency="CHF" locale="fr-CH" class="mt-1 w-full" />
                                            <InputError :message="form.errors.price_range_max" />
                                        </div>
                                    </div>
                                </section>

                                <section>
                                    <h3 class="font-semibold text-gray-800">SEO par défaut</h3>
                                    <div class="mt-4 space-y-4">
                                        <div>
                                            <InputLabel for="default_seo_title" value="Titre par défaut" />
                                            <InputText id="default_seo_title" v-model="form.default_seo_title"
                                                class="mt-1 w-full" />
                                            <InputError :message="form.errors.default_seo_title" />
                                        </div>
                                        <div>
                                            <InputLabel for="default_seo_description" value="Description par défaut" />
                                            <textarea id="default_seo_description" v-model="form.default_seo_description" rows="3"
                                                class="mt-1 w-full rounded-md border-gray-300" />
                                            <InputError :message="form.errors.default_seo_description" />
                                        </div>
                                    </div>
                                </section>
                            </TabPanel>
                            <TabPanel value="modules">
                                <section>
                                    <p class="text-sm text-gray-500 dark:text-neutral-400">
                                        Activez ou désactivez des parties du site public. Désactiver un module le masque aux visiteurs ; rien n'est supprimé dans l'administration.
                                    </p>
                                    <ul class="mt-4 divide-y divide-gray-100 dark:divide-neutral-700">
                                        <li
                                            v-for="module in modules"
                                            :key="module.key"
                                            class="flex items-start gap-4 py-3"
                                            :class="{ 'pl-8': module.parent }"
                                        >
                                            <ToggleSwitch
                                                v-model="form.features[module.key]"
                                                :input-id="module.key"
                                                :disabled="module.parent !== undefined && !form.features[module.parent]"
                                                class="mt-0.5 shrink-0"
                                            />
                                            <div>
                                                <label :for="module.key" class="font-medium text-gray-800 dark:text-white">{{ module.label }}</label>
                                                <p class="text-sm text-gray-500 dark:text-neutral-400">{{ module.help }}</p>
                                            </div>
                                        </li>
                                    </ul>
                                    <InputError :message="form.errors.features" />
                                </section>
                            </TabPanel>
                        </TabPanels>
                    </Tabs>

                    <div class="mt-6 border-t border-gray-100 pt-6 dark:border-neutral-700">
                        <PrimaryButton :disabled="form.processing">Enregistrer</PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
