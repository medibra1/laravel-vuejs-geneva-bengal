<script setup lang="ts">
import NewsletterForm from '@/Components/NewsletterForm.vue';
import SectionHeading from '@/Components/SectionHeading.vue';
import { useFeatures } from '@/Composables/useFeatures';

// A newsletter block left on a page simply disappears while the newsletter
// is switched off in the Settings screen.
const features = useFeatures();
</script>

<template>
    <section v-if="features.newsletter" class="border-t border-gray-200 py-16 sm:py-24">
        <div class="mx-auto max-w-3xl px-6 text-center">
            <SectionHeading :script="$t('newsletter.section_script')" :title="$t('newsletter.section_title')" center />
            <div class="mt-6 flex justify-center">
                <NewsletterForm class="w-full max-w-md" />
            </div>
        </div>
    </section>
</template>
