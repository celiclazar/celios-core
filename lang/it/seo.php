<?php

return [
    'section_title' => 'SEO & OpenGraph',
    'section_description' => 'Meta title, descrizione per i motori di ricerca, immagine social e controllo dell\'indicizzazione.',

    'meta_title' => 'Titolo SEO (Meta Title)',
    'meta_title_helper' => 'Consigliati 50–60 caratteri. Se vuoto, utilizza il titolo del contenuto.',
    'meta_description' => 'Descrizione SEO (Meta Description)',
    'meta_description_helper' => 'Consigliati 120–160 caratteri. Visibile nei risultati di ricerca.',

    'og_image' => 'Immagine Social (OpenGraph / Twitter)',
    'og_image_helper' => 'Consigliata 1200×630 px. Fallback sull\'immagine in evidenza o immagine OG predefinita del brand.',

    'canonical_url' => 'Canonical URL personalizzato',
    'canonical_url_helper' => 'Opzionale. Lascia vuoto per utilizzare l\'URL canonico automatico.',
    'canonical_url_placeholder' => 'https://example.com/... o /percorso',

    'noindex' => 'Nascondi dai motori di ricerca (noindex)',
    'noindex_helper' => 'Aggiunge robots noindex ed esclude automaticamente da sitemap.xml.',
    'nofollow' => 'Non seguire i link (nofollow)',
    'nofollow_helper' => 'Aggiunge la direttiva robots nofollow.',
    'exclude_from_sitemap' => 'Escludi da sitemap.xml',
    'exclude_from_sitemap_helper' => 'Omette questo URL dalla sitemap XML senza impostare noindex.',

    'serp_preview' => 'Anteprima Motori di Ricerca (SERP)',
    'serp_no_description' => 'Aggiungi una meta description per controllare l\'anteprima nei risultati di ricerca.',
    'chars_count' => ':count / :recommended car.',
];
