<?php

// Set a URL only for a documented catalog feed whose owner has permitted this use.
// Competitor website URLs are NOT feed endpoints. All integrations default to disabled.
return [
    'admin_push_enabled'=>env('IMPORTER_ADMIN_PUSH_ENABLED',false),
    'firebase_web'=>[
        'apiKey'=>env('FCM_WEB_API_KEY',''),
        'appId'=>env('FCM_WEB_APP_ID',''),
        'messagingSenderId'=>env('FCM_WEB_SENDER_ID',''),
        'vapidKey'=>env('FCM_WEB_VAPID_KEY',''),
    ],
    'health_checks_enabled'=>env('IMPORTER_HEALTH_CHECKS_ENABLED',false),
    // Optional permissioned factual-metadata browsing; separate from licensed media feeds.
    'websites'=>[
        'donghuastream'=>['host'=>'donghuastream.org','catalog'=>'/anime/','pagination'=>true,'authorized'=>env('IMPORTER_DONGHUASTREAM_WEB_AUTHORIZED',false),'media_authorized'=>env('IMPORTER_DONGHUASTREAM_MEDIA_AUTHORIZED',false)],
        'animexin'=>['host'=>'animexin.dev','catalog'=>'/anime/','pagination'=>true,'authorized'=>env('IMPORTER_ANIMEXIN_WEB_AUTHORIZED',false),'media_authorized'=>env('IMPORTER_ANIMEXIN_MEDIA_AUTHORIZED',false)],
        'anime4i'=>['host'=>'anime4i.com','catalog'=>'/anime','pagination'=>true,'authorized'=>env('IMPORTER_ANIME4I_WEB_AUTHORIZED',false),'media_authorized'=>env('IMPORTER_ANIME4I_MEDIA_AUTHORIZED',false)],
        'lucifer'=>['host'=>'luciferdonghua.org','catalog'=>'/anime/','pagination'=>true,'authorized'=>env('IMPORTER_LUCIFER_WEB_AUTHORIZED',false),'media_authorized'=>env('IMPORTER_LUCIFER_MEDIA_AUTHORIZED',false)],
        // Series path observed; catalog index and dynamic episode markup are not verified.
        'animecube'=>['host'=>'animecube.live','catalog'=>null,'pagination'=>false,'authorized'=>env('IMPORTER_ANIMECUBE_WEB_AUTHORIZED',false)],
    ],
    'feeds'=>[
        'donghuastream'=>['url'=>env('IMPORTER_DONGHUASTREAM_FEED'),'authorized'=>env('IMPORTER_DONGHUASTREAM_AUTHORIZED',false)],
        'animexin'=>['url'=>env('IMPORTER_ANIMEXIN_FEED'),'authorized'=>env('IMPORTER_ANIMEXIN_AUTHORIZED',false)],
        'animecube'=>['url'=>env('IMPORTER_ANIMECUBE_FEED'),'authorized'=>env('IMPORTER_ANIMECUBE_AUTHORIZED',false)],
        'anime4i'=>['url'=>env('IMPORTER_ANIME4I_FEED'),'authorized'=>env('IMPORTER_ANIME4I_AUTHORIZED',false)],
        'lucifer'=>['url'=>env('IMPORTER_LUCIFER_FEED'),'authorized'=>env('IMPORTER_LUCIFER_AUTHORIZED',false)],
        'licensed'=>['url'=>env('IMPORTER_LICENSED_FEED'),'authorized'=>env('IMPORTER_LICENSED_AUTHORIZED',false)],
    ],
];
