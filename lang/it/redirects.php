<?php

return [
    'section_title' => 'Regola di Reindirizzamento',
    'section_description' => 'Configura un reindirizzamento URL (301/302) o contrassegna un URL rimosso come 410 Gone.',

    'source_path' => 'Percorso di origine',
    'source_path_helper' => 'Percorso normalizzato che inizia con / (es. /vecchia-pagina o /en/old-page). I parametri query vengono ignorati nel confronto.',
    'target_url' => 'URL di destinazione',
    'target_url_helper' => 'Percorso relativo (/nuova-pagina) o URL http(s):// completo. Non usato per 410 Gone.',

    'status_code' => 'Codice di stato',
    'status_301' => '301 — Reindirizzamento permanente',
    'status_302' => '302 — Reindirizzamento temporaneo',
    'status_410' => '410 — Rimosso definitivamente (Gone)',

    'is_active' => 'Attivo',
    'is_active_helper' => 'Disattiva per mettere in pausa il reindirizzamento senza eliminarlo.',
    'is_automatic' => 'Creato automaticamente',
    'is_automatic_helper' => 'Indica che il sistema ha creato automaticamente questa regola dopo la modifica di uno slug.',

    'origin' => 'Origine',
    'origin_automatic' => 'Auto',
    'origin_manual' => 'Manuale',

    'hits_count' => 'Visite',
    'last_hit_at' => 'Ultima visita',

    'import_csv' => 'Importa CSV',
    'import_csv_heading' => 'Importa reindirizzamenti da CSV',
    'import_csv_description' => 'Carica un file CSV o incolla righe nel formato: source_path,target_url,status_code (default 301).',
    'csv_file' => 'File CSV',
    'csv_text' => 'Oppure incolla le righe CSV',
    'overwrite_existing' => 'Sovrascrivi i reindirizzamenti esistenti con lo stesso percorso di origine',
    'import_empty' => 'Nessun contenuto CSV fornito.',
    'import_completed' => 'Importazione CSV completata',
    'import_summary' => 'Creati: :created, Aggiornati: :updated, Saltati: :skipped.',

    'error_invalid_status' => 'Il codice di stato deve essere 301, 302 o 410.',
    'error_invalid_source' => 'Inserisci un percorso di origine valido.',
    'error_reserved_source' => 'I percorsi di sistema riservati (/, /admin, /api, /livewire, ecc.) non possono essere reindirizzati.',
    'error_duplicate_source' => 'Esiste già un reindirizzamento per questo percorso di origine.',
    'error_invalid_target' => 'L\'URL di destinazione deve essere un percorso relativo (/...) o un URL http(s):// valido.',
    'error_self_redirect' => 'Il percorso di origine e l\'URL di destinazione non possono coincidere.',
    'error_redirect_loop' => 'Questa regola creerebbe un ciclo infinito di reindirizzamenti.',
];
