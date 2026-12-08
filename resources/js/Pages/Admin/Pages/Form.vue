<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import LocaleTabs from '@/Components/LocaleTabs.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import PageBlocksEditor from '@/Components/Admin/PageBlocks/PageBlocksEditor.vue';
import { normalizeBlock } from '@/Components/Admin/PageBlocks/blockDefaults';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import ToggleSwitch from 'primevue/toggleswitch';
import type { CmsPage, EditablePageBlock, PageBlockTypeOption, PageMenuGroupOption } from '@/types/models';

const props = defineProps<{
    page?: CmsPage & { id: number };
    menuGroups: PageMenuGroupOption[];
    blockTypes: PageBlockTypeOption[];
    colors: Array<{ id: number; name: string }>;
}>();

// "No group" first: a page outside every dropdown is still reachable by
// URL (legal notice, landing page…). The group list itself is fixed in
// code — see App\Enums\PageMenuGroup.
const menuGroupOptions = [{ value: null, label: 'Aucun (hors menu)' }, ...props.menuGroups];

const form = useForm({
    menu_group: props.page?.menu_group ?? null,
    order: props.page?.order ?? 0,
    title: {
        fr: props.page?.title.fr ?? '',
        en: props.page?.title.en ?? '',
    },
    intro: {
        fr: props.page?.intro?.fr ?? '',
        en: props.page?.intro?.en ?? '',
    },
    blocks: (props.page?.blocks ?? []).map(normalizeBlock) as EditablePageBlock[],
    meta_title: {
        fr: props.page?.meta_title?.fr ?? '',
        en: props.page?.meta_title?.en ?? '',
    },
    meta_description: {
        fr: props.page?.meta_description?.fr ?? '',
        en: props.page?.meta_description?.en ?? '',
    },
    is_published: props.page?.is_published ?? false,
    cover: null as File | null,
    remove_cover: false,
});

// Local preview of a freshly picked file, before it's uploaded.
const pickedCoverUrl = ref<string | null>(null);

const coverPreviewUrl = computed(() => {
    if (pickedCoverUrl.value) return pickedCoverUrl.value;
    if (form.remove_cover) return null;

    return props.page?.cover_url ?? null;
});

function onCoverSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    input.value = '';

    form.cover = file;
    form.remove_cover = false;
    setPickedCoverUrl(file ? URL.createObjectURL(file) : null);
}

function removeCover(): void {
    form.cover = null;
    form.remove_cover = true;
    setPickedCoverUrl(null);
}

function setPickedCoverUrl(url: string | null): void {
    if (pickedCoverUrl.value) URL.revokeObjectURL(pickedCoverUrl.value);
    pickedCoverUrl.value = url;
}

onBeforeUnmount(() => setPickedCoverUrl(null));

// forceFormData (+ _method spoofing on update): a real PUT can't carry a
// file upload — same pattern as Admin/Settings/Edit.vue.
function submit(): void {
    if (props.page) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('admin.pages.update', props.page.id), {
            forceFormData: true,
        });
    } else {
        form.post(route('admin.pages.store'), { forceFormData: true });
    }
}
</script>

<template>
    <Head :title="page ? `Modifier ${page.title.fr}` : 'Nouvelle page'" />

    <AdminLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-white">
                {{ page ? `Modifier ${page.title.fr}` : 'Nouvelle page' }}
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
                <form class="space-y-6 bg-white dark:bg-neutral-800 p-6 shadow-sm sm:rounded-lg" @submit.prevent="submit">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <InputLabel for="menu_group" value="Menu" />
                            <Select
                                v-model="form.menu_group"
                                input-id="menu_group"
                                :options="menuGroupOptions"
                                option-label="label"
                                option-value="value"
                                class="mt-1 w-full"
                            />
                            <p class="mt-1 text-xs text-gray-500">
                                Menu déroulant du site dans lequel la page apparaît. Sans menu, la page reste accessible par son lien.
                            </p>
                            <InputError :message="form.errors.menu_group" />
                        </div>

                        <div>
                            <InputLabel for="order" value="Ordre" />
                            <InputNumber id="order" v-model="form.order" class="mt-1 w-full" />
                            <InputError :message="form.errors.order" />
                        </div>
                    </div>

                    <div>
                        <InputLabel value="Titre" />
                        <LocaleTabs
                            class="mt-1"
                            :fr-has-error="!!form.errors['title.fr']"
                            :en-has-error="!!form.errors['title.en']"
                        >
                            <template #fr>
                                <InputText v-model="form.title.fr" class="w-full" />
                                <InputError :message="form.errors['title.fr']" />
                            </template>
                            <template #en>
                                <InputText v-model="form.title.en" class="w-full" />
                                <InputError :message="form.errors['title.en']" />
                            </template>
                        </LocaleTabs>
                    </div>

                    <div>
                        <InputLabel value="Chapô (introduction)" />
                        <LocaleTabs
                            class="mt-1"
                            :fr-has-error="!!form.errors['intro.fr']"
                            :en-has-error="!!form.errors['intro.en']"
                        >
                            <template #fr>
                                <textarea v-model="form.intro.fr" rows="3" maxlength="500" class="w-full rounded-md border-gray-300" />
                                <InputError :message="form.errors['intro.fr']" />
                            </template>
                            <template #en>
                                <textarea v-model="form.intro.en" rows="3" maxlength="500" class="w-full rounded-md border-gray-300" />
                                <InputError :message="form.errors['intro.en']" />
                            </template>
                        </LocaleTabs>
                        <p class="mt-1 text-xs text-gray-500">
                            Court texte d'accroche affiché en grand sous le titre. Facultatif.
                        </p>
                    </div>

                    <div>
                        <InputLabel for="cover" value="Image de couverture" />
                        <input id="cover" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm" @change="onCoverSelected" />
                        <p class="mt-1 text-xs text-gray-500">
                            Affichée en bandeau en haut de la page et lors des partages sur les réseaux sociaux. Format paysage conseillé (5 Mo max).
                        </p>
                        <InputError :message="form.errors.cover" />
                        <div v-if="coverPreviewUrl" class="mt-3 flex items-start gap-3">
                            <img :src="coverPreviewUrl" alt="Couverture" class="h-24 w-40 rounded object-cover" />
                            <Button type="button" label="Retirer" icon="pi pi-trash" severity="danger" text size="small" @click="removeCover" />
                        </div>
                    </div>

                    <div>
                        <InputLabel value="Contenu de la page" />
                        <p class="mt-1 text-xs text-gray-500">
                            La page s'affiche dans l'ordre des blocs ci-dessous, sous le titre et le chapô.
                        </p>
                        <PageBlocksEditor
                            v-model="form.blocks"
                            class="mt-3"
                            :block-types="blockTypes"
                            :colors="colors"
                            :initial-media="page?.block_media ?? {}"
                            :errors="form.errors"
                        />
                    </div>

                    <div>
                        <InputLabel value="Méta SEO" />
                        <LocaleTabs
                            class="mt-1"
                            :fr-has-error="!!form.errors['meta_title.fr'] || !!form.errors['meta_description.fr']"
                            :en-has-error="!!form.errors['meta_title.en'] || !!form.errors['meta_description.en']"
                        >
                            <template #fr>
                                <InputLabel for="meta_title_fr" value="Titre SEO" class="text-xs" />
                                <InputText id="meta_title_fr" v-model="form.meta_title.fr" class="w-full" />
                                <InputError :message="form.errors['meta_title.fr']" />
                                <InputLabel for="meta_description_fr" value="Description SEO" class="mt-3 text-xs" />
                                <textarea id="meta_description_fr" v-model="form.meta_description.fr" rows="3" class="w-full rounded-md border-gray-300" />
                                <InputError :message="form.errors['meta_description.fr']" />
                            </template>
                            <template #en>
                                <InputLabel for="meta_title_en" value="SEO title" class="text-xs" />
                                <InputText id="meta_title_en" v-model="form.meta_title.en" class="w-full" />
                                <InputError :message="form.errors['meta_title.en']" />
                                <InputLabel for="meta_description_en" value="SEO description" class="mt-3 text-xs" />
                                <textarea id="meta_description_en" v-model="form.meta_description.en" rows="3" class="w-full rounded-md border-gray-300" />
                                <InputError :message="form.errors['meta_description.en']" />
                            </template>
                        </LocaleTabs>
                    </div>

                    <label class="flex items-center gap-2">
                        <ToggleSwitch v-model="form.is_published" />
                        Publiée
                    </label>

                    <div class="flex items-center gap-4">
                        <PrimaryButton :disabled="form.processing">
                            {{ page ? 'Enregistrer' : 'Créer' }}
                        </PrimaryButton>
                        <Button label="Annuler" severity="secondary" text @click="$inertia.get(route('admin.pages.index'))" />
                        <template v-if="page">
                            <!-- Preview shows the last *saved* version: unsaved edits in this form aren't in it. -->
                            <a
                                :href="route('admin.pages.preview', { page: page.id, locale: 'fr' })"
                                target="_blank"
                                rel="noopener"
                                class="ml-auto text-sm text-emerald-700 hover:underline dark:text-emerald-400"
                            >
                                <i class="pi pi-eye mr-1" />Aperçu FR
                            </a>
                            <a
                                :href="route('admin.pages.preview', { page: page.id, locale: 'en' })"
                                target="_blank"
                                rel="noopener"
                                class="text-sm text-emerald-700 hover:underline dark:text-emerald-400"
                            >
                                EN
                            </a>
                        </template>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
