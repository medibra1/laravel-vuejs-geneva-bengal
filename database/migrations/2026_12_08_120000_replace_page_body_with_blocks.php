<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * pages.body (one translatable HTML field) becomes pages.blocks (an ordered
 * list of typed blocks — see App\Services\Pages\PageBlocks).
 *
 * No content is lost: each page's body becomes its first "rich_text"
 * block. The three pages whose extra sections used to be hardcoded by slug
 * in the public controller get those sections as real blocks instead, so
 * they render exactly as before and the admin can now move or remove them.
 *
 * Written against the query builder with literal block arrays, not the
 * Page model / PageBlocks helpers: a migration must keep working even if
 * those classes change later.
 */
return new class extends Migration
{
    /** Sections that used to be hardcoded per slug in Public\PageController. */
    private const LEGACY_SECTIONS = [
        'a-propos' => ['testimonials', 'newsletter'],
        'contact' => ['contact_form'],
        'faq' => ['faq'],
    ];

    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->json('blocks')->nullable()->after('intro');
        });

        DB::table('pages')->orderBy('id')->each(function (object $page) {
            $body = json_decode((string) $page->body, true);
            $body = is_array($body) ? $body : [];
            $blocks = [];

            if (trim(($body['fr'] ?? '').($body['en'] ?? '')) !== '') {
                $blocks[] = $this->block('rich_text', [
                    'html' => ['fr' => (string) ($body['fr'] ?? ''), 'en' => (string) ($body['en'] ?? '')],
                ]);
            }

            foreach (self::LEGACY_SECTIONS[$page->slug] ?? [] as $type) {
                $blocks[] = $this->block($type, $type === 'contact_form' || $type === 'newsletter'
                    ? []
                    : ['title' => ['fr' => '', 'en' => '']]);
            }

            DB::table('pages')->where('id', $page->id)->update(['blocks' => json_encode($blocks)]);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('body');
        });
    }

    /**
     * Rebuilds body from the text blocks only — anything else (images,
     * galleries, call-to-actions…) has no equivalent in a single HTML field.
     */
    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->json('body')->nullable()->after('intro');
        });

        DB::table('pages')->orderBy('id')->each(function (object $page) {
            $blocks = json_decode((string) $page->blocks, true);
            $body = ['fr' => '', 'en' => ''];

            foreach (is_array($blocks) ? $blocks : [] as $block) {
                if (($block['type'] ?? null) === 'rich_text') {
                    $body['fr'] .= $block['data']['html']['fr'] ?? '';
                    $body['en'] .= $block['data']['html']['en'] ?? '';
                }
            }

            DB::table('pages')->where('id', $page->id)->update(['body' => json_encode($body)]);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('blocks');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function block(string $type, array $data): array
    {
        return ['id' => (string) Str::uuid(), 'type' => $type, 'data' => $data];
    }
};
