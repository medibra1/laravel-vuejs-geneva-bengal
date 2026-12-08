<?php

namespace App\Services\Pages;

use App\Enums\PageBlockType;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Mews\Purifier\Facades\Purifier;

/**
 * Shape, validation and sanitization of pages.blocks.
 *
 * Stored shape — one ordered list shared by both languages, with each
 * translatable text inside a block kept as {fr, en}:
 *
 *   [{"id": "uuid", "type": "rich_text", "data": {"html": {"fr": "…", "en": "…"}}}, …]
 *
 * One list rather than a spatie-translatable {fr: [...], en: [...]} column:
 * the layout of a page is the same in both languages, only its words
 * change — two independent lists would drift apart as soon as the admin
 * adds a block in one language and forgets the other.
 */
class PageBlocks
{
    public const LOCALES = ['fr', 'en'];

    /** Upper bounds so a single page stays a reasonable size. */
    public const MAX_BLOCKS = 40;

    public const MAX_GALLERY_IMAGES = 24;

    /**
     * Translatable fields per block type, and what each holds: rich HTML
     * (purified), plain text (escaped at render time by Vue), or a link
     * (per language, since a site path differs: /fr/contact vs /en/contact).
     *
     * @var array<string, array<string, 'html'|'text'|'url'>>
     */
    private const TEXT_FIELDS = [
        'rich_text' => ['html' => 'html'],
        'image_text' => ['title' => 'text', 'html' => 'html'],
        'gallery' => ['title' => 'text'],
        'cta' => ['title' => 'text', 'text' => 'text', 'button_label' => 'text', 'button_url' => 'url'],
        'cats' => ['title' => 'text'],
        'faq' => ['title' => 'text'],
        'testimonials' => ['title' => 'text'],
        'contact_form' => [],
        'newsletter' => [],
    ];

    /**
     * A single rich-text block holding the given HTML — what every page
     * body used to be before blocks existed (migration + seeders).
     *
     * @param  array{fr?: string|null, en?: string|null}  $html
     * @return array{id: string, type: string, data: array<string, mixed>}
     */
    public static function richText(array $html): array
    {
        return self::make(PageBlockType::RichText, [
            'html' => ['fr' => (string) ($html['fr'] ?? ''), 'en' => (string) ($html['en'] ?? '')],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{id: string, type: string, data: array<string, mixed>}
     */
    public static function make(PageBlockType $type, array $data = []): array
    {
        return ['id' => (string) Str::uuid(), 'type' => $type->value, 'data' => $data];
    }

    /**
     * Every media id referenced by image/gallery blocks.
     *
     * @param  array<int, array<string, mixed>>|null  $blocks
     * @return list<int>
     */
    public static function mediaIds(?array $blocks): array
    {
        $ids = [];

        foreach ($blocks ?? [] as $block) {
            $data = $block['data'] ?? [];

            if (isset($data['media_id'])) {
                $ids[] = (int) $data['media_id'];
            }

            foreach ($data['media_ids'] ?? [] as $id) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Validation rules for the submitted `blocks` input, built per index
     * from each block's declared type (each type has different fields).
     *
     * @param  mixed  $blocks  raw request input
     * @return array<string, mixed>
     */
    public static function rules(mixed $blocks): array
    {
        $rules = [
            'blocks' => ['nullable', 'array', 'max:'.self::MAX_BLOCKS],
            'blocks.*' => ['array'],
            'blocks.*.id' => ['required', 'string', 'max:64'],
            'blocks.*.type' => ['required', Rule::enum(PageBlockType::class)],
            'blocks.*.data' => ['nullable', 'array'],
        ];

        if (! is_array($blocks)) {
            return $rules;
        }

        foreach ($blocks as $index => $block) {
            $type = is_array($block) ? PageBlockType::tryFrom((string) ($block['type'] ?? '')) : null;

            if ($type === null) {
                continue;
            }

            $prefix = "blocks.{$index}.data";

            foreach (self::TEXT_FIELDS[$type->value] as $field => $kind) {
                foreach (self::LOCALES as $locale) {
                    $rules["{$prefix}.{$field}.{$locale}"] = match ($kind) {
                        'html' => ['nullable', 'string', 'max:100000'],
                        // Site path (/fr/contact) or absolute http(s) URL —
                        // never javascript:, data:, etc.
                        'url' => ['nullable', 'string', 'max:500', 'regex:#^(/|https?://)#i'],
                        'text' => ['nullable', 'string', $field === 'text' ? 'max:500' : 'max:255'],
                    };
                }
            }

            $rules += match ($type) {
                PageBlockType::ImageText => [
                    "{$prefix}.media_id" => ['nullable', 'integer', 'exists:media,id'],
                    "{$prefix}.image_position" => ['nullable', Rule::in(['left', 'right'])],
                ],
                PageBlockType::Gallery => [
                    "{$prefix}.media_ids" => ['nullable', 'array', 'max:'.self::MAX_GALLERY_IMAGES],
                    "{$prefix}.media_ids.*" => ['integer', 'exists:media,id'],
                ],
                PageBlockType::Cats => [
                    "{$prefix}.color_id" => ['nullable', 'integer', 'exists:colors,id'],
                    "{$prefix}.limit" => ['nullable', 'integer', 'min:1', 'max:12'],
                ],
                default => [],
            };
        }

        return $rules;
    }

    /**
     * Normalizes validated blocks for storage: keeps only the fields each
     * type declares (no arbitrary extra keys in the JSON), fills missing
     * locales with '', and purifies every HTML field with the 'cms'
     * profile — the editor's HTML crosses a trust boundary here.
     *
     * @param  array<int, mixed>|null  $blocks
     * @return list<array{id: string, type: string, data: array<string, mixed>}>
     */
    public static function normalize(?array $blocks): array
    {
        $normalized = [];

        foreach ($blocks ?? [] as $block) {
            $type = PageBlockType::tryFrom((string) ($block['type'] ?? ''));

            if ($type === null) {
                continue;
            }

            $input = is_array($block['data'] ?? null) ? $block['data'] : [];
            $data = [];

            foreach (self::TEXT_FIELDS[$type->value] as $field => $kind) {
                foreach (self::LOCALES as $locale) {
                    $value = (string) ($input[$field][$locale] ?? '');
                    $data[$field][$locale] = $kind === 'html' && $value !== ''
                        ? Purifier::clean($value, 'cms')
                        : $value;
                }
            }

            $data += match ($type) {
                PageBlockType::ImageText => [
                    'media_id' => isset($input['media_id']) ? (int) $input['media_id'] : null,
                    'image_position' => ($input['image_position'] ?? 'left') === 'right' ? 'right' : 'left',
                ],
                PageBlockType::Gallery => [
                    'media_ids' => array_values(array_map('intval', $input['media_ids'] ?? [])),
                ],
                PageBlockType::Cats => [
                    'color_id' => isset($input['color_id']) ? (int) $input['color_id'] : null,
                    'limit' => isset($input['limit']) ? (int) $input['limit'] : 4,
                ],
                default => [],
            };

            $normalized[] = ['id' => (string) $block['id'], 'type' => $type->value, 'data' => $data];
        }

        return $normalized;
    }
}
