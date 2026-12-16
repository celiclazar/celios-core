<?php

return [
    'section_title' => 'Pravilo redirekcije',
    'section_description' => 'Podesite preusmeravanje URL-a (301/302) ili označite trajno uklonjen URL kao 410 Gone.',

    'source_path' => 'Izvorna putanja',
    'source_path_helper' => 'Normalizovana putanja koja počinje sa / (npr. /stara-strana ili /en/old-page). Query parametri se ignorišu pri poklapanju.',
    'target_url' => 'Ciljni URL',
    'target_url_helper' => 'Relativna putanja (/nova-strana) ili puni http(s):// URL. Ne koristi se za 410 Gone.',

    'status_code' => 'Status kod',
    'status_301' => '301 — Trajna redirekcija',
    'status_302' => '302 — Privremena redirekcija',
    'status_410' => '410 — Trajno uklonjeno (Gone)',

    'is_active' => 'Aktivna',
    'is_active_helper' => 'Isključite da privremeno pauzirate redirekciju bez brisanja.',
    'is_automatic' => 'Automatski kreirana',
    'is_automatic_helper' => 'Označava da je sistem sam kreirao ovu redirekciju nakon promene sluga.',

    'origin' => 'Izvor',
    'origin_automatic' => 'Auto',
    'origin_manual' => 'Ručno',

    'hits_count' => 'Pogoci',
    'last_hit_at' => 'Poslednji pogodak',

    'import_csv' => 'CSV uvoz',
    'import_csv_heading' => 'Uvoz redirekcija iz CSV-a',
    'import_csv_description' => 'Otpremite CSV fajl ili nalepite redove u formatu: source_path,target_url,status_code (podrazumevano 301).',
    'csv_file' => 'CSV fajl',
    'csv_text' => 'Ili nalepite CSV redove',
    'overwrite_existing' => 'Prepiši postojeće redirekcije sa istom izvornom putanjom',
    'import_empty' => 'Nije unet CSV sadržaj.',
    'import_completed' => 'CSV uvoz završen',
    'import_summary' => 'Kreirano: :created, Ažurirano: :updated, Preskočeno: :skipped.',

    'error_invalid_status' => 'Status kod mora biti 301, 302 ili 410.',
    'error_invalid_source' => 'Unesite ispravnu izvornu putanju.',
    'error_reserved_source' => 'Rezervisane sistemske putanje (/, /admin, /api, /livewire itd.) ne mogu biti preusmerene.',
    'error_duplicate_source' => 'Redirekcija za ovu izvornu putanju već postoji.',
    'error_invalid_target' => 'Ciljni URL mora biti validna relativna putanja (/...) ili http(s):// URL.',
    'error_self_redirect' => 'Izvorna putanja i ciljni URL ne mogu biti isti.',
    'error_redirect_loop' => 'Ovo pravilo bi stvorilo beskonačnu petlju redirekcija.',
];
