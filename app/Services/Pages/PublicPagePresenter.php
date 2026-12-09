<?php

namespace App\Services\Pages;

use App\Enums\PageBlockType;
use App\Http\Resources\CatResource;
use App\Models\Cat;
use App\Models\Color;
use App\Models\FaqItem;
use App\Models\Page;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Builds the Inertia props of Public/Page.vue for one CMS page.
 *
 * Shared by the public route (Public\PageController) and the back-office
 * preview (Admin\PageController::preview), so an admin previewing a draft
 * sees exactly what visitors will get once it's published.
 *
 * Blocks are resolved server-side into exactly what each public block
 * component renders: texts in the current locale, media ids turned into
 * responsive URLs, and the records a block lists (kittens, FAQ,
 * testimonials) loaded only when the page actually contains that block.
 * Callers set the app locale before calling this.
 */
class PublicPagePresenter
{
    /** Loaded lazily, at most once per request, if a block needs them. */
    private ?array $faqItems = null;

    private ?array $testimonials = null;

    /**
     * @return array<string, mixed>
     */
    public function present(Page $page, Request $request): array
    {
        $blocks = $page->blocks ?? [];
        $media = $this->loadMedia($blocks);

        $props = [
            'page' => [
                'slug' => $page->slug,
                'title' => $page->title,
                'intro' => $page->intro,
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
                'cover' => $page->coverImage(),
            ],
            'blocks' => array_values(array_filter(array_map(
                fn (array $block) => $this->resolveBlock($block, $media),
                $blocks,
            ))),
            'siblings' => $this->siblings($page),
        ];

        if ($page->hasBlock(PageBlockType::ContactForm)) {
            // "Adopte moi" on a cat's page links to /contact?chaton={slug}
            // to preselect it in the form.
            $props['prefilledCat'] = $request->filled('chaton')
                ? Cat::query()->where('slug', $request->query('chaton'))->first(['id', 'name'])
                : null;

            // "Join the waiting list" (empty kittens list, possibly filtered
            // by color) links to /contact?raison=liste-attente[&couleur={slug}]
            // to preselect that reason and mention the color in the message.
            $props['prefilledWaitingList'] = $request->query('raison') === 'liste-attente'
                ? ['color' => $request->filled('couleur') ? Color::query()->where('slug', $request->query('couleur'))->value('name') : null]
                : null;
        }

        return $props;
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<int, Media>  $media
     * @return array{id: string, type: string, data: array<string, mixed>}|null
     */
    private function resolveBlock(array $block, array $media): ?array
    {
        $type = PageBlockType::tryFrom((string) ($block['type'] ?? ''));

        if ($type === null) {
            return null;
        }

        $data = $block['data'] ?? [];
        $text = fn (string $field): string => $this->localized($data[$field] ?? null);

        $resolved = match ($type) {
            PageBlockType::RichText => ['html' => $text('html')],
            PageBlockType::ImageText => [
                'title' => $text('title'),
                'html' => $text('html'),
                'image' => $this->image($media[$data['media_id'] ?? 0] ?? null),
                'image_position' => ($data['image_position'] ?? 'left') === 'right' ? 'right' : 'left',
            ],
            PageBlockType::Gallery => [
                'title' => $text('title'),
                'images' => array_values(array_filter(array_map(
                    fn ($id) => $this->image($media[$id] ?? null),
                    $data['media_ids'] ?? [],
                ))),
            ],
            PageBlockType::CallToAction => [
                'title' => $text('title'),
                'text' => $text('text'),
                'button_label' => $text('button_label'),
                'button_url' => $text('button_url') ?: null,
            ],
            PageBlockType::Cats => $this->catsData($data, $text('title')),
            PageBlockType::Faq => ['title' => $text('title'), 'items' => $this->faqItems()],
            PageBlockType::Testimonials => ['title' => $text('title'), 'items' => $this->testimonials()],
            PageBlockType::ContactForm, PageBlockType::Newsletter => [],
        };

        return ['id' => (string) ($block['id'] ?? ''), 'type' => $type->value, 'data' => $resolved];
    }

    /**
     * Current-locale value of a {fr, en} field, falling back to French
     * when the English text hasn't been written yet — same fallback the
     * site uses for its other translatable content.
     */
    private function localized(mixed $value): string
    {
        if (! is_array($value)) {
            return '';
        }

        $current = (string) ($value[app()->getLocale()] ?? '');

        return $current !== '' ? $current : (string) ($value['fr'] ?? '');
    }

    /**
     * Every media row referenced by the page's image/gallery blocks, in
     * one query, keyed by id.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, Media>
     */
    private function loadMedia(array $blocks): array
    {
        $ids = PageBlocks::mediaIds($blocks);

        if ($ids === []) {
            return [];
        }

        return Media::query()->whereIn('id', $ids)->get()->keyBy('id')->all();
    }

    /**
     * @return array{url: string, sm_url: string|null, md_url: string|null, lg_url: string|null}|null
     */
    private function image(?Media $media): ?array
    {
        if ($media === null) {
            return null;
        }

        // Uploads made before EditorUpload had conversions only have the
        // original file — fall back to it rather than to a missing webp.
        $conversion = fn (string $name) => $media->hasGeneratedConversion($name) ? $media->getUrl($name) : null;

        return [
            'url' => $media->getUrl(),
            'sm_url' => $conversion('sm'),
            'md_url' => $conversion('md'),
            'lg_url' => $conversion('lg'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function catsData(array $data, string $title): array
    {
        $colorId = isset($data['color_id']) ? (int) $data['color_id'] : null;
        $color = $colorId ? Color::query()->find($colorId, ['id', 'name', 'slug']) : null;
        $cats = Cat::availableKittens($color?->id)->take((int) ($data['limit'] ?? 4))->values();

        return [
            'title' => $title,
            'cats' => CatResource::collection($cats)->resolve(),
            'color' => $color ? ['name' => $color->name, 'slug' => $color->slug] : null,
        ];
    }

    /**
     * faq_items has no is_published flag — every row is public. Mapped to
     * plain arrays: property access resolves the current locale, raw
     * toArray() would leak the full {fr, en} object.
     *
     * @return list<array{id: int, question: string, answer: string}>
     */
    private function faqItems(): array
    {
        return $this->faqItems ??= FaqItem::query()
            ->orderBy('order')
            ->get(['id', 'question', 'answer'])
            ->map(fn (FaqItem $item) => [
                'id' => $item->id,
                'question' => $item->question,
                'answer' => $item->answer,
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, author_name: string, quote: string, rating: int|null}>
     */
    private function testimonials(): array
    {
        return $this->testimonials ??= Testimonial::query()
            ->where('is_published', true)
            ->orderBy('order')
            ->get(['id', 'author_name', 'quote', 'rating'])
            ->map(fn (Testimonial $testimonial) => [
                'id' => $testimonial->id,
                'author_name' => $testimonial->author_name,
                'quote' => $testimonial->quote,
                'rating' => $testimonial->rating,
            ])
            ->all();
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
