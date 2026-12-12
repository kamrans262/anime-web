<?php

// Set a URL only for a documented catalog feed whose owner has permitted this use.
// Competitor website URLs are NOT feed endpoints. Licensed feeds default to disabled. The four configured websites support authorized media discovery.
return [
    'admin_push_enabled'=>env('IMPORTER_ADMIN_PUSH_ENABLED',false),
    'firebase_web'=>[
        'apiKey'=>env('FCM_WEB_API_KEY',''),
        'appId'=>env('FCM_WEB_APP_ID',''),
        'messagingSenderId'=>env('FCM_WEB_SENDER_ID',''),
        'vapidKey'=>env('FCM_WEB_VAPID_KEY',''),
    ],
    'cooldown_min'=>(int)env('IMPORTER_COOLDOWN_MIN',5),
    'cooldown_max'=>(int)env('IMPORTER_COOLDOWN_MAX',10),
    'health_checks_enabled'=>env('IMPORTER_HEALTH_CHECKS_ENABLED',false),
    // Public factual-metadata browsing is available by default, subject to robots and access policy. Media reuse remains separate.
    'websites'=>[
        'donghuaworld'=>['host'=>'donghuaworld.com','catalog'=>'/anime/','pagination'=>true,'series_prefix'=>'/anime/','series_suffix'=>'/','query'=>['order'=>'update','post_type'=>'anime'],'authorized'=>env('IMPORTER_DONGHUAWORLD_WEB_AUTHORIZED',true),'media_authorized'=>env('IMPORTER_DONGHUAWORLD_MEDIA_AUTHORIZED',true)],
        'chineseanimetv'=>['host'=>'chineseanimetv.com','catalog'=>'/anime-list','pagination'=>false,'series_prefix'=>'/anime/','series_suffix'=>'','authorized'=>env('IMPORTER_CHINESEANIMETV_WEB_AUTHORIZED',true),'media_authorized'=>env('IMPORTER_CHINESEANIMETV_MEDIA_AUTHORIZED',true)],
        // The public homepage was observable; a paginated catalog endpoint was not verified.
        'donghua4k'=>['host'=>'donghua4k.net','catalog'=>'/','pagination'=>false,'series_prefix'=>'/anime/','series_suffix'=>'/','authorized'=>env('IMPORTER_DONGHUA4K_WEB_AUTHORIZED',true),'media_authorized'=>env('IMPORTER_DONGHUA4K_MEDIA_AUTHORIZED',true)],
        'animexin'=>['host'=>'animexin.dev','catalog'=>'/anime/','pagination'=>true,'series_prefix'=>'/','series_suffix'=>'/','query'=>['order'=>'update'],'authorized'=>env('IMPORTER_ANIMEXIN_WEB_AUTHORIZED',true),'media_authorized'=>env('IMPORTER_ANIMEXIN_MEDIA_AUTHORIZED',true)],
    ],
    // Separate licensed feeds remain optional. Retired websites cannot be scanned.
    'feeds'=>[
        'donghuaworld'=>['url'=>env('IMPORTER_DONGHUAWORLD_FEED'),'authorized'=>env('IMPORTER_DONGHUAWORLD_AUTHORIZED',false)],
        'chineseanimetv'=>['url'=>env('IMPORTER_CHINESEANIMETV_FEED'),'authorized'=>env('IMPORTER_CHINESEANIMETV_AUTHORIZED',false)],
        'donghua4k'=>['url'=>env('IMPORTER_DONGHUA4K_FEED'),'authorized'=>env('IMPORTER_DONGHUA4K_AUTHORIZED',false)],
        'animexin'=>['url'=>env('IMPORTER_ANIMEXIN_FEED'),'authorized'=>env('IMPORTER_ANIMEXIN_AUTHORIZED',false)],
        'licensed'=>['url'=>env('IMPORTER_LICENSED_FEED'),'authorized'=>env('IMPORTER_LICENSED_AUTHORIZED',false)],
    ],
];
