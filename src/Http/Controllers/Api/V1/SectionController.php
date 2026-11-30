<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\SectionResource;
use Celios\Core\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class SectionController extends Controller
{
    /**
     * List active reusable sections.
     */
    public function index(): AnonymousResourceCollection
    {
        $sections = Section::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return SectionResource::collection($sections);
    }

    /**
     * Show a reusable section by slug or ID.
     */
    public function show(string $slugOrId): SectionResource
    {
        $section = Section::query()
            ->where('is_active', true)
            ->where(function ($query) use ($slugOrId) {
                $query->where('slug', $slugOrId)
                    ->orWhere('id', is_numeric($slugOrId) ? (int) $slugOrId : 0);
            })
            ->firstOrFail();

        return new SectionResource($section);
    }

    /**
     * List all sections including inactive (Admin).
     */
    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Section::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        return SectionResource::collection(
            Section::query()->orderBy('name')->paginate($perPage)->withQueryString()
        );
    }

    /**
     * Show any reusable section (Admin).
     */
    public function adminShow(Section $section): SectionResource
    {
        $this->authorize('view', $section);

        return new SectionResource($section);
    }

    /**
     * Create a new reusable section (Admin).
     */
    public function store(Request $request): SectionResource
    {
        $this->authorize('create', Section::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:sections,slug'],
            'category' => ['nullable', 'string', 'max:100'],
            'layout' => ['nullable', 'string', 'max:50'],
            'style' => ['nullable', 'array'],
            'header' => ['nullable', 'array'],
            'columns' => ['nullable', 'array', $this->noCircularSectionReferencesRule(null)],
            'is_active' => ['boolean'],
        ]);

        $section = Section::create($validated);

        return new SectionResource($section);
    }

    /**
     * Update an existing reusable section (Admin).
     */
    public function update(Request $request, Section $section): SectionResource
    {
        $this->authorize('update', $section);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('sections', 'slug')->ignore($section->id)],
            'category' => ['nullable', 'string', 'max:100'],
            'layout' => ['nullable', 'string', 'max:50'],
            'style' => ['nullable', 'array'],
            'header' => ['nullable', 'array'],
            'columns' => ['nullable', 'array', $this->noCircularSectionReferencesRule($section->id)],
            'is_active' => ['boolean'],
        ]);

        $section->update($validated);

        return new SectionResource($section);
    }

    /**
     * Delete a reusable section (Admin).
     */
    public function destroy(Section $section): JsonResponse
    {
        $this->authorize('delete', $section);

        $section->delete();

        return response()->json([
            'message' => 'Section deleted successfully.',
        ]);
    }

    protected function noCircularSectionReferencesRule(?int $currentSectionId): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($currentSectionId): void {
            if (! is_array($value)) {
                return;
            }

            $directRefs = $this->extractReferencedSectionIds($value);
            if ($directRefs === []) {
                return;
            }

            if ($currentSectionId !== null && in_array($currentSectionId, $directRefs, true)) {
                $fail('A section cannot reference itself.');

                return;
            }

            if ($currentSectionId !== null) {
                $visited = [$currentSectionId];
                $queue = $directRefs;
                $depth = 0;

                while ($queue !== [] && $depth < 10) {
                    $nextQueue = [];
                    $sections = Section::query()->whereIn('id', array_unique($queue))->get(['id', 'columns']);

                    foreach ($sections as $refSection) {
                        $refId = (int) $refSection->id;
                        if (in_array($refId, $visited, true)) {
                            continue;
                        }
                        $visited[] = $refId;

                        $nestedRefs = $this->extractReferencedSectionIds($refSection->columns ?? []);
                        if (in_array($currentSectionId, $nestedRefs, true)) {
                            $fail('Circular section reference detected.');

                            return;
                        }

                        $nextQueue = array_merge($nextQueue, $nestedRefs);
                    }

                    $queue = array_values(array_diff(array_unique($nextQueue), $visited));
                    $depth++;
                }
            }
        };
    }

    /**
     * @param  array<int|string, mixed>  $columns
     * @return array<int, int>
     */
    protected function extractReferencedSectionIds(array $columns): array
    {
        $ids = [];

        foreach ($columns as $col) {
            if (! is_array($col)) {
                continue;
            }

            $blocks = $col['blocks'] ?? [];
            if (! is_array($blocks)) {
                continue;
            }

            foreach ($blocks as $block) {
                if (! is_array($block)) {
                    continue;
                }

                if (($block['type'] ?? null) === 'section_reference') {
                    $refId = (int) ($block['data']['section_id'] ?? 0);
                    if ($refId > 0) {
                        $ids[] = $refId;
                    }
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
