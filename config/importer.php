<?php

// Set a URL only for a documented catalog feed whose owner has permitted this use.
// Competitor website URLs are NOT feed endpoints. All integrations default to disabled.
return [
    'health_checks_enabled'=>env('IMPORTER_HEALTH_CHECKS_ENABLED',false),
    'feeds'=>[
        'donghuastream'=>['url'=>env('IMPORTER_DONGHUASTREAM_FEED'),'authorized'=>env('IMPORTER_DONGHUASTREAM_AUTHORIZED',false)],
        'animexin'=>['url'=>env('IMPORTER_ANIMEXIN_FEED'),'authorized'=>env('IMPORTER_ANIMEXIN_AUTHORIZED',false)],
        'animecube'=>['url'=>env('IMPORTER_ANIMECUBE_FEED'),'authorized'=>env('IMPORTER_ANIMECUBE_AUTHORIZED',false)],
        'anime4i'=>['url'=>env('IMPORTER_ANIME4I_FEED'),'authorized'=>env('IMPORTER_ANIME4I_AUTHORIZED',false)],
        'lucifer'=>['url'=>env('IMPORTER_LUCIFER_FEED'),'authorized'=>env('IMPORTER_LUCIFER_AUTHORIZED',false)],
        'licensed'=>['url'=>env('IMPORTER_LICENSED_FEED'),'authorized'=>env('IMPORTER_LICENSED_AUTHORIZED',false)],
    ],
];
