<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\RedirectResource;
use Celios\Core\Models\Redirect;
use Celios\Core\Services\Redirects\RedirectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RedirectController extends Controller
{
    public function __construct(
        protected RedirectService $redirectService,
    ) {}

    /**
     * List redirects with filtering and pagination (Admin).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Redirect::class);

        $perPage = min(max($request->integer('per_page', 25), 1), 100);
        $rawSearch = $request->input('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : null;

        $query = Redirect::query()
            ->when($search !== null && $search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('source_path', 'like', "%{$search}%")
                        ->orWhere('target_url', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status_code'), fn ($q) => $q->where('status_code', $request->integer('status_code')))
            ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->has('is_automatic'), fn ($q) => $q->where('is_automatic', $request->boolean('is_automatic')))
            ->latest('id');

        return RedirectResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * Show a single redirect rule (Admin).
     */
    public function show(Redirect $redirect): RedirectResource
    {
        $this->authorize('view', $redirect);

        return new RedirectResource($redirect);
    }

    /**
     * Create a new redirect rule (Admin).
     */
    public function store(Request $request): RedirectResource
    {
        $this->authorize('create', Redirect::class);

        $validated = $request->validate([
            'source_path' => ['required', 'string', 'max:500'],
            'target_url' => ['nullable', 'string', 'max:2048'],
            'status_code' => ['integer', Rule::in(Redirect::ALLOWED_STATUS_CODES)],
            'is_active' => ['boolean'],
        ]);

        $statusCode = (int) ($validated['status_code'] ?? Redirect::STATUS_PERMANENT);
        $normalizedSource = Redirect::normalizeSourcePath($validated['source_path']);
        $targetUrl = $statusCode === Redirect::STATUS_GONE ? null : ($validated['target_url'] ?? null);

        $this->assertValidRule($normalizedSource, $targetUrl, $statusCode);

        if (Redirect::query()->where('source_path', $normalizedSource)->exists()) {
            throw ValidationException::withMessages([
                'source_path' => [__('redirects.error_duplicate_source')],
            ]);
        }

        $redirect = Redirect::create([
            'source_path' => $normalizedSource,
            'target_url' => $targetUrl,
            'status_code' => $statusCode,
            'is_active' => $validated['is_active'] ?? true,
            'is_automatic' => false,
        ]);

        return new RedirectResource($redirect);
    }

    /**
     * Update an existing redirect rule (Admin).
     */
    public function update(Request $request, Redirect $redirect): RedirectResource
    {
        $this->authorize('update', $redirect);

        $validated = $request->validate([
            'source_path' => ['sometimes', 'required', 'string', 'max:500'],
            'target_url' => ['nullable', 'string', 'max:2048'],
            'status_code' => ['sometimes', 'integer', Rule::in(Redirect::ALLOWED_STATUS_CODES)],
            'is_active' => ['boolean'],
        ]);

        $statusCode = (int) ($validated['status_code'] ?? $redirect->status_code);
        $normalizedSource = array_key_exists('source_path', $validated)
            ? Redirect::normalizeSourcePath($validated['source_path'])
            : $redirect->source_path;
        $targetUrl = $statusCode === Redirect::STATUS_GONE
            ? null
            : (array_key_exists('target_url', $validated) ? $validated['target_url'] : $redirect->target_url);

        $this->assertValidRule($normalizedSource, $targetUrl, $statusCode, (int) $redirect->id);

        $duplicateExists = Redirect::query()
            ->where('source_path', $normalizedSource)
            ->where('id', '!=', $redirect->id)
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'source_path' => [__('redirects.error_duplicate_source')],
            ]);
        }

        $redirect->update([
            'source_path' => $normalizedSource,
            'target_url' => $targetUrl,
            'status_code' => $statusCode,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $redirect->is_active,
        ]);

        return new RedirectResource($redirect->fresh());
    }

    /**
     * Delete a redirect rule (Admin).
     */
    public function destroy(Redirect $redirect): JsonResponse
    {
        $this->authorize('delete', $redirect);

        $redirect->delete();

        return response()->json([
            'message' => 'Redirect deleted successfully.',
        ]);
    }

    /**
     * Bulk import redirect rules from CSV payload (Admin).
     */
    public function import(Request $request): JsonResponse
    {
        $this->authorize('create', Redirect::class);

        $validated = $request->validate([
            'csv' => ['required', 'string', 'max:512000'],
            'overwrite_existing' => ['boolean'],
        ]);

        $overwriteExisting = (bool) ($validated['overwrite_existing'] ?? false);
        if ($overwriteExisting) {
            // Overwriting modifies existing rules, so the caller must also be allowed to update redirects
            $this->authorize('update', new Redirect);
        }

        $result = $this->redirectService->importFromCsv(
            csvContent: $validated['csv'],
            overwriteExisting: $overwriteExisting,
        );

        return response()->json([
            'data' => $result,
        ]);
    }

    protected function assertValidRule(string $normalizedSource, ?string $targetUrl, int $statusCode, ?int $ignoreId = null): void
    {
        $error = $this->redirectService->validateRule($normalizedSource, $targetUrl, $statusCode, $ignoreId);
        if ($error !== null) {
            $field = ($normalizedSource === '' || Redirect::isReservedSourcePath($normalizedSource))
                ? 'source_path'
                : 'target_url';

            throw ValidationException::withMessages([
                $field => [$error],
            ]);
        }
    }
}
