<?php

namespace Celios\Core\Services;

use Celios\Core\Models\FormSubmission;
use Celios\Core\Rendering\Contracts\BlockRendererInterface;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\Builder\Block;
use Filament\Navigation\NavigationGroup;

/**
 * Inversion-of-control registry allowing optional Celios modules to self-register
 * metadata, namespaces, Filament navigation groups, Filament plugins, Page Builder blocks,
 * and UI extension points without celios/core hardcoding references to optional packages.
 */
class ModuleRegistry
{
    /**
     * @var array<string, array<string, mixed>> moduleKey => descriptor
     */
    protected static array $modules = [];

    /**
     * @var array<string, string> namespacePrefix => moduleKey
     */
    protected static array $namespaces = [];

    /**
     * @var array<string, array{module: string, factory: Closure}> blockType => definition
     */
    protected static array $blocks = [];

    /**
     * @var array<string, BlockRendererInterface|class-string<BlockRendererInterface>|Closure> blockType => renderer
     */
    protected static array $blockRenderers = [];

    /**
     * @var array<string, Closure> key => fn(): NavigationGroup
     */
    protected static array $navigationGroups = [];

    /**
     * @var array<string, Closure> pluginId => fn(): ?Plugin
     */
    protected static array $panelPlugins = [];

    /**
     * @var array<string, Closure> key => fn(): array<int, mixed>
     */
    protected static array $formSubmissionTableColumns = [];

    /**
     * @var array<string, Closure> key => fn(): array<int, mixed>
     */
    protected static array $formSubmissionTableActions = [];

    /**
     * @var array<string, Closure> key => fn(FormSubmission): array<int, mixed>
     */
    protected static array $formSubmissionHeaderActions = [];

    /**
     * Register a module descriptor (name, description, icon, resources, pages, blocks).
     *
     * @param  array<string, mixed>  $definition
     */
    public static function registerModule(string $moduleKey, array $definition): void
    {
        static::$modules[$moduleKey] = $definition;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function getModules(): array
    {
        return static::$modules;
    }

    public static function registerNamespace(string $moduleKey, string $namespacePrefix): void
    {
        $prefix = rtrim($namespacePrefix, '\\').'\\';
        static::$namespaces[$prefix] = $moduleKey;
    }

    public static function moduleKeyForClass(string $class): ?string
    {
        foreach (static::$namespaces as $prefix => $moduleKey) {
            if (str_starts_with($class, $prefix)) {
                return $moduleKey;
            }
        }

        return null;
    }

    /**
     * Register a Page Builder block owned by a specific module.
     *
     * @param  Closure(): Block  $factory
     */
    public static function registerBlock(string $moduleKey, string $blockType, Closure $factory): void
    {
        static::$blocks[$blockType] = [
            'module' => $moduleKey,
            'factory' => $factory,
        ];
    }

    /**
     * Instantiate registered blocks whose owning module is currently enabled.
     *
     * @return array<int, Block>
     */
    public static function getBlocksForEnabledModules(): array
    {
        $resolved = [];

        foreach (static::$blocks as $definition) {
            if (ModuleManager::isEnabled($definition['module'])) {
                $resolved[] = ($definition['factory'])();
            }
        }

        return $resolved;
    }

    /**
     * Return a map of blockType => moduleKey for all module-registered blocks.
     *
     * @return array<string, string>
     */
    public static function getBlockModuleMap(): array
    {
        $map = [];

        foreach (static::$blocks as $blockType => $definition) {
            $map[$blockType] = $definition['module'];
        }

        return $map;
    }

    /**
     * Register a frontend OOP BlockRenderer for a module-provided block type.
     *
     * @param  BlockRendererInterface|class-string<BlockRendererInterface>|Closure  $renderer
     */
    public static function registerBlockRenderer(
        string $blockType,
        BlockRendererInterface|string|Closure $renderer
    ): void {
        static::$blockRenderers[$blockType] = $renderer;
    }

    public static function hasBlockRenderer(string $blockType): bool
    {
        return isset(static::$blockRenderers[$blockType]);
    }

    /**
     * @return BlockRendererInterface|class-string<BlockRendererInterface>|Closure|null
     */
    public static function getBlockRenderer(string $blockType): BlockRendererInterface|string|Closure|null
    {
        return static::$blockRenderers[$blockType] ?? null;
    }

    /**
     * Register a Filament navigation group factory for a module.
     *
     * @param  Closure(): NavigationGroup  $factory
     */
    public static function registerNavigationGroup(string $key, Closure $factory): void
    {
        static::$navigationGroups[$key] = $factory;
    }

    /**
     * @return array<int, NavigationGroup>
     */
    public static function resolveNavigationGroups(): array
    {
        $groups = [];

        foreach (static::$navigationGroups as $factory) {
            $group = $factory();
            if ($group instanceof NavigationGroup) {
                $groups[] = $group;
            }
        }

        return $groups;
    }

    /**
     * Register an optional Filament panel plugin supplied by a module.
     *
     * @param  Closure(): ?Plugin  $factory
     */
    public static function registerPanelPlugin(string $pluginId, Closure $factory): void
    {
        static::$panelPlugins[$pluginId] = $factory;
    }

    /**
     * @return array<string, Closure>
     */
    public static function getPanelPlugins(): array
    {
        return static::$panelPlugins;
    }

    /**
     * Register extra table columns for FormSubmissionsTable.
     *
     * @param  Closure(): array<int, mixed>  $factory
     */
    public static function registerFormSubmissionTableColumns(string $key, Closure $factory): void
    {
        static::$formSubmissionTableColumns[$key] = $factory;
    }

    /**
     * @return array<int, mixed>
     */
    public static function resolveFormSubmissionTableColumns(): array
    {
        $columns = [];
        foreach (static::$formSubmissionTableColumns as $factory) {
            foreach ($factory() as $column) {
                $columns[] = $column;
            }
        }

        return $columns;
    }

    /**
     * Register extra record actions for FormSubmissionsTable.
     *
     * @param  Closure(): array<int, mixed>  $factory
     */
    public static function registerFormSubmissionTableActions(string $key, Closure $factory): void
    {
        static::$formSubmissionTableActions[$key] = $factory;
    }

    /**
     * @return array<int, mixed>
     */
    public static function resolveFormSubmissionTableActions(): array
    {
        $actions = [];
        foreach (static::$formSubmissionTableActions as $factory) {
            foreach ($factory() as $action) {
                $actions[] = $action;
            }
        }

        return $actions;
    }

    /**
     * Register extra header actions for ViewFormSubmission.
     *
     * @param  Closure(Closure(): FormSubmission): array<int, mixed>  $factory
     */
    public static function registerFormSubmissionHeaderActions(string $key, Closure $factory): void
    {
        static::$formSubmissionHeaderActions[$key] = $factory;
    }

    /**
     * @param  Closure(): FormSubmission  $recordResolver
     * @return array<int, mixed>
     */
    public static function resolveFormSubmissionHeaderActions(Closure $recordResolver): array
    {
        $actions = [];
        foreach (static::$formSubmissionHeaderActions as $factory) {
            foreach ($factory($recordResolver) as $action) {
                $actions[] = $action;
            }
        }

        return $actions;
    }

    public static function reset(): void
    {
        static::$modules = [];
        static::$namespaces = [];
        static::$blocks = [];
        static::$blockRenderers = [];
        static::$navigationGroups = [];
        static::$panelPlugins = [];
        static::$formSubmissionTableColumns = [];
        static::$formSubmissionTableActions = [];
        static::$formSubmissionHeaderActions = [];
    }
}
