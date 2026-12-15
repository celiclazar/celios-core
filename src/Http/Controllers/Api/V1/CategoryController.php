<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\CategoryResource;
use Celios\Core\Http\Resources\V1\PostResource;
use Celios\Core\Models\Category;
use Celios\Core\Services\Seo\SeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * List all visible categories with post counts.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->visible()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('order')
            ->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Show category details along with its published posts.
     */
    public function show(Request $request, string $slugOrId): JsonResponse
    {
        $locale = app()->getLocale();
        $perPage = min(max($request->integer('per_page', 10), 1), 50);

        $category = Category::query()
            ->visible()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->where(function ($query) use ($slugOrId, $locale) {
                $query->where("slug->{$locale}", $slugOrId)
                    ->orWhere('id', is_numeric($slugOrId) ? (int) $slugOrId : 0);
            })
            ->firstOrFail();

        $posts = $category->posts()
            ->published()
            ->with(['author', 'featuredImage'])
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'category' => new CategoryResource($category),
            'posts' => PostResource::collection($posts)->response()->getData(true),
        ]);
    }

    /**
     * List all blog categories including hidden (Admin).
     */
    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Category::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        return CategoryResource::collection(
            Category::query()->withCount('posts')->orderBy('order')->paginate($perPage)->withQueryString()
        );
    }

    /**
     * Show any blog category (Admin).
     */
    public function adminShow(Category $category): CategoryResource
    {
        $this->authorize('view', $category);

        return new CategoryResource($category->loadCount('posts'));
    }

    /**
     * Create a new blog category (Admin).
     */
    public function store(Request $request): CategoryResource
    {
        $this->authorize('create', Category::class);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['required', 'array'],
            'slug' => ['required', 'array'],
            'description' => ['nullable', 'array'],
            'order' => ['integer'],
            'is_visible' => ['boolean'],
            ...SeoService::validationRules(),
        ]);

        $category = Category::create($validated);

        return new CategoryResource($category);
    }

    /**
     * Update an existing blog category (Admin).
     */
    public function update(Request $request, Category $category): CategoryResource
    {
        $this->authorize('update', $category);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['sometimes', 'required', 'array'],
            'slug' => ['sometimes', 'required', 'array'],
            'description' => ['nullable', 'array'],
            'order' => ['integer'],
            'is_visible' => ['boolean'],
            ...SeoService::validationRules(),
        ]);

        if (array_key_exists('seo', $validated) && is_array($validated['seo'])) {
            $validated['seo'] = $category->mergeSeoData($validated['seo']);
        }

        $category->update($validated);

        return new CategoryResource($category);
    }

    /**
     * Delete a blog category (Admin).
     */
    public function destroy(Category $category): JsonResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        return response()->json([
            'message' => 'Category deleted successfully.',
        ]);
    }
}
