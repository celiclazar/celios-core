<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\MenuItemResource;
use Celios\Core\Http\Resources\V1\MenuResource;
use Celios\Core\Models\Category;
use Celios\Core\Models\DocumentCategory;
use Celios\Core\Models\Menu;
use Celios\Core\Models\MenuItem;
use Celios\Core\Models\Page;
use Celios\Core\Models\Post;
use Celios\Core\Services\MenuResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    /**
     * Allowed Eloquent model classes for polymorphic menu item links.
     *
     * @var array<int, class-string>
     */
    protected const ALLOWED_LINKABLE_TYPES = [
        Page::class,
        Post::class,
        Category::class,
        DocumentCategory::class,
    ];

    public function __construct(
        protected MenuResolverService $menuResolver
    ) {}

    /**
     * List all registered navigation menus.
     */
    public function index(): AnonymousResourceCollection
    {
        $menus = Menu::query()
            ->withCount('menuItems')
            ->orderBy('name')
            ->get();

        return MenuResource::collection($menus);
    }

    /**
     * Get resolved navigation menu tree by key.
     */
    public function show(Request $request, string $key): JsonResponse
    {
        $locale = app()->getLocale();
        $items = $this->menuResolver->getMenu($key, $locale);

        return response()->json([
            'key' => strtolower($key),
            'locale' => $locale,
            'items' => $items,
        ]);
    }

    /**
     * List all navigation menus (Admin).
     */
    public function adminIndex(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Menu::class);

        return $this->index();
    }

    /**
     * Show navigation menu details (Admin).
     */
    public function adminShow(Menu $menu): MenuResource
    {
        $this->authorize('view', $menu);

        return new MenuResource($menu->loadCount('menuItems'));
    }

    /**
     * Create a new navigation menu (Admin).
     */
    public function store(Request $request): MenuResource
    {
        $this->authorize('create', Menu::class);

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100', 'unique:menus,key'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $menu = Menu::create([
            'key' => strtolower($validated['key']),
            'name' => $validated['name'],
        ]);

        return new MenuResource($menu);
    }

    /**
     * Update a navigation menu (Admin).
     */
    public function update(Request $request, Menu $menu): MenuResource
    {
        $this->authorize('update', $menu);

        $validated = $request->validate([
            'key' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('menus', 'key')->ignore($menu->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        if (isset($validated['key'])) {
            $validated['key'] = strtolower($validated['key']);
        }

        $menu->update($validated);
        $this->menuResolver->clearCache($menu->key);

        return new MenuResource($menu);
    }

    /**
     * Delete a navigation menu (Admin).
     */
    public function destroy(Menu $menu): JsonResponse
    {
        $this->authorize('delete', $menu);

        $key = $menu->key;
        $menu->delete();
        $this->menuResolver->clearCache($key);

        return response()->json([
            'message' => 'Menu deleted successfully.',
        ]);
    }

    /**
     * Add a menu item to a menu (Admin).
     */
    public function storeItem(Request $request, Menu $menu): MenuItemResource
    {
        $this->authorize('update', $menu);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('menu_items', 'id')->where('menu_id', $menu->id)],
            'order' => ['integer'],
            'title' => ['required', 'array'],
            'custom_url' => ['nullable', 'array'],
            'linkable_type' => ['nullable', 'string', Rule::in(self::ALLOWED_LINKABLE_TYPES)],
            'linkable_id' => [
                'nullable',
                'integer',
                'required_with:linkable_type',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $type = $request->input('linkable_type');
                    if (is_string($type) && in_array($type, self::ALLOWED_LINKABLE_TYPES, true) && $value !== null) {
                        if (! $type::query()->whereKey((int) $value)->exists()) {
                            $fail('The selected linkable item does not exist.');
                        }
                    }
                },
            ],
            'target' => ['nullable', 'string', 'in:_self,_blank'],
            'is_visible' => ['boolean'],
        ]);

        $item = $menu->menuItems()->create($validated);

        return new MenuItemResource($item);
    }

    /**
     * Update a menu item (Admin).
     */
    public function updateItem(Request $request, Menu $menu, MenuItem $item): MenuItemResource
    {
        $this->authorize('update', $menu);
        abort_unless($item->menu_id === $menu->id, 404);

        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('menu_items', 'id')->where('menu_id', $menu->id),
                Rule::notIn([$item->id]),
            ],
            'order' => ['integer'],
            'title' => ['sometimes', 'required', 'array'],
            'custom_url' => ['nullable', 'array'],
            'linkable_type' => ['nullable', 'string', Rule::in(self::ALLOWED_LINKABLE_TYPES)],
            'linkable_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($request, $item): void {
                    $type = $request->has('linkable_type') ? $request->input('linkable_type') : $item->linkable_type;
                    if (is_string($type) && in_array($type, self::ALLOWED_LINKABLE_TYPES, true) && $value !== null) {
                        if (! $type::query()->whereKey((int) $value)->exists()) {
                            $fail('The selected linkable item does not exist.');
                        }
                    }
                },
            ],
            'target' => ['nullable', 'string', 'in:_self,_blank'],
            'is_visible' => ['boolean'],
        ]);

        $item->update($validated);

        return new MenuItemResource($item);
    }

    /**
     * Delete a menu item (Admin).
     */
    public function destroyItem(Menu $menu, MenuItem $item): JsonResponse
    {
        $this->authorize('update', $menu);
        abort_unless($item->menu_id === $menu->id, 404);

        $item->delete();

        return response()->json([
            'message' => 'Menu item deleted successfully.',
        ]);
    }
}
