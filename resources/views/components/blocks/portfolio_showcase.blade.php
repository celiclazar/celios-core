@php
    $locale = app()->getLocale();
    $get = function($field, $default = '') use ($data, $locale) {
        return $data[$field][$locale] 
            ?? $data[$field]['sr'] 
            ?? $data[$field]['en'] 
            ?? $default;
    };

    $sectionTag = $get('section_tag', '');
    $sectionTitle = $get('section_title', '');
    $sectionDesc = $get('section_desc', '');
    $countLabel = $get('count_label', '');

    $projects = is_array($data['projects'] ?? null) ? $data['projects'] : [];
@endphp

@if(!empty($projects))
<section class="py-space-8 sm:py-space-12 max-w-max-content-width mx-auto px-gutter-md sm:px-gutter-lg w-full" id="portfolio">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-space-4 mb-space-6 sm:mb-space-8">
        <div>
            @if($sectionTag)
                <div class="flex items-center gap-space-2 text-primary font-label-xs text-label-xs uppercase tracking-widest font-semibold mb-space-1">
                    <span class="material-symbols-outlined text-base">work</span>
                    <span>{{ $sectionTag }}</span>
                </div>
            @endif
            <h2 class="text-2xl sm:text-3xl lg:text-4xl text-on-surface font-bold tracking-tight break-words">
                {{ $sectionTitle }}
            </h2>
            @if($sectionDesc)
                <p class="font-body-md text-body-md text-on-surface-variant mt-1 leading-relaxed">
                    {{ $sectionDesc }}
                </p>
            @endif
        </div>
        @if($countLabel)
            <div class="flex items-center gap-space-2 shrink-0">
                <span class="font-label-xs text-label-xs text-on-surface-variant bg-surface-container px-3 py-1 rounded-full">
                    {{ $countLabel }}
                </span>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-space-6">
        @foreach($projects as $project)
            @php
                $pTitle = is_array($project['title'] ?? null) ? ($project['title'][$locale] ?? $project['title']['sr'] ?? $project['title']['en'] ?? '') : ($project['title'] ?? '');
                $pDesc = is_array($project['description'] ?? null) ? ($project['description'][$locale] ?? $project['description']['sr'] ?? $project['description']['en'] ?? '') : ($project['description'] ?? '');
                $pNote = is_array($project['case_study_note'] ?? null) ? ($project['case_study_note'][$locale] ?? $project['case_study_note']['sr'] ?? $project['case_study_note']['en'] ?? '') : ($project['case_study_note'] ?? '');
                $tags = is_string($project['tags'] ?? '') ? array_filter(array_map('trim', explode(',', $project['tags']))) : (is_array($project['tags'] ?? []) ? $project['tags'] : []);

                $projectUrl = !empty($project['project_url'])
                    ? (str_starts_with($project['project_url'], 'http') || str_starts_with($project['project_url'], '/') ? $project['project_url'] : url("/{$locale}/" . $project['project_url']))
                    : '#';
            @endphp
            <div class="group rounded-2xl bg-surface-container-lowest p-4 sm:p-space-5 border border-surface-container-high/60 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <a href="{{ $projectUrl }}" class="block rounded-xl overflow-hidden h-48 sm:h-60 bg-surface-container relative">
                        @if(!empty($project['image_url']))
                            <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" alt="{{ $pTitle }}" src="{{ $project['image_url'] }}"/>
                        @else
                            <div class="w-full h-full flex items-center justify-center text-outline">
                                <span class="material-symbols-outlined text-4xl">image</span>
                            </div>
                        @endif
                        <div class="absolute top-3 right-3 flex gap-1">
                            @if(!empty($project['languages_badge']))
                                <span class="font-label-xs text-label-xs bg-surface-container-lowest/90 backdrop-blur-sm text-on-surface px-space-2 py-0.5 rounded font-semibold shadow-sm">
                                    {{ $project['languages_badge'] }}
                                </span>
                            @endif
                            @if(!empty($project['category']))
                                <span class="font-label-xs text-label-xs bg-primary-fixed text-on-primary-fixed px-space-2 py-0.5 rounded font-semibold">
                                    {{ $project['category'] }}
                                </span>
                            @endif
                        </div>
                    </a>
                    <div class="pt-space-4">
                        @if(!empty($project['client_year']))
                            <div class="flex items-center gap-space-2 text-outline font-label-xs text-label-xs uppercase tracking-wider mb-1">
                                <span>{{ $project['client_year'] }}</span>
                            </div>
                        @endif
                        <h3 class="text-lg sm:text-xl font-semibold text-on-surface group-hover:text-primary transition-colors break-words">
                            <a href="{{ $projectUrl }}" class="hover:underline">
                                {{ $pTitle }}
                            </a>
                        </h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-1 leading-relaxed break-words">
                            {{ $pDesc }}
                        </p>
                    </div>
                </div>
                <div class="pt-space-4 mt-space-4 border-t border-surface-container flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex flex-wrap gap-1">
                        @foreach($tags as $t)
                            <span class="font-code-sm text-code-sm bg-surface-container px-space-2 py-0.5 rounded text-on-surface-variant">
                                {{ $t }}
                            </span>
                        @endforeach
                    </div>
                    <a href="{{ $projectUrl }}" class="inline-flex items-center gap-1 text-primary font-label-sm text-label-sm font-semibold hover:underline shrink-0">
                        <span>{{ __('blocks.view_details') }}</span>
                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif
