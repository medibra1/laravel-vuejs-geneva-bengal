<script setup lang="ts">
/**
 * Renders admin-authored HTML (RichTextEditor.vue output), already
 * sanitized server-side by the 'cms' purifier profile — see
 * App\Services\Pages\PageBlocks::normalize(). Used by every block that
 * holds rich text, so headings/lists/callouts/buttons/videos look the same
 * wherever they appear.
 */
defineProps<{ html: string }>();
</script>

<template>
    <div class="cms-content max-w-none text-neutral-700" v-html="html" />
</template>

<style scoped>
/* Styles for the CMS body HTML (RichTextEditor.vue output, sanitized by
   the 'cms' purifier profile). :deep() because v-html content isn't
   compiled with this component's scope id. */
.cms-content :deep(h2) {
    margin-top: 2rem;
    font-family: var(--font-heading);
    font-size: 1.5rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.025em;
    color: var(--color-brand-gray);
}
.cms-content :deep(h3) {
    margin-top: 1.5rem;
    font-size: 1.125rem;
    font-weight: 600;
}
.cms-content :deep(p) {
    margin-top: 1rem;
    line-height: 1.75;
}
.cms-content > :deep(:first-child) {
    margin-top: 0;
}
.cms-content :deep(ul) {
    margin-top: 0.5rem;
    list-style: disc;
    padding-left: 1.5rem;
}
.cms-content :deep(ol) {
    margin-top: 0.5rem;
    list-style: decimal;
    padding-left: 1.5rem;
}
.cms-content :deep(li) {
    margin-top: 0.25rem;
}
.cms-content :deep(a) {
    color: var(--color-brand-green-contrast);
    text-decoration: underline;
}
.cms-content :deep(img) {
    margin-top: 1rem;
    max-width: 100%;
    height: auto;
    border-radius: 0.375rem;
}
/* Blockquote doubles as the editor's "Encadré" (callout box). */
.cms-content :deep(blockquote) {
    margin-top: 1.5rem;
    border-left: 4px solid var(--color-brand-green);
    border-radius: 0 10px 10px 0;
    /* White card on the public site's gray canvas, like the FAQ items. */
    background-color: #fff;
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.05);
    padding: 1rem 1.25rem;
}
.cms-content :deep(blockquote > :first-child) {
    margin-top: 0;
}
.cms-content :deep(hr) {
    margin: 2.5rem auto;
    width: 6rem;
    border: 0;
    border-top: 2px solid var(--color-brand-green);
}
.cms-content :deep(iframe) {
    margin-top: 1.5rem;
    width: 100%;
    height: auto;
    aspect-ratio: 16 / 9;
    border: 0;
    border-radius: 10px;
}
.cms-content :deep(a.cms-button) {
    /* Same look as the site's .btn-outline-brand (resources/css/app.css),
       the one CTA style used everywhere on the public site. */
    display: inline-flex;
    align-items: center;
    margin-top: 0.5rem;
    border: 2px solid var(--color-brand-green);
    border-radius: 14px;
    padding: 0.875rem 2rem;
    font-family: var(--font-heading);
    font-size: 0.875rem;
    font-weight: 600;
    letter-spacing: 0.025em;
    text-transform: uppercase;
    text-decoration: none;
    color: var(--color-brand-gray);
    transition:
        background-color 150ms,
        color 150ms;
}
.cms-content :deep(a.cms-button:hover) {
    background-color: var(--color-brand-green);
    color: #fff;
}
</style>
