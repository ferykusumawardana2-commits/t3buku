<?php

return [
    // Endpoint Open Library Search API (JSON)
    'base_url' => env('OPENLIBRARY_BASE_URL', 'https://openlibrary.org'),
    'search_path' => '/search.json',

    // Kata kunci default (parameter q) dan jumlah data per halaman
    'default_query' => env('OPENLIBRARY_DEFAULT_QUERY', 'laravel'),
    'limit' => (int) env('OPENLIBRARY_LIMIT', 50),
    'max_limit' => 100,

    // Penanganan timeout dan batas laju (HTTP 429)
    'timeout' => (int) env('OPENLIBRARY_TIMEOUT', 10),          // detik
    'connect_timeout' => (int) env('OPENLIBRARY_CONNECT_TIMEOUT', 5),
    'max_attempts' => (int) env('OPENLIBRARY_MAX_ATTEMPTS', 3),
    'backoff_ms' => (int) env('OPENLIBRARY_BACKOFF_MS', 1000),   // basis exponential backoff
    'max_backoff_ms' => 30000,

    // Open Library meminta User-Agent yang jelas untuk klien otomatis
    'user_agent' => env('OPENLIBRARY_USER_AGENT', 'T3-BookCatalog/1.0 (Laravel)'),
];
