<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\PostResource;
use Celios\Core\Models\CmsSlug;
use Celios\Core\Models\Media;
use Celios\Core\Models\Post;
use Celios\Core\Services\Seo\SeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    /**
     * List published posts with search, category filtering, and pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $locale = app()->getLocale();
        $rawSearch = $request->input('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : null;
        $rawCategory = $request->input('category');
        $categorySlug = is_string($rawCategory) ? trim($rawCategory) : null;
        $perPage = min(max($request->integer('per_page', 10), 1), 50);

        $query = Post::query()
            ->published()
            ->with(['category', 'author', 'featuredImage'])
            ->when($search !== null && $search !== '', function ($q) use ($search, $locale) {
                $q->where(function ($sub) use ($search, $locale) {
                    $sub->where("title->{$locale}", 'like', "%{$search}%")
                        ->orWhere("excerpt->{$locale}", 'like', "%{$search}%")
                        ->orWhere("body->{$locale}", 'like', "%{$search}%");
                });
            })
            ->when($categorySlug !== null && $categorySlug !== '', function ($q) use ($categorySlug, $locale) {
                $q->whereHas('category', function ($sub) use ($categorySlug, $locale) {
                    $sub->where("slug->{$locale}", $categorySlug);
                });
            })
            ->orderByRaw('COALESCE(published_at, created_at) DESC');

        $posts = $query->paginate($perPage)->withQueryString();

        return PostResource::collection($posts);
    }

    /**
     * Show single post by slug or ID.
     */
    public function show(string $slugOrId): PostResource
    {
        $locale = app()->getLocale();
        $defaultLocale = config('locales.default', 'sr');

        $indexed = CmsSlug::resolveModelId(Post::class, $slugOrId, $locale, [$defaultLocale]);
        $post = $indexed !== null
            ? Post::query()->published()->with(['category', 'author', 'featuredImage'])->whereKey($indexed['id'])->first()
            : null;

        if (! $post) {
            $post = Post::query()
                ->published()
                ->with(['category', 'author', 'featuredImage'])
                ->where(function ($query) use ($slugOrId, $locale, $defaultLocale) {
                    $query->where("slug->{$locale}", $slugOrId)
                        ->orWhere("slug->{$defaultLocale}", $slugOrId);

                    if (ctype_digit($slugOrId)) {
                        $query->orWhere('id', (int) $slugOrId);
                    }
                })
                ->firstOrFail();
        }

        // Increment views count silently
        $post->increment('views_count');

        return new PostResource($post);
    }

    /**
     * List all posts including drafts (Admin).
     */
    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Post::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        $posts = Post::query()
            ->with(['category', 'author', 'featuredImage'])
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return PostResource::collection($posts);
    }

    /**
     * Show any post including drafts (Admin).
     */
    public function adminShow(Post $post): PostResource
    {
        $this->authorize('view', $post);

        return new PostResource($post->load(['category', 'author', 'featuredImage']));
    }

    /**
     * Create a new blog post (Admin).
     */
    public function store(Request $request): PostResource
    {
        $this->authorize('create', Post::class);

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'author_id' => ['nullable', 'integer', 'exists:users,id'],
            'featured_image_id' => ['nullable', 'string', Rule::exists((new Media)->getTable(), 'id')],
            'title' => ['required', 'array'],
            'slug' => ['required', 'array'],
            'excerpt' => ['nullable', 'array'],
            'body' => ['required', 'array'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            ...SeoService::validationRules(),
        ]);

        $validated['author_id'] = $validated['author_id'] ?? $request->user()?->id;

        $post = Post::create($validated);

        return new PostResource($post->load(['category', 'author', 'featuredImage']));
    }

    /**
     * Update an existing blog post (Admin).
     */
    public function update(Request $request, Post $post): PostResource
    {
        $this->authorize('update', $post);

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'author_id' => ['nullable', 'integer', 'exists:users,id'],
            'featured_image_id' => ['nullable', 'string', Rule::exists((new Media)->getTable(), 'id')],
            'title' => ['sometimes', 'required', 'array'],
            'slug' => ['sometimes', 'required', 'array'],
            'excerpt' => ['nullable', 'array'],
            'body' => ['sometimes', 'required', 'array'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            ...SeoService::validationRules(),
        ]);

        if (array_key_exists('seo', $validated) && is_array($validated['seo'])) {
            $validated['seo'] = $post->mergeSeoData($validated['seo']);
        }

        $post->update($validated);

        return new PostResource($post->load(['category', 'author', 'featuredImage']));
    }

    /**
     * Delete a blog post (Admin).
     */
    public function destroy(Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        return response()->json([
            'message' => 'Post deleted successfully.',
        ]);
    }
}
