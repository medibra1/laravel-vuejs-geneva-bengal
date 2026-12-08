<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    data: { title: string; text: string; button_label: string; button_url: string | null };
}>();

/** External links open in a new tab; site paths stay in the same tab. */
const isExternal = computed(() => /^https?:\/\//i.test(props.data.button_url ?? ''));
</script>

<template>
    <div class="mx-auto max-w-4xl px-6">
        <div class="rounded-[10px] bg-white px-6 py-10 text-center shadow-sm sm:px-12">
            <h2 v-if="data.title" class="font-script text-brand-gray text-4xl sm:text-5xl">{{ data.title }}</h2>
            <p v-if="data.text" class="mx-auto mt-4 max-w-2xl text-neutral-700">{{ data.text }}</p>
            <a
                v-if="data.button_url && data.button_label"
                :href="data.button_url"
                :target="isExternal ? '_blank' : undefined"
                :rel="isExternal ? 'noopener' : undefined"
                class="btn-outline-brand mt-6"
            >
                {{ data.button_label }}
            </a>
        </div>
    </div>
</template>
