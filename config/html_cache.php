<?php

return [
    'enabled' => (bool) env('APP_CACHE_HTML', false),
    'folderSave' => 'public/caches',
    'extension' => 'html',
    'disk' => env('HTML_CACHE_DISK', 'local'),
    'ttl' => (int) env('HTML_CACHE_TTL', 86400),
    'use_gzip' => env('HTML_CACHE_GZIP', true),
    // Gộp khoảng trắng thụt lề của HTML public (giữ nguyên pre/textarea/script/style).
    'compact' => (bool) env('HTML_COMPACT', true),
    // Tự vô hiệu cache của project khi dữ liệu nội dung thay đổi.
    'auto_invalidate' => (bool) env('HTML_CACHE_AUTO_INVALIDATE', true),
    'use_html_min' => false,
    'use_jscss_min' => false,
    'menu_key_prefix' => 'menuMain',
    'vite_entrypoints' => [
        'resources/css/app.css',
        'resources/js/app.js',
    ],
];
