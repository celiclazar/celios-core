<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Exceptions\MalwareDetectedException;
use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\MediaResource;
use Celios\Core\Models\Media;
use Celios\Core\Services\Security\FileScannerInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    protected const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'mp4', 'webm', 'mp3', 'wav',
    ];

    /**
     * List media library items with pagination (Admin).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Media::class);

        $rawSearch = $request->input('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : null;
        $perPage = min(max($request->integer('per_page', 20), 1), 50);

        $media = Media::query()
            ->when($search !== null && $search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('alt', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            }))
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * Upload a new file into the media library (Admin).
     */
    public function store(Request $request): MediaResource|JsonResponse
    {
        $this->authorize('create', Media::class);

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:20480',
                'mimes:'.implode(',', self::ALLOWED_EXTENSIONS),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value instanceof UploadedFile) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if ($ext === '' || ! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                            $fail("Files with extension [{$ext}] are not allowed.");
                        }
                    }
                },
            ],
            'alt' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'caption' => ['nullable', 'string'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        try {
            app(FileScannerInterface::class)->scan($file);
        } catch (MalwareDetectedException) {
            return response()->json([
                'message' => 'The uploaded file failed security scanning.',
            ], 422);
        } catch (\RuntimeException) {
            return response()->json([
                'message' => 'Security scanning service is currently unavailable.',
            ], 503);
        }

        $disk = (string) config('curator.default_disk', config('curator.disk', 'public'));
        $directory = (string) (config('curator.default_directory', config('curator.directory')) ?: 'media');
        $guessedExt = strtolower((string) ($file->extension() ?: $file->getClientOriginalExtension()));
        $ext = in_array($guessedExt, self::ALLOWED_EXTENSIONS, true) ? $guessedExt : 'bin';
        $storedName = Str::uuid().'.'.$ext;

        $path = $file->storeAs($directory, $storedName, $disk);
        $dimensions = @getimagesize($file->getRealPath());

        $media = Media::create([
            'disk' => $disk,
            'directory' => $directory,
            'visibility' => 'public',
            'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'path' => $path,
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null,
            'size' => $file->getSize(),
            'type' => $file->getMimeType(),
            'ext' => $ext,
            'alt' => $validated['alt'] ?? null,
            'title' => $validated['title'] ?? null,
            'description' => $validated['description'] ?? null,
            'caption' => $validated['caption'] ?? null,
        ]);

        return new MediaResource($media);
    }

    /**
     * Get single media item details (Admin).
     */
    public function show(Request $request, Media $media): MediaResource
    {
        $this->authorize('view', $media);

        return new MediaResource($media);
    }

    /**
     * Delete a media item (Admin).
     */
    public function destroy(Request $request, Media $media): JsonResponse
    {
        $this->authorize('delete', $media);

        if ($media->path && $media->disk) {
            Storage::disk($media->disk)->delete($media->path);
        }

        $media->delete();

        return response()->json([
            'message' => 'Media deleted successfully.',
        ]);
    }
}
