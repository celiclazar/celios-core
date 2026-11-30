@php
    $sectionId = isset($data['section_id']) ? (int) $data['section_id'] : 0;
    $visitedSections = isset($visitedSections) && is_array($visitedSections) ? $visitedSections : [];
    $sectionDepth = isset($sectionDepth) ? (int) $sectionDepth : 0;

    $canRenderSection = $sectionId > 0
        && $sectionDepth < 5
        && ! in_array($sectionId, $visitedSections, true);

    $sectionModel = $canRenderSection ? \Celios\Core\Models\Section::find($sectionId) : null;
@endphp

@if($sectionModel && $sectionModel->is_active)
    @include('components.sections.section', [
        'section' => $sectionModel,
        'visitedSections' => array_merge($visitedSections, [(int) $sectionModel->id]),
        'sectionDepth' => $sectionDepth + 1,
    ])
@endif
