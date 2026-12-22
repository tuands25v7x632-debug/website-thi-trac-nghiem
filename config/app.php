<?php
return [
 'name'=>env('APP_NAME','Thi trắc nghiệm'), 'env'=>env('APP_ENV','production'),
 'debug'=>(bool)env('APP_DEBUG',false), 'url'=>env('APP_URL','http://localhost'),
 'timezone'=>'UTC', 'locale'=>env('APP_LOCALE','vi'), 'fallback_locale'=>'en',
 'faker_locale'=>'vi_VN', 'cipher'=>'AES-256-CBC', 'key'=>env('APP_KEY'),
 'previous_keys'=>[], 'maintenance'=>['driver'=>'file','store'=>'database'],
];
