<?php

return [
    'section_title' => 'SEO & OpenGraph',
    'section_description' => 'Meta title, search engine description, social sharing image, and indexing controls.',

    'meta_title' => 'SEO Title (Meta Title)',
    'meta_title_helper' => 'Recommended 50–60 characters. Falls back to the content title when left empty.',
    'meta_description' => 'SEO Description (Meta Description)',
    'meta_description_helper' => 'Recommended 120–160 characters. Shown in search engine snippets.',

    'og_image' => 'Social Share Image (OpenGraph / Twitter)',
    'og_image_helper' => 'Recommended 1200×630 px. Falls back to featured image or brand default OG image.',

    'canonical_url' => 'Custom Canonical URL',
    'canonical_url_helper' => 'Optional override. Leave blank to use the automatic canonical URL.',
    'canonical_url_placeholder' => 'https://example.com/... or /path',

    'noindex' => 'Hide from search engines (noindex)',
    'noindex_helper' => 'Adds robots noindex and automatically excludes from sitemap.xml.',
    'nofollow' => 'Do not follow links (nofollow)',
    'nofollow_helper' => 'Adds the robots nofollow directive.',
    'exclude_from_sitemap' => 'Exclude from sitemap.xml',
    'exclude_from_sitemap_helper' => 'Omits this URL from the XML sitemap without setting noindex.',

    'serp_preview' => 'Search Engine Preview (SERP)',
    'serp_no_description' => 'Add a meta description to control how this page appears in search results.',
    'chars_count' => ':count / :recommended chars',
];
