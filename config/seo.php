<?php

return [
    // Fail closed: explicitly enable only after production content and SEO checks.
    'indexing_enabled' => (bool) env('SEO_INDEXING_ENABLED', false),
    'public_host' => env('SEO_PUBLIC_HOST', ''),
];
