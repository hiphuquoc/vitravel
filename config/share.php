<?php

return [
    'default_image' => env('SHARE_DEFAULT_IMAGE', 'https://storage.googleapis.com/vitravelnet/projects/culaocham/stays/crawler-gallery/bk-5-coconut-homestay-gallery-1.webp'),
    'public_origin' => env('SHARE_PUBLIC_ORIGIN', 'https://vitravel.net'),
    'quality' => 82,
    'allowed_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('SHARE_ALLOWED_HOSTS', ''))))),
];
