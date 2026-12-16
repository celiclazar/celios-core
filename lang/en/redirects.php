<?php

return [
    'section_title' => 'Redirect Rule',
    'section_description' => 'Configure a URL redirect (301/302) or mark a removed URL as 410 Gone.',

    'source_path' => 'Source Path',
    'source_path_helper' => 'Normalized path starting with / (e.g. /old-page or /en/old-page). Query strings are ignored when matching.',
    'target_url' => 'Target URL',
    'target_url_helper' => 'Relative path (/new-page) or full http(s):// URL. Not used for 410 Gone.',

    'status_code' => 'Status Code',
    'status_301' => '301 — Permanent Redirect',
    'status_302' => '302 — Temporary Redirect',
    'status_410' => '410 — Gone (Removed)',

    'is_active' => 'Active',
    'is_active_helper' => 'Disable to pause this redirect without deleting it.',
    'is_automatic' => 'Created Automatically',
    'is_automatic_helper' => 'Enabled when the system auto-created this redirect after a slug change.',

    'origin' => 'Origin',
    'origin_automatic' => 'Auto',
    'origin_manual' => 'Manual',

    'hits_count' => 'Hits',
    'last_hit_at' => 'Last Hit',

    'import_csv' => 'Import CSV',
    'import_csv_heading' => 'Import Redirects from CSV',
    'import_csv_description' => 'Upload a CSV file or paste lines in format: source_path,target_url,status_code (status defaults to 301).',
    'csv_file' => 'CSV File',
    'csv_text' => 'Or Paste CSV Rows',
    'overwrite_existing' => 'Overwrite existing redirects with the same source path',
    'import_empty' => 'No CSV content provided.',
    'import_completed' => 'CSV Import Finished',
    'import_summary' => 'Created: :created, Updated: :updated, Skipped: :skipped.',

    'error_invalid_status' => 'Status code must be 301, 302, or 410.',
    'error_invalid_source' => 'Please enter a valid source path.',
    'error_reserved_source' => 'Reserved system paths (/, /admin, /api, /livewire, etc.) cannot be redirected.',
    'error_duplicate_source' => 'A redirect for this source path already exists.',
    'error_invalid_target' => 'Target URL must be a valid root-relative path (/...) or http(s):// URL.',
    'error_self_redirect' => 'Source path and target URL cannot point to the same path.',
    'error_redirect_loop' => 'This rule would create an infinite redirect loop.',
];
