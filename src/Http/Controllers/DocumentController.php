<?php

namespace Celios\Core\Http\Controllers;

use Celios\Core\Models\CmsSlug;
use Celios\Core\Models\Document;
use Celios\Core\Models\DocumentCategory;
use Celios\Core\Models\DocumentDownloadLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request, ?string $locale = null)
    {
        $locale = $this->resolveLocale($locale);

        $categories = DocumentCategory::query()
            ->active()
            ->public()
            ->root()
            ->with(['children' => fn ($q) => $q->active()->public()->withCount(['documents' => fn ($d) => $d->published()])])
            ->withCount(['documents' => fn ($q) => $q->published()])
            ->orderBy('order')
            ->get();

        $query = Document::query()
            ->published()
            ->visibleToUser(auth()->user())
            ->with('category');

        $rawSearch = $request->input('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : null;
        if (filled($search)) {
            $query->where(function ($q) use ($search, $locale) {
                $q->where("title->{$locale}", 'like', "%{$search}%")
                    ->orWhere("description->{$locale}", 'like', "%{$search}%")
                    ->orWhere('file_name', 'like', "%{$search}%");
            });
        }

        $documents = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();

        return view('documents.index', compact('documents', 'categories', 'search', 'locale'));
    }

    public function category(Request $request, ?string $locale = null, ?string $category_slug = null)
    {
        if ($category_slug === null && $locale !== null) {
            $category_slug = $locale;
            $locale = config('locales.default', 'sr');
        }

        $locale = $this->resolveLocale($locale);
        $category_slug = (string) $category_slug;

        $defaultLocale = config('locales.default', 'sr');
        $indexedCat = CmsSlug::resolveModelId(DocumentCategory::class, $category_slug, $locale, [$defaultLocale]);

        $category = $indexedCat !== null
            ? DocumentCategory::query()->active()->whereKey($indexedCat['id'])->first()
            : null;

        if (! $category) {
            $category = DocumentCategory::query()
                ->active()
                ->where(function ($q) use ($category_slug, $locale, $defaultLocale) {
                    $q->where("slug->{$locale}", $category_slug)
                        ->orWhere("slug->{$defaultLocale}", $category_slug);
                })
                ->firstOrFail();
        }

        // If category is marked internal, ensure user has access
        if ($category->is_internal) {
            $user = auth()->user();
            if (! $user || ! $user->isActive() || ! ($user->can('View:Document') || $user->hasAnyRole(['super_admin', 'super-admin', 'admin']))) {
                abort(403, __('documents.unauthorized'));
            }
        }

        $categories = DocumentCategory::query()
            ->active()
            ->public()
            ->root()
            ->with(['children' => fn ($q) => $q->active()->public()->withCount(['documents' => fn ($d) => $d->published()])])
            ->withCount(['documents' => fn ($q) => $q->published()])
            ->orderBy('order')
            ->get();

        // Include only active child category IDs
        $activeChildIds = $category->children()->active()->pluck('id')->toArray();
        $categoryIds = array_merge([$category->id], $activeChildIds);

        $documents = Document::query()
            ->published()
            ->whereIn('category_id', $categoryIds)
            ->visibleToUser(auth()->user())
            ->with('category')
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        return view('documents.category', compact('category', 'documents', 'categories', 'locale'));
    }

    public function download(Request $request, ?string $locale = null, ?string $slug = null)
    {
        if ($slug === null && $locale !== null) {
            $slug = $locale;
            $locale = config('locales.default', 'sr');
        }

        $locale = $this->resolveLocale($locale);

        $defaultLocale = config('locales.default', 'sr');
        $indexedDoc = CmsSlug::resolveModelId(Document::class, (string) $slug, $locale, [$defaultLocale]);

        $document = $indexedDoc !== null
            ? Document::query()->published()->whereKey($indexedDoc['id'])->first()
            : null;

        if (! $document) {
            $document = Document::query()
                ->published()
                ->where(function ($q) use ($slug, $locale, $defaultLocale) {
                    $q->where("slug->{$locale}", $slug)
                        ->orWhere("slug->{$defaultLocale}", $slug);
                })
                ->firstOrFail();
        }

        $user = auth()->user();
        if (! $document->canAccess($user)) {
            if (! $user) {
                return redirect()->guest($this->resolveLoginUrl())
                    ->with('error', __('documents.login_to_download'));
            }
            abort(403, __('documents.unauthorized'));
        }

        $disk = Storage::disk('documents');
        if (! $disk->exists($document->file_path)) {
            abort(404, 'File not found');
        }

        // Increment downloads counter
        $document->increment('downloads_count');

        // Audit log
        DocumentDownloadLog::create([
            'document_id' => $document->id,
            'user_id' => $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'locale' => $locale,
            'downloaded_at' => now(),
        ]);

        $fileName = sanitize_header_filename($document->file_name ?: basename($document->file_path));

        return $disk->download($document->file_path, $fileName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function signedDownload(Request $request, Document $document)
    {
        if (! $request->hasValidSignature()) {
            abort(401, 'Invalid or expired download signature.');
        }

        if (! $document->isPublishedNow()) {
            abort(404);
        }

        $user = auth()->user();
        if (! $document->canAccess($user)) {
            abort(403, __('documents.unauthorized'));
        }

        $disk = Storage::disk('documents');
        if (! $disk->exists($document->file_path)) {
            abort(404, 'File not found');
        }

        $document->increment('downloads_count');

        DocumentDownloadLog::create([
            'document_id' => $document->id,
            'user_id' => $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'locale' => $request->query('locale', app()->getLocale()),
            'downloaded_at' => now(),
        ]);

        $fileName = sanitize_header_filename($document->file_name ?: basename($document->file_path));

        return $disk->download($document->file_path, $fileName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Request $request, ?string $locale = null, ?string $slug = null)
    {
        if ($slug === null && $locale !== null) {
            $slug = $locale;
            $locale = config('locales.default', 'sr');
        }

        $locale = $this->resolveLocale($locale);

        $defaultLocale = config('locales.default', 'sr');
        $indexedDoc = CmsSlug::resolveModelId(Document::class, (string) $slug, $locale, [$defaultLocale]);

        $document = $indexedDoc !== null
            ? Document::query()->published()->whereKey($indexedDoc['id'])->first()
            : null;

        if (! $document) {
            $document = Document::query()
                ->published()
                ->where(function ($q) use ($slug, $locale, $defaultLocale) {
                    $q->where("slug->{$locale}", $slug)
                        ->orWhere("slug->{$defaultLocale}", $slug);
                })
                ->firstOrFail();
        }

        $user = auth()->user();
        if (! $document->canAccess($user)) {
            if (! $user) {
                return redirect()->guest($this->resolveLoginUrl())
                    ->with('error', __('documents.login_to_download'));
            }
            abort(403, __('documents.unauthorized'));
        }

        $disk = Storage::disk('documents');
        if (! $disk->exists($document->file_path)) {
            abort(404, 'File not found');
        }

        $fileName = sanitize_header_filename($document->file_name ?: basename($document->file_path));

        return $this->streamSafePreview($disk, $document->file_path, $fileName);
    }

    public function adminDownload(Request $request, int $id)
    {
        $user = auth()->user();
        $document = Document::findOrFail($id);

        if (! $user || ! $user->isActive() || ! Gate::forUser($user)->allows('view', $document)) {
            abort(403);
        }

        $disk = Storage::disk('documents');

        if (! $disk->exists($document->file_path)) {
            abort(404, 'File not found');
        }

        $fileName = sanitize_header_filename($document->file_name ?: basename($document->file_path));

        return $disk->download($document->file_path, $fileName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function adminPreview(Request $request, int $id)
    {
        $user = auth()->user();
        $document = Document::findOrFail($id);

        if (! $user || ! $user->isActive() || ! Gate::forUser($user)->allows('view', $document)) {
            abort(403);
        }

        $disk = Storage::disk('documents');

        if (! $disk->exists($document->file_path)) {
            abort(404, 'File not found');
        }

        $fileName = sanitize_header_filename($document->file_name ?: basename($document->file_path));

        return $this->streamSafePreview($disk, $document->file_path, $fileName);
    }

    protected function streamSafePreview($disk, string $path, string $fileName)
    {
        $mime = null;
        try {
            $mime = $disk->mimeType($path);
        } catch (\Throwable) {
            $mime = null;
        }

        if (! is_safe_inline_preview_mime($mime)) {
            return $disk->download($path, $fileName, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $asciiName = preg_replace('/[^\x20-\x7E]/', '_', $fileName) ?: 'download';
        $disposition = $asciiName === $fileName
            ? "inline; filename=\"{$asciiName}\""
            : "inline; filename=\"{$asciiName}\"; filename*=UTF-8''".rawurlencode($fileName);
        $isPdf = is_string($mime) && strtolower(trim(explode(';', $mime)[0])) === 'application/pdf';

        // Chrome's built-in PDF viewer refuses to render under CSP `sandbox`, so use object-src 'self' for PDFs
        $csp = $isPdf
            ? "default-src 'none'; object-src 'self'; style-src 'unsafe-inline'"
            : "default-src 'none'; sandbox";

        return $disk->response($path, $asciiName, [
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => $csp,
        ]);
    }

    protected function resolveLocale(?string $locale): string
    {
        $available = config('locales.available', []);
        $locales = is_array(reset($available)) ? array_keys($available) : array_keys($available);

        if ($locale && in_array($locale, $locales)) {
            app()->setLocale($locale);
            session()->put('locale', $locale);

            return $locale;
        }

        return app()->getLocale();
    }

    protected function resolveLoginUrl(): string
    {
        if (Route::has('login')) {
            return route('login');
        }

        if (Route::has('filament.admin.auth.login')) {
            return route('filament.admin.auth.login');
        }

        return url('/admin/login');
    }
}
