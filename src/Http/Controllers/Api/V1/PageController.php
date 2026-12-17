<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Enums\PageType;
use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\PageResource;
use Celios\Core\Http\Resources\V1\PageRevisionResource;
use Celios\Core\Models\CmsSlug;
use Celios\Core\Models\Page;
use Celios\Core\Models\PageRevision;
use Celios\Core\Services\Seo\SeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PageController extends Controller
{
    /**
     * List all visible CMS pages (Public).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $pages = Page::query()
            ->published()
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return PageResource::collection($pages);
    }

    /**
     * List all CMS pages including hidden/drafts with pagination (Admin).
     */
    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Page::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        $pages = Page::query()
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return PageResource::collection($pages);
    }

    /**
     * Get the designated Homepage directly.
     */
    public function home(): PageResource
    {
        $locale = app()->getLocale();

        $page = Page::query()
            ->published()
            ->where(function ($query) use ($locale) {
                $query->where('type', PageType::HOME->value)
                    ->orWhere("slug->{$locale}", 'home');
            })
            ->firstOrFail();

        return new PageResource($page);
    }

    /**
     * Show published page by slug (flat or nested) or ID (Public).
     */
    public function show(string $slug): PageResource
    {
        $locale = app()->getLocale();
        $defaultLocale = config('locales.default', 'sr');
        $cleanSlug = trim($slug, '/');

        $indexed = CmsSlug::resolveModelId(Page::class, $cleanSlug, $locale, [$defaultLocale]);
        $page = $indexed !== null
            ? Page::query()->published()->whereKey($indexed['id'])->first()
            : null;

        if (! $page) {
            $page = Page::query()
                ->published()
                ->where(function ($query) use ($cleanSlug, $locale, $defaultLocale) {
                    $query->where("slug->{$locale}", $cleanSlug)
                        ->orWhere("slug->{$defaultLocale}", $cleanSlug)
                        ->orWhere('type', $cleanSlug);

                    if (ctype_digit($cleanSlug)) {
                        $query->orWhere('id', (int) $cleanSlug);
                    }
                })
                ->firstOrFail();
        }

        return new PageResource($page);
    }

    /**
     * Show any page including hidden/drafts by ID (Admin).
     */
    public function adminShow(Page $page): PageResource
    {
        $this->authorize('view', $page);

        return new PageResource($page);
    }

    /**
     * Create a new CMS page (Admin).
     */
    public function store(Request $request): PageResource
    {
        $this->authorize('create', Page::class);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('pages', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'array'],
            'slug' => ['required', 'array'],
            'type' => ['nullable', 'string', Rule::in(array_column(PageType::cases(), 'value'))],
            'content' => ['nullable', 'array'],
            'draft_content' => ['nullable', 'array'],
            'is_visible' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'unpublished_at' => ['nullable', 'date', 'after:published_at'],
            ...SeoService::validationRules(),
        ]);

        $this->assertUniqueSlugs(
            $validated['slug'],
            isset($validated['parent_id']) ? (int) $validated['parent_id'] : null,
        );

        try {
            $page = Page::create($validated);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'parent_id' => [$e->getMessage()],
            ]);
        }

        return new PageResource($page);
    }

    /**
     * Update an existing CMS page (Admin).
     */
    public function update(Request $request, Page $page): PageResource
    {
        $this->authorize('update', $page);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('pages', 'id')->whereNull('deleted_at'), Rule::notIn([$page->id])],
            'title' => ['sometimes', 'required', 'array'],
            'slug' => ['sometimes', 'required', 'array'],
            'type' => ['nullable', 'string', Rule::in(array_column(PageType::cases(), 'value'))],
            'content' => ['nullable', 'array'],
            'draft_content' => ['nullable', 'array'],
            'is_visible' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'unpublished_at' => ['nullable', 'date', 'after:published_at'],
            ...SeoService::validationRules(),
        ]);

        if (array_key_exists('published_at', $validated) || array_key_exists('unpublished_at', $validated)) {
            $effectivePublishedAt = array_key_exists('published_at', $validated)
                ? ($validated['published_at'] !== null ? Carbon::parse($validated['published_at']) : null)
                : $page->published_at;
            $effectiveUnpublishedAt = array_key_exists('unpublished_at', $validated)
                ? ($validated['unpublished_at'] !== null ? Carbon::parse($validated['unpublished_at']) : null)
                : $page->unpublished_at;

            if ($effectivePublishedAt !== null && $effectiveUnpublishedAt !== null && $effectiveUnpublishedAt->lte($effectivePublishedAt)) {
                $errorField = array_key_exists('unpublished_at', $validated) ? 'unpublished_at' : 'published_at';

                throw ValidationException::withMessages([
                    $errorField => [__('validation.after', ['attribute' => $errorField, 'date' => 'published_at'])],
                ]);
            }
        }

        if (array_key_exists('slug', $validated) || array_key_exists('parent_id', $validated)) {
            $effectiveParentId = array_key_exists('parent_id', $validated)
                ? ($validated['parent_id'] !== null ? (int) $validated['parent_id'] : null)
                : $page->parent_id;
            $slugsToCheck = is_array($validated['slug'] ?? null)
                ? $validated['slug']
                : ($page->getTranslations('slug') ?: []);

            $this->assertUniqueSlugs($slugsToCheck, $effectiveParentId, (int) $page->id);
        }

        if (array_key_exists('seo', $validated) && is_array($validated['seo'])) {
            $validated['seo'] = $page->mergeSeoData($validated['seo']);
        }

        try {
            $page->update($validated);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'parent_id' => [$e->getMessage()],
            ]);
        }

        return new PageResource($page);
    }

    /**
     * Delete a CMS page (Admin).
     */
    public function destroy(Page $page): JsonResponse
    {
        $this->authorize('delete', $page);

        if ($page->isSystem()) {
            return response()->json([
                'message' => 'System and legal pages cannot be deleted.',
            ], 422);
        }

        $page->delete();

        return response()->json([
            'message' => 'Page deleted successfully.',
        ]);
    }

    /**
     * Save visual builder draft blocks for a page (Admin).
     */
    public function saveDraft(Request $request, Page $page): JsonResponse
    {
        $this->authorize('update', $page);

        $validated = $request->validate([
            'blocks' => ['present', 'array'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $page->update([
            'draft_content' => $validated['blocks'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Draft saved successfully.',
            'updated_at' => $page->fresh()->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * Publish draft content to live page and create revision snapshot (Admin).
     */
    public function publish(Request $request, Page $page): JsonResponse
    {
        $this->authorize('update', $page);

        $validated = $request->validate([
            'blocks' => ['nullable', 'array'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if (isset($validated['blocks'])) {
            $page->draft_content = $validated['blocks'];
            $page->save();
        }

        $published = $page->publish(
            userId: $request->user()?->id,
            note: $validated['note'] ?? 'Published via API'
        );

        return response()->json([
            'success' => $published,
            'message' => $published ? 'Page successfully published.' : 'No draft content to publish.',
            'page' => new PageResource($page->fresh()),
        ]);
    }

    /**
     * List revision history for a page (Admin).
     */
    public function revisions(Page $page): AnonymousResourceCollection
    {
        $this->authorize('view', $page);

        $revisions = $page->revisions()->with('user')->get();

        return PageRevisionResource::collection($revisions);
    }

    /**
     * Restore a specific page revision into draft_content (Admin).
     */
    public function restoreRevision(Page $page, PageRevision $revision): JsonResponse
    {
        $this->authorize('update', $page);
        abort_unless($revision->page_id === $page->id, 404);

        $page->restoreRevision($revision);

        return response()->json([
            'message' => 'Revision restored to draft successfully.',
            'page' => new PageResource($page->fresh()),
        ]);
    }

    /**
     * Ensure localized slugs are unique among sibling pages sharing the same parent.
     *
     * @param  array<string, mixed>  $slugs
     */
    protected function assertUniqueSlugs(array $slugs, ?int $parentId, ?int $ignorePageId = null): void
    {
        foreach ($slugs as $locale => $slug) {
            if (! is_string($slug) || trim($slug) === '') {
                continue;
            }

            $cleanSlug = ltrim(trim($slug), '/');
            $exists = Page::query()
                ->where("slug->{$locale}", $cleanSlug)
                ->when(
                    $parentId === null,
                    fn ($q) => $q->whereNull('parent_id'),
                    fn ($q) => $q->where('parent_id', $parentId),
                )
                ->when($ignorePageId !== null, fn ($q) => $q->where('id', '!=', $ignorePageId))
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    "slug.{$locale}" => [__('validation.unique', ['attribute' => "slug.{$locale}"])],
                ]);
            }
        }
    }
}
