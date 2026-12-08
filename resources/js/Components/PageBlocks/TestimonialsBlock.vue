<script setup lang="ts">
import SectionHeading from '@/Components/SectionHeading.vue';

defineProps<{
    data: { title: string; items: Array<{ id: number; author_name: string; quote: string; rating: number | null }> };
}>();
</script>

<template>
    <section id="temoignages" class="bg-brand-canvas border-t border-gray-200 py-16 sm:py-24">
        <div class="mx-auto max-w-4xl px-6 text-center">
            <SectionHeading :script="data.title || $t('testimonials.section_script')" center />
            <div v-if="data.items.length" class="mt-8 space-y-8 text-left">
                <blockquote v-for="testimonial in data.items" :key="testimonial.id">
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
</template>
