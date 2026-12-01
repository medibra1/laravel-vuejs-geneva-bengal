<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

/**
 * Landing page of the double opt-in link (Public\NewsletterController::confirm()).
 * "invalid" covers an expired, tampered or unknown link alike.
 */
defineProps<{
    status: 'confirmed' | 'invalid';
}>();
</script>

<template>
    <Head :title="$t('newsletterConfirmed.meta_title')">
        <meta head-key="robots" name="robots" content="noindex" />
    </Head>

    <PublicLayout>
        <section class="mx-auto max-w-2xl px-6 py-24 text-center">
            <template v-if="status === 'confirmed'">
                <i class="pi pi-check-circle text-5xl text-emerald-600" />
                <h1 class="mt-6 text-2xl font-semibold text-neutral-900">{{ $t('newsletterConfirmed.confirmed_heading') }}</h1>
                <p class="mt-4 text-neutral-600">{{ $t('newsletterConfirmed.confirmed_body') }}</p>
            </template>

            <template v-else>
                <i class="pi pi-times-circle text-5xl text-neutral-400" />
                <h1 class="mt-6 text-2xl font-semibold text-neutral-900">{{ $t('newsletterConfirmed.invalid_heading') }}</h1>
                <p class="mt-4 text-neutral-600">{{ $t('newsletterConfirmed.invalid_body') }}</p>
            </template>

            <Link :href="route('home')" class="mt-8 inline-flex items-center gap-2 text-emerald-700 hover:text-emerald-800">
                <i class="pi pi-arrow-left" />
                {{ $t('newsletterConfirmed.back_link') }}
            </Link>
        </section>
    </PublicLayout>
</template>
