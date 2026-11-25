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
    protected const FORBIDDEN_EXTENSIONS = [
        'php', 'phtml', 'phar', 'exe', 'bat', 'sh', 'svg', 'html', 'htm', 'js', 'mjs', 'cmd', 'cgi', 'pl', 'py',
    ];

    /**
     * List media library items with pagination (Admin).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeMedia($request->user(), 'ViewAny:Media');

        $search = $request->input('search');
        $perPage = min(max($request->integer('per_page', 20), 1), 50);

        $media = Media::query()
            ->when($search, fn ($q, $search) => $q->where(function ($sub) use ($search) {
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
        $this->authorizeMedia($request->user(), 'Create:Media');

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:20480',
                'mimes:jpg,jpeg,png,gif,webp,avif,pdf,doc,docx,xls,xlsx,ppt,pptx,mp4,webm,mp3,wav',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value instanceof UploadedFile) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (in_array($ext, self::FORBIDDEN_EXTENSIONS, true)) {
                            $fail("Files with extension [{$ext}] are forbidden.");
                        }
                    }
                },
            ],
            'alt' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'caption' => ['nullable', 'string'],
        ]);

        $file = $request->file('file');

        try {
            app(FileScannerInterface::class)->scan($file);
        } catch (MalwareDetectedException) {
            return response()->json([
                'message' => 'The uploaded file failed security scanning.',
            ], 422);
        }

        $disk = config('curator.disk', 'public');
        $directory = config('curator.directory', 'media');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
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
        $this->authorizeMedia($request->user(), 'View:Media');

        return new MediaResource($media);
    }

    /**
     * Delete a media item (Admin).
     */
    public function destroy(Request $request, Media $media): JsonResponse
    {
        $this->authorizeMedia($request->user(), 'Delete:Media');

        if ($media->path && $media->disk) {
            Storage::disk($media->disk)->delete($media->path);
        }

        $media->delete();

        return response()->json([
            'message' => 'Media deleted successfully.',
        ]);
    }

    protected function authorizeMedia(mixed $user, string $permission): void
    {
        $allowed = is_object($user) && (
            (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'super-admin', 'admin']))
            || (method_exists($user, 'can') && $user->can($permission))
        );

        abort_unless($allowed, 403, 'Unauthorized media action.');
    }
}
