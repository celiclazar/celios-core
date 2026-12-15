<?php

return [
    'section_title' => 'SEO i OpenGraph',
    'section_description' => 'Meta naslov, opis za pretraživače, slika za deljenje na društvenim mrežama i kontrola indeksiranja.',

    'meta_title' => 'SEO naslov (Meta Title)',
    'meta_title_helper' => 'Preporučeno 50–60 karaktera. Ako je prazno, koristi se naslov sadržaja.',
    'meta_description' => 'SEO opis (Meta Description)',
    'meta_description_helper' => 'Preporučeno 120–160 karaktera. Prikazuje se u Google rezultatima pretrage.',

    'og_image' => 'Slika za deljenje (OpenGraph / Twitter)',
    'og_image_helper' => 'Preporučena dimenzija 1200×630 px. Ako nije postavljena, koristi se istaknuta slika ili podrazumevana slika brenda.',

    'canonical_url' => 'Custom Canonical URL',
    'canonical_url_helper' => 'Opciono. Ostavite prazno da se koristi automatski URL stranice.',
    'canonical_url_placeholder' => 'https://example.com/... ili /putanja',

    'noindex' => 'Sakrij od pretraživača (noindex)',
    'noindex_helper' => 'Dodaje robots noindex i automatski isključuje iz sitemap.xml.',
    'nofollow' => 'Ne prati linkove (nofollow)',
    'nofollow_helper' => 'Dodaje robots nofollow direktivu.',
    'exclude_from_sitemap' => 'Isključi iz sitemap.xml',
    'exclude_from_sitemap_helper' => 'Sakriva URL iz XML sitemapa bez dodavanja noindex taga.',

    'serp_preview' => 'Google pregled rezultata (SERP Preview)',
    'serp_no_description' => 'Unesite SEO opis da biste kontrolisali kako se stranica prikazuje u rezultatima pretrage.',
    'chars_count' => ':count / :recommended kar.',
];
