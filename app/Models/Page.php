<?php

namespace App\Models;

use App\Enums\PageBlockType;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * @property list<array{id: string, type: string, data: array<string, mixed>}>|null $blocks
 */
#[Fillable([
    'slug', 'menu_group', 'order', 'title', 'intro', 'blocks',
    'meta_title', 'meta_description', 'is_published',
])]
class Page extends Model implements HasMedia
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasSlug, HasTranslations, InteractsWithMedia, LogsActivity;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['title', 'intro', 'meta_title', 'meta_description'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pages')
            // blocks/meta_* excluded — rich-text JSON, too verbose for a
            // diff an admin would actually read; slug/order/is_published
            // are the fields worth auditing here.
            ->logOnly(['slug', 'menu_group', 'order', 'is_published'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            // Ordered list of typed blocks, translatable texts inside each
            // block as {fr, en} — see App\Services\Pages\PageBlocks.
            'blocks' => 'array',
        ];
    }

    /**
     * Optional cover image: shown as the page's banner and reused as its
     * og:image for social shares. Single file — uploading a new one
     * replaces the old.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    /**
     * Same sizes as Cat/Gallery so the banner can use the same srcset
     * logic as PageBanner.vue's hero slides. nonQueued() first for the
     * reasons documented on Gallery::registerMediaConversions().
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (['sm' => 480, 'md' => 800, 'lg' => 1400] as $name => $width) {
            $this->addMediaConversion($name)
                ->nonQueued()
                ->width($width)
                ->format('webp')
                ->quality(80);
        }
    }

    /**
     * Cover URLs in the shape PageBanner.vue expects for a slide, or null.
     *
     * @return array{image_url: string, image_sm_url: string|null, image_md_url: string|null, image_lg_url: string|null}|null
     */
    public function coverImage(): ?array
    {
        $url = $this->getFirstMediaUrl('cover');

        if ($url === '') {
            return null;
        }

        return [
            'image_url' => $url,
            'image_sm_url' => $this->getFirstMediaUrl('cover', 'sm') ?: null,
            'image_md_url' => $this->getFirstMediaUrl('cover', 'md') ?: null,
            'image_lg_url' => $this->getFirstMediaUrl('cover', 'lg') ?: null,
        ];
    }

    /**
     * Whether the page contains at least one block of the given type —
     * the presenter only loads FAQ items, testimonials, etc. when a block
     * actually needs them.
     */
    public function hasBlock(PageBlockType $type): bool
    {
        return collect($this->blocks ?? [])->contains(fn (array $block) => $block['type'] === $type->value);
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn (self $page) => $page->getTranslation('title', 'fr'))
            ->saveSlugsTo('slug');
    }
}
