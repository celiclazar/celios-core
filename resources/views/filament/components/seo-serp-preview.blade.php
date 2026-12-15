<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 shadow-sm">
    <div class="text-xs text-gray-500 dark:text-gray-400 truncate mb-1">
        {{ $url }}
    </div>
    <div class="text-base font-medium text-blue-700 dark:text-blue-400 leading-snug line-clamp-1">
        {{ $title }}
    </div>
    <div class="mt-1 text-sm text-gray-600 dark:text-gray-300 leading-relaxed line-clamp-2">
        {{ $description ?: __('seo.serp_no_description') }}
    </div>
</div>
