<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Enums\DocumentAccessLevel;
use Celios\Core\Exceptions\MalwareDetectedException;
use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\DocumentResource;
use Celios\Core\Models\Document;
use Celios\Core\Models\DocumentDownloadLog;
use Celios\Core\Services\Security\FileScannerInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /**
     * List published documents accessible by current user or guest.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $locale = app()->getLocale();
        $rawSearch = $request->input('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : null;
        $rawCategory = $request->input('category');
        $categorySlug = is_string($rawCategory) ? trim($rawCategory) : null;
        $perPage = min(max($request->integer('per_page', 12), 1), 50);

        $query = Document::query()
            ->published()
            ->visibleToUser($request->user('sanctum'))
            ->with('category')
            ->when($search !== null && $search !== '', function ($q) use ($search, $locale) {
                $q->where(function ($sub) use ($search, $locale) {
                    $sub->where("title->{$locale}", 'like', "%{$search}%")
                        ->orWhere("description->{$locale}", 'like', "%{$search}%")
                        ->orWhere('file_name', 'like', "%{$search}%");
                });
            })
            ->when($categorySlug !== null && $categorySlug !== '', function ($q) use ($categorySlug, $locale) {
                $q->whereHas('category', function ($sub) use ($categorySlug, $locale) {
                    $sub->where("slug->{$locale}", $categorySlug);
                });
            })
            ->orderBy('created_at', 'desc');

        $documents = $query->paginate($perPage)->withQueryString();

        return DocumentResource::collection($documents);
    }

    /**
     * Show document metadata.
     */
    public function show(Request $request, string $slugOrId): DocumentResource
    {
        $locale = app()->getLocale();
        $user = $request->user('sanctum');

        $document = Document::query()
            ->published()
            ->visibleToUser($user)
            ->with('category')
            ->where(function ($query) use ($slugOrId, $locale) {
                $query->where("slug->{$locale}", $slugOrId)
                    ->orWhere('id', is_numeric($slugOrId) ? (int) $slugOrId : 0);
            })
            ->firstOrFail();

        return new DocumentResource($document);
    }

    /**
     * Download the file and track download analytics.
     */
    public function download(Request $request, Document $document): StreamedResponse|JsonResponse
    {
        $user = $request->user('sanctum');

        if (! $document->isPublishedNow() || ! $document->canAccess($user)) {
            return response()->json([
                'message' => 'Unauthorized or document unavailable.',
            ], 403);
        }

        $disk = Storage::disk('documents');
        if (! $disk->exists($document->file_path)) {
            return response()->json([
                'message' => 'File not found on storage disk.',
            ], 404);
        }

        // Increment downloads count
        $document->increment('downloads_count');

        // Audit log
        DocumentDownloadLog::create([
            'document_id' => $document->id,
            'user_id' => $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'locale' => app()->getLocale(),
            'downloaded_at' => now(),
        ]);

        $fileName = sanitize_header_filename($document->file_name ?: basename($document->file_path));

        return $disk->download($document->file_path, $fileName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Stream inline preview of the document file.
     */
    public function preview(Request $request, Document $document): StreamedResponse|JsonResponse
    {
        $user = $request->user('sanctum');

        if (! $document->isPublishedNow() || ! $document->canAccess($user)) {
            return response()->json([
                'message' => 'Unauthorized or document unavailable.',
            ], 403);
        }

        $disk = Storage::disk('documents');
        if (! $disk->exists($document->file_path)) {
            return response()->json([
                'message' => 'File not found on storage disk.',
            ], 404);
        }

        $fileName = sanitize_header_filename($document->file_name ?: basename($document->file_path));

        $mime = null;
        try {
            $mime = $disk->mimeType($document->file_path);
        } catch (\Throwable) {
            $mime = null;
        }

        if (! is_safe_inline_preview_mime($mime)) {
            return $disk->download($document->file_path, $fileName, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->response($document->file_path, $fileName, [
            'Content-Disposition' => 'inline; filename="'.$fileName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /**
     * List all documents including unpublished/internal (Admin).
     */
    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Document::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        return DocumentResource::collection(
            Document::query()->with('category')->latest('id')->paginate($perPage)->withQueryString()
        );
    }

    /**
     * Show any document (Admin).
     */
    public function adminShow(Document $document): DocumentResource
    {
        $this->authorize('view', $document);

        return new DocumentResource($document->load('category'));
    }

    /**
     * Upload and create a new document (Admin).
     */
    public function store(Request $request): DocumentResource|JsonResponse
    {
        $this->authorize('create', Document::class);

        $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'jpg', 'jpeg', 'png', 'webp', 'zip'];
        $validAccessLevels = array_column(DocumentAccessLevel::cases(), 'value');

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:document_categories,id'],
            'title' => ['required', 'array'],
            'slug' => ['required', 'array'],
            'description' => ['nullable', 'array'],
            'file' => [
                'required',
                'file',
                'max:51200',
                'mimes:'.implode(',', $allowedExtensions),
                function (string $attribute, mixed $value, \Closure $fail) use ($allowedExtensions): void {
                    if ($value instanceof UploadedFile) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if ($ext === '' || ! in_array($ext, $allowedExtensions, true)) {
                            $fail("Files with extension [{$ext}] are not allowed.");
                        }
                    }
                },
            ],
            'version' => ['nullable', 'string', 'max:50'],
            'access_level' => ['nullable', 'string', Rule::in($validAccessLevels)],
            'allowed_roles' => ['nullable', 'array'],
            'allowed_roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        /** @var UploadedFile $uploaded */
        $uploaded = $request->file('file');
        try {
            app(FileScannerInterface::class)->scan($uploaded);
        } catch (MalwareDetectedException) {
            return response()->json([
                'message' => 'The uploaded file failed security scanning.',
            ], 422);
        } catch (\RuntimeException) {
            return response()->json([
                'message' => 'Security scanning service is currently unavailable.',
            ], 503);
        }

        $guessedExt = strtolower((string) ($uploaded->extension() ?: $uploaded->getClientOriginalExtension()));
        $ext = in_array($guessedExt, $allowedExtensions, true) ? $guessedExt : 'bin';
        $storedName = Str::uuid().'.'.$ext;
        $validated['file_path'] = $uploaded->storeAs('uploads/'.date('Y/m'), $storedName, 'documents');
        $validated['file_name'] = sanitize_header_filename($uploaded->getClientOriginalName());
        $validated['file_size'] = $uploaded->getSize();
        $validated['file_type'] = $ext;

        unset($validated['file']);
        $validated['uploaded_by'] = $request->user()?->id;

        $document = Document::create($validated);

        return new DocumentResource($document->load('category'));
    }

    /**
     * Update an existing document (Admin).
     */
    public function update(Request $request, Document $document): DocumentResource
    {
        $this->authorize('update', $document);

        $validAccessLevels = array_column(DocumentAccessLevel::cases(), 'value');

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:document_categories,id'],
            'title' => ['sometimes', 'required', 'array'],
            'slug' => ['sometimes', 'required', 'array'],
            'description' => ['nullable', 'array'],
            'version' => ['nullable', 'string', 'max:50'],
            'access_level' => ['nullable', 'string', Rule::in($validAccessLevels)],
            'allowed_roles' => ['nullable', 'array'],
            'allowed_roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $document->update($validated);

        return new DocumentResource($document->load('category'));
    }

    /**
     * Delete a document (Admin).
     */
    public function destroy(Document $document): JsonResponse
    {
        $this->authorize('delete', $document);

        $document->delete();

        return response()->json([
            'message' => 'Document deleted successfully.',
        ]);
    }
}
