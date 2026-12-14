<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;

class PortfolioShowcaseBlockRenderer extends AbstractBlockRenderer
{
    public function type(): string
    {
        return 'portfolio_showcase';
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $locale = $context->locale;
        $projects = [];

        foreach ($data->array('projects') as $project) {
            if (! is_array($project)) {
                continue;
            }

            $rawUrl = is_string($project['project_url'] ?? null) ? trim($project['project_url']) : '';
            $projectUrl = '#';
            if ($rawUrl !== '') {
                $candidate = (str_starts_with($rawUrl, 'http') || str_starts_with($rawUrl, '/'))
                    ? $rawUrl
                    : url("/{$locale}/".$rawUrl);
                $projectUrl = safe_url($candidate);
            }

            $projects[] = [
                'title' => $data->transFrom($project, 'title'),
                'description' => $data->transFrom($project, 'description'),
                'note' => $data->transFrom($project, 'case_study_note'),
                'tags' => $data->linesFrom($project, 'tags', ','),
                'url' => $projectUrl,
                'imageUrl' => safe_url((string) ($project['image_url'] ?? ''), allowMailtoTel: false, fallback: ''),
                'languagesBadge' => (string) ($project['languages_badge'] ?? ''),
                'category' => $data->transFrom($project, 'category'),
                'clientYear' => (string) ($project['client_year'] ?? ''),
            ];
        }

        return [
            'sectionTag' => $data->trans('section_tag'),
            'sectionTitle' => $data->trans('section_title'),
            'sectionDesc' => $data->trans('section_desc'),
            'countLabel' => $data->trans('count_label'),
            'projects' => $projects,
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['projects']);
    }
}
