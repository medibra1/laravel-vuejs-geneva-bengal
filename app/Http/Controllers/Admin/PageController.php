<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageBlockType;
use App\Enums\PageMenuGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePageRequest;
use App\Http\Requests\Admin\UpdatePageRequest;
use App\Models\Color;
use App\Models\Page;
use App\Services\Pages\PageBlocks;
use App\Services\Pages\PublicPagePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PageController extends Controller
{
    public function index(): Response
    {
        $pages = Page::query()->orderBy('menu_group')->orderBy('order')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Pages/Index', [
            'pages' => $pages,
            'menuGroups' => PageMenuGroup::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Pages/Form', [
            'menuGroups' => PageMenuGroup::options(),
            'blockTypes' => PageBlockType::options(),
            'colors' => Color::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StorePageRequest $request): RedirectResponse
    {
        $page = Page::create($request->pageAttributes());
        $this->syncCover($request, $page);

        return redirect()->route('admin.pages.index')->with('success', 'Page créée.');
    }

    public function edit(Page $page): Response
    {
        return Inertia::render('Admin/Pages/Form', [
            'page' => $this->transform($page),
            'menuGroups' => PageMenuGroup::options(),
            'blockTypes' => PageBlockType::options(),
            'colors' => Color::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        $page->update($request->pageAttributes());
        $this->syncCover($request, $page);

        return redirect()->route('admin.pages.index')->with('success', 'Page mise à jour.');
    }

    /**
     * Renders the page exactly as the public site would (same component,
     * same props), but from the back-office: works for an unpublished
     * draft too, which the public route 404s on. `?locale=en` previews
     * the English version.
     */
    public function preview(Request $request, Page $page, PublicPagePresenter $presenter): Response
    {
        $locale = in_array($request->query('locale'), ['fr', 'en'], true) ? $request->query('locale') : 'fr';
        app()->setLocale($locale);
        // On a real /en/... request the localizer middleware sets this URL
        // default; the back-office route has none, so Ziggy (shared lazily,
        // after this runs) couldn't build the public layout's
        // with_locale.* links and the page would crash client-side.
        URL::defaults(['locale' => $locale]);

        return Inertia::render('Public/Page', [
            ...$presenter->present($page, $request),
            // Overrides the shared `locale` prop (computed before this
            // controller ran) so the layout's vue-i18n strings match the
            // previewed language.
            'locale' => $locale,
            'preview' => [
                'is_published' => $page->is_published,
                'edit_url' => route('admin.pages.edit', $page),
            ],
        ]);
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', 'Page supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function transform(Page $page): array
    {
        return [
            'id' => $page->id,
            'slug' => $page->slug,
            'menu_group' => $page->menu_group,
            'order' => $page->order,
            'title' => $page->getTranslations('title'),
            'intro' => $page->getTranslations('intro'),
            'blocks' => $page->blocks ?? [],
            'block_media' => $this->blockMedia($page),
            'meta_title' => $page->getTranslations('meta_title'),
            'meta_description' => $page->getTranslations('meta_description'),
            'is_published' => $page->is_published,
            'cover_url' => $page->getFirstMediaUrl('cover', 'md') ?: ($page->getFirstMediaUrl('cover') ?: null),
        ];
    }

    /**
     * Thumbnail URL of every image referenced by the page's image/gallery
     * blocks, keyed by media id — blocks only store ids, the form needs
     * something to show.
     *
     * @return array<int, string>
     */
    private function blockMedia(Page $page): array
    {
        return Media::query()->whereIn('id', PageBlocks::mediaIds($page->blocks))->get()
            ->mapWithKeys(fn (Media $media) => [
                $media->id => $media->hasGeneratedConversion('sm') ? $media->getUrl('sm') : $media->getUrl(),
            ])
            ->all();
    }

    /**
     * A new file replaces the cover (singleFile collection); remove_cover
     * without a file clears it.
     */
    private function syncCover(StorePageRequest $request, Page $page): void
    {
        if ($request->hasFile('cover')) {
            $page->addMedia($request->file('cover'))->toMediaCollection('cover');
        } elseif ($request->boolean('remove_cover')) {
            $page->clearMediaCollection('cover');
        }
    }
}
