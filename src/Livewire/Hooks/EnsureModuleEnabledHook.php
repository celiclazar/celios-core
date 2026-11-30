<?php

namespace Celios\Core\Livewire\Hooks;

use Celios\Core\Services\ModuleManager;
use Celios\Core\Services\Shield\CeliosShield;
use Filament\Facades\Filament;
use Filament\Pages\Page as FilamentPage;
use Filament\Resources\Pages\Page;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Widgets\Widget;
use Livewire\ComponentHook;

class EnsureModuleEnabledHook extends ComponentHook
{
    /**
     * Intercept Livewire component booting.
     * Aborts with a 404 response if the component is a Filament Page, Resource Page,
     * Widget, or RelationManager belonging to a disabled CMS module.
     */
    public function boot(): void
    {
        if (
            ! ($this->component instanceof FilamentPage)
            && ! ($this->component instanceof Widget)
            && ! ($this->component instanceof RelationManager)
        ) {
            return;
        }

        $user = Filament::auth()->user() ?? auth()->user();
        if ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'super-admin'])) {
            return;
        }

        $componentClass = get_class($this->component);
        $targetClass = is_subclass_of($componentClass, Page::class)
            ? $componentClass::getResource()
            : $componentClass;

        if ($targetClass) {
            if (defined("{$targetClass}::MODULE_KEY")) {
                $moduleKey = constant("{$targetClass}::MODULE_KEY");
                if (! ModuleManager::isEnabled($moduleKey)) {
                    abort(404, 'Not found.');
                }
            } elseif (! CeliosShield::isEntityEnabled($targetClass)) {
                abort(404, 'Not found.');
            }
        }
    }
}
