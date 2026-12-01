<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useLegalPages } from '@/Composables/useLegalPages';

/**
 * One-line "by doing X you accept our <link>" notice under a public form.
 * Renders nothing until the target legal page is published — see
 * useLegalPages().
 */
const props = defineProps<{
    slug: string;
    /** vue-i18n key of the sentence; must contain a {link} placeholder. */
    textKey: string;
    /** vue-i18n key of the link text. */
    linkKey: string;
}>();

const { legalPageUrl } = useLegalPages();
const url = computed(() => legalPageUrl(props.slug));
</script>

<template>
    <p v-if="url" class="text-xs text-neutral-500">
        <i18n-t :keypath="textKey" scope="global">
            <template #link>
                <Link :href="url" class="underline hover:text-brand-green">{{ $t(linkKey) }}</Link>
            </template>
        </i18n-t>
    </p>
</template>
