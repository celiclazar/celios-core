@php
    $canStats = \Celios\Core\Filament\Widgets\StatsOverviewWidget::canView();
    $canInventory = \Celios\Core\Filament\Widgets\PortfolioVisualInventoryWidget::canView();
    $canRecent = \Celios\Core\Filament\Widgets\RecentResourcesTableWidget::canView();
    $canLocalization = \Celios\Core\Filament\Widgets\LocalizationWidget::canView();
    $canActivity = \Celios\Core\Filament\Widgets\ActivityLogWidget::canView();

    $hasLeftColumn = $canInventory || $canRecent;
    $hasRightColumn = $canLocalization || $canActivity;
@endphp

<x-filament-panels::page>
    @include('filament.pages.dashboard-header')

    <div class="space-y-6">
        @if($canStats)
            <!-- Top 4 Stats Cards -->
            @livewire(\Celios\Core\Filament\Widgets\StatsOverviewWidget::class)
        @endif

        @if($hasLeftColumn || $hasRightColumn)
            <!-- Main 2-Column Responsive Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                @if($hasLeftColumn)
                    <!-- Left Column: Portfolio Visual Inventory & Recent Resources Table -->
                    <div class="{{ $hasRightColumn ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-6">
                        @if($canInventory)
                            @livewire(\Celios\Core\Filament\Widgets\PortfolioVisualInventoryWidget::class)
                        @endif
                        @if($canRecent)
                            @livewire(\Celios\Core\Filament\Widgets\RecentResourcesTableWidget::class)
                        @endif
                    </div>
                @endif

                @if($hasRightColumn)
                    <!-- Right Column: Localization & Activity Log -->
                    <div class="{{ $hasLeftColumn ? 'lg:col-span-4' : 'lg:col-span-12' }} space-y-6">
                        @if($canLocalization)
                            @livewire(\Celios\Core\Filament\Widgets\LocalizationWidget::class)
                        @endif
                        @if($canActivity)
                            @livewire(\Celios\Core\Filament\Widgets\ActivityLogWidget::class)
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
