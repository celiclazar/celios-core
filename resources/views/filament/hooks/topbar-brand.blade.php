@php
    $brandName = current_brand()?->name ?: setting('site_name', config('app.name', 'Celios CMS'));
@endphp

<div class="hidden sm:flex items-center gap-2 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 select-none me-2">
    <span class="font-bold text-gray-900 dark:text-white tracking-tight">{{ $brandName }}</span>
    <span class="text-gray-300 dark:text-gray-600">/</span>
    <span>{{ __('sidebar.workspace') !== 'sidebar.workspace' ? __('sidebar.workspace') : 'Workspace' }}</span>
</div>
