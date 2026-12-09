<?php
return [
    'registration_enabled'=>(bool)env('MEMBER_REGISTRATION_ENABLED',false),
    'account_mail_enabled'=>(bool)env('ACCOUNT_MAIL_ENABLED',false),
    'fcm_enabled'=>(bool)env('FCM_ENABLED',false),
    'fcm_project_id'=>env('FCM_PROJECT_ID',''),
    'fcm_credentials_path'=>env('FCM_CREDENTIALS_PATH',''),
    'analytics_enabled'=>(bool)env('ANALYTICS_ENABLED',true),
    'ads_enabled'=>(bool)env('ADS_ENABLED',false),
];
