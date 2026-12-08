<script setup lang="ts">
import CmsHtml from '@/Components/CmsHtml.vue';

defineProps<{ data: { html: string } }>();
</script>

<template>
    <div v-if="data.html" class="mx-auto max-w-4xl px-6">
        <CmsHtml :html="data.html" />
    </div>
</template>
