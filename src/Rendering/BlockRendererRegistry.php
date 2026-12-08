<?php

namespace Celios\Core\Rendering;

use Celios\Core\Rendering\Blocks\AbstractBlockRenderer;
use Celios\Core\Rendering\Blocks\GenericBlockRenderer;
use Celios\Core\Rendering\Contracts\BlockRendererInterface;
use Celios\Core\Rendering\Support\BlockData;
use Celios\Core\Services\ModuleRegistry;
use Closure;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class BlockRendererRegistry
{
    /**
     * @var array<string, BlockRendererInterface|class-string<BlockRendererInterface>|Closure>
     */
    protected array $renderers = [];

    /**
     * @var array<string, BlockRendererInterface>
     */
    protected array $resolved = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * Register a block renderer instance, class name, or factory closure.
     *
     * @param  BlockRendererInterface|class-string<BlockRendererInterface>|Closure  $renderer
     */
    public function register(BlockRendererInterface|string|Closure $renderer, ?string $type = null): self
    {
        if ($renderer instanceof BlockRendererInterface) {
            $key = $type ?? $renderer->type();
            $this->renderers[$key] = $renderer;
            $this->resolved[$key] = $renderer;

            return $this;
        }

        if (is_string($renderer)) {
            $instance = $this->container->make($renderer);
            if (! $instance instanceof BlockRendererInterface) {
                throw new InvalidArgumentException("Class [{$renderer}] must implement ".BlockRendererInterface::class);
            }
            $key = $type ?? $instance->type();
            $this->renderers[$key] = $instance;
            $this->resolved[$key] = $instance;

            return $this;
        }

        if ($type === null || $type === '') {
            throw new InvalidArgumentException('A block type must be provided when registering a closure renderer.');
        }

        $this->renderers[$type] = $renderer;
        unset($this->resolved[$type]);

        return $this;
    }

    /**
     * @param  array<int, BlockRendererInterface|class-string<BlockRendererInterface>>  $renderers
     */
    public function registerMany(array $renderers): self
    {
        foreach ($renderers as $renderer) {
            $this->register($renderer);
        }

        return $this;
    }

    public function has(string $type): bool
    {
        if (isset($this->renderers[$type]) || isset($this->resolved[$type])) {
            return true;
        }

        return ModuleRegistry::hasBlockRenderer($type);
    }

    public function for(string $type): BlockRendererInterface
    {
        if (isset($this->resolved[$type])) {
            return $this->resolved[$type];
        }

        if (isset($this->renderers[$type])) {
            return $this->resolved[$type] = $this->instantiate($this->renderers[$type]);
        }

        $moduleRenderer = ModuleRegistry::getBlockRenderer($type);
        if ($moduleRenderer !== null) {
            return $this->resolved[$type] = $this->instantiate($moduleRenderer);
        }

        return new GenericBlockRenderer($type);
    }

    /**
     * Prepare view variables for a single block (used both by ContentRenderer and legacy View Composer bridge).
     *
     * @param  array<string, mixed>  $rawData
     * @return array<string, mixed>
     */
    public function prepareViewData(string $type, array $rawData, ?RenderContext $context = null): array
    {
        $context ??= RenderContext::make();
        $renderer = $this->for($type);
        $blockData = BlockData::make($rawData, $context->locale, $context->prefetch);

        $viewData = $renderer->prepare($blockData, $context);
        $shouldRender = $renderer->shouldRender($viewData);

        $jsonLdArray = $shouldRender ? $renderer->jsonLd($viewData, $blockData, $context) : null;
        if ($jsonLdArray !== null && $jsonLdArray !== []) {
            $context->collector->addJsonLd($jsonLdArray);
        }

        $viewData = array_merge([
            'data' => $rawData,
            'block' => $blockData,
            'page' => $context->page,
            'locale' => $context->locale,
            'inSection' => $context->inSection,
        ], $viewData);

        $viewData['_celios_prepared'] = true;
        $viewData['_shouldRender'] = $shouldRender;
        $viewData['jsonLd'] = AbstractBlockRenderer::encodeJsonLd($jsonLdArray);

        return $viewData;
    }

    /**
     * @param  BlockRendererInterface|class-string<BlockRendererInterface>|Closure  $definition
     */
    protected function instantiate(BlockRendererInterface|string|Closure $definition): BlockRendererInterface
    {
        if ($definition instanceof BlockRendererInterface) {
            return $definition;
        }

        $instance = $definition instanceof Closure
            ? $definition($this->container)
            : $this->container->make($definition);

        if (! $instance instanceof BlockRendererInterface) {
            throw new InvalidArgumentException('Registered block renderer must implement '.BlockRendererInterface::class);
        }

        return $instance;
    }
}
