<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Models\Document;
use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class DocumentsBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'documents_block';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $locale = $context->locale;
        $mode = $data->string('selection_mode', 'category');
        $categoryId = $data->raw('category_id');
        $documentIds = $data->array('document_ids');
        $limit = max(1, $data->int('limit', 6));

        $query = Document::query()
            ->published()
            ->visibleToUser(auth()->user())
            ->with('category');

        if ($mode === 'manual' && $documentIds !== []) {
            $query->whereIn('id', $documentIds);
        } elseif ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $documents = $query->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function (Document $doc) use ($locale): array {
                $ext = strtolower($doc->file_type ?? pathinfo((string) $doc->file_name, PATHINFO_EXTENSION));

                return [
                    'title' => $doc->getTranslation('title', $locale, true) ?: (string) $doc->file_name,
                    'description' => $doc->getTranslation('description', $locale, true),
                    'categoryTitle' => $doc->category?->getTranslation('title', $locale, true),
                    'extension' => $ext ?: 'FILE',
                    'isPdf' => $ext === 'pdf',
                    'formattedSize' => $doc->formatted_size,
                    'version' => $doc->version,
                    'createdAtFormatted' => $doc->created_at?->format('d.m.Y') ?? '',
                    'downloadsCount' => $doc->downloads_count,
                    'previewUrl' => $doc->getPreviewUrl($locale),
                    'downloadUrl' => $doc->getDownloadUrl($locale),
                ];
            })
            ->values()
            ->all();

        return [
            'heading' => $data->trans('heading'),
            'subtitle' => $data->trans('subtitle'),
            'layout' => $data->string('layout', 'grid'),
            'showSize' => $data->bool('show_size', true),
            'showVersion' => $data->bool('show_version', true),
            'showDate' => $data->bool('show_date', true),
            'showDownloads' => $data->bool('show_downloads', false),
            'documents' => $documents,
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['documents']);
    }

    /**
     * Safe to cache for unauthenticated guests (public documents only).
     * Authenticated users may have role-gated or internal document visibility.
     */
    public function isCacheable(BlockData $data, RenderContext $context): bool
    {
        try {
            return auth()->guest();
        } catch (\Throwable) {
            return false;
        }
    }

    public function cacheScope(BlockData $data, RenderContext $context): string
    {
        return 'guest:'.parent::cacheScope($data, $context);
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_DOCUMENTS];
    }
}
