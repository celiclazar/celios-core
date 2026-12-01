<?php

namespace Celios\Core\Rendering\Blocks;

use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\RenderContext;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Rendering\Support\PrefetchBag;
use Celios\Core\Services\Security\CaptchaService;

class FormBlockRenderer extends AbstractBlockRenderer
{
    public function __construct(
        private readonly CaptchaService $captchaService,
    ) {}

    public function type(): string
    {
        return 'form_block';
    }

    public function collectPrefetch(BlockData $data, PrefetchBag $bag): void
    {
        $bag->addFormId($data->int('form_id'));
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(BlockData $data, RenderContext $context): array
    {
        $formId = $data->int('form_id');
        $form = $formId > 0 ? $context->prefetch->activeForm($formId) : null;

        if (! $form) {
            return ['form' => null];
        }

        $locale = $context->locale;
        $fields = $this->prepareFields(is_array($form->fields) ? $form->fields : [], $data);

        return [
            'form' => $form,
            'showTitle' => $data->bool('show_title', true),
            'showDescription' => $data->bool('show_description', true),
            'formTitle' => (string) ($form->getTranslation('title', $locale, true) ?? ''),
            'formDesc' => (string) ($form->getTranslation('description', $locale, true) ?? ''),
            'btnText' => (string) ($form->getTranslation('submit_button_text', $locale, true) ?: __('forms.submit')),
            'submitUrl' => url('/'.$locale.'/forms/'.$form->slug.'/submit'),
            'fields' => $fields,
            'captchaEnabled' => $this->captchaService->isEnabled(),
            'captchaDriver' => $this->captchaService->getDriver(),
            'captchaSiteKey' => $this->captchaService->getSiteKey(),
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function shouldRender(array $viewData): bool
    {
        return ! empty($viewData['form']);
    }

    /**
     * Contains @csrf token and dynamic captcha widget state — never cache.
     */
    public function isCacheable(BlockData $data, RenderContext $context): bool
    {
        return false;
    }

    /**
     * @return array<int, string>
     */
    public function cacheDependencies(): array
    {
        return [ContentCacheManager::DOMAIN_FORMS];
    }

    /** @var array<string, string> */
    private const FIELD_COL_SPANS = [
        '6' => 'col-span-12 md:col-span-6',
        '4' => 'col-span-12 sm:col-span-6 md:col-span-4',
        '8' => 'col-span-12 md:col-span-8',
        '12' => 'col-span-12',
    ];

    /** @var array<int, string> */
    private const STANDARD_INPUT_TYPES = ['email', 'tel', 'number', 'date'];

    /**
     * @param  array<int, mixed>  $rawFields
     * @return array<int, array<string, mixed>>
     */
    private function prepareFields(array $rawFields, BlockData $data): array
    {
        $prepared = [];

        foreach ($rawFields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $key = (string) ($field['key'] ?? '');
            $type = (string) ($field['type'] ?? 'text');
            $width = (string) ($field['width'] ?? '12');
            $allowedTypes = is_string($field['allowed_types'] ?? null) ? trim($field['allowed_types']) : '';
            $acceptAttr = $allowedTypes !== ''
                ? '.'.str_replace([' ', ','], ['', ',.'], $allowedTypes)
                : '';

            $prepared[] = [
                'key' => $key,
                'type' => $type,
                'inputType' => in_array($type, self::STANDARD_INPUT_TYPES, true) ? $type : 'text',
                'label' => $data->transFrom($field, 'label', $key),
                'placeholder' => $data->transFrom($field, 'placeholder'),
                'required' => ! empty($field['required']),
                'colSpanClass' => self::FIELD_COL_SPANS[$width] ?? self::FIELD_COL_SPANS['12'],
                'options' => $data->linesFrom($field, 'options'),
                'allowedTypes' => $allowedTypes,
                'acceptAttr' => $acceptAttr,
            ];
        }

        return $prepared;
    }
}
