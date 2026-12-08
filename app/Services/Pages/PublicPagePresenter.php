<?php

namespace App\Services\Pages;

use App\Models\Cat;
use App\Models\FaqItem;
use App\Models\Page;
use App\Models\Testimonial;
use Illuminate\Http\Request;

/**
 * Builds the Inertia props of Public/Page.vue for one CMS page.
 *
 * Shared by the public route (Public\PageController) and the back-office
 * preview (Admin\PageController::preview), so an admin previewing a draft
 * sees exactly what visitors will get once it's published.
 *
 * Translatable attributes are read through property access, which resolves
 * the current app locale — callers set the locale before calling this.
 */
class PublicPagePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(Page $page, Request $request): array
    {
        $props = [
            'page' => [
                'slug' => $page->slug,
                'title' => $page->title,
                'intro' => $page->intro,
                'body' => $page->body,
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
                'cover' => $page->coverImage(),
            ],
            'siblings' => $this->siblings($page),
        ];

        if ($page->slug === 'a-propos') {
            // Mapped to a plain array rather than passed as a raw Eloquent
            // collection: spatie/laravel-translatable serializes `quote`
            // (translatable) as the full {fr: ..., en: ...} object on
            // toArray()/JSON serialization, not the current-locale string.
            $props['testimonials'] = Testimonial::query()
                ->where('is_published', true)
                ->orderBy('order')
                ->get(['id', 'author_name', 'quote', 'rating'])
                ->map(fn (Testimonial $testimonial) => [
                    'id' => $testimonial->id,
                    'author_name' => $testimonial->author_name,
                    'quote' => $testimonial->quote,
                    'rating' => $testimonial->rating,
                ]);
        }

        if ($page->slug === 'contact') {
            // address/socialLinks come from HandleInertiaRequests' global
            // share (Page.vue reads them off usePage() directly).

            // "Adopte moi" on a cat's page links to /contact?chaton={slug}
            // to preselect it in the form.
            $props['prefilledCat'] = $request->filled('chaton')
                ? Cat::query()->where('slug', $request->query('chaton'))->first(['id', 'name'])
                : null;
        }

        if ($page->slug === 'faq') {
            // faq_items has no is_published flag — every row is public.
            // Same map-to-plain-array reasoning as testimonials above.
            $props['faqItems'] = FaqItem::query()
                ->orderBy('order')
                ->get(['id', 'question', 'answer'])
                ->map(fn (FaqItem $item) => [
                    'id' => $item->id,
                    'question' => $item->question,
                    'answer' => $item->answer,
                ]);
        }

        return $props;
    }

    /**
     * Published pages of the same menu group, in menu order — rendered as
     * an "in this section" list plus previous/next links under the body.
     * Empty for a page outside any menu (a-propos, contact…).
     *
     * @return array<int, array{slug: string, title: string}>
     */
    private function siblings(Page $page): array
    {
        if ($page->menu_group === null) {
            return [];
        }

        return Page::query()
            ->where('menu_group', $page->menu_group)
            ->where('is_published', true)
            ->orderBy('order')
            ->get(['id', 'slug', 'title'])
            ->map(fn (Page $sibling) => [
                'slug' => $sibling->slug,
                'title' => $sibling->title,
            ])
            ->all();
    }
}
