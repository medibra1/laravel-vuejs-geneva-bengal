<script setup lang="ts">
import { ref } from 'vue';
import SectionHeading from '@/Components/SectionHeading.vue';

defineProps<{
    data: { title: string; items: Array<{ id: number; question: string; answer: string }> };
}>();

// Single-open accordion, same on every breakpoint — the reference site
// (genevabengals.ch/chaton-bengal-a-vendre) only does this toggle on
// mobile and shows a flat grid on desktop; ours uses it everywhere.
const openFaqId = ref<number | null>(null);

function toggleFaq(id: number): void {
    openFaqId.value = openFaqId.value === id ? null : id;
}
</script>

<template>
    <section class="border-t border-gray-200 py-16 sm:py-24">
        <div class="mx-auto flex max-w-3xl justify-center px-6">
            <div class="w-full">
                <SectionHeading v-if="data.title" :script="data.title" class="mb-10" />
                <div v-if="data.items.length" class="flex flex-col gap-4">
                    <div v-for="item in data.items" :key="item.id" class="rounded-[10px] bg-white p-4 shadow-sm">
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
</template>
