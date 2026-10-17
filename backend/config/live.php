<?php
declare(strict_types=1);
/* Protected live configuration. Keep beside public_html. */
return array (
  'app' => 
  array (
    'name' => 'Beyond Imagination Technology',
    'env' => 'production',
    'debug' => false,
    'url' => 'https://beyondimagination.co.technology',
    'asset_url' => 'https://beyondimagination.co.technology',
    'timezone' => 'America/Vancouver',
    'locale' => 'en',
    'fallback_locale' => 'en',
    'google_maps_api_key' => 'AIzaSyC7rWCsM8O1dSAf_1817b6tQDAIVSLg9RI',
    'maintenance_mode' => false,
  ),
  'database' => 
  array (
    'driver' => 'mysql',
    'host' => 'sdb-84.hosting.stackcp.net',
    'port' => 3306,
    'name' => 'BeyondImagination-3530393677b6',
    'user' => 'beyondadmin',
    'pass' => 'ZatchBell232$',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'persistent' => false,
    'connect_timeout' => 10,
    'ssl_ca' => '',
    'options' => 
    array (
      3 => 2,
      19 => 2,
      20 => false,
    ),
  ),
  'smtp' => 
  array (
    'host' => 'smtp.beyondimagination.co.technology',
    'port' => 465,
    'secure' => 'ssl',
    'auth' => true,
    'user' => 'noreply@beyondimagination.co.technology',
    'username' => 'noreply@beyondimagination.co.technology',
    'pass' => 'knowledge232',
    'from' => 'noreply@beyondimagination.co.technology',
    'from_name' => 'Beyond Imagination',
    'reply_to' => 'support@beyondimagination.co.technology',
    'timeout' => 15,
    'verify_peer' => true,
    'verify_peer_name' => true,
    'allow_self_signed' => false,
  ),
  'oauth' => 
  array (
    'google' => 
    array (
      'client_id' => '214111770670-2qvp160873r2si1dv579flbug9sj1unh.apps.googleusercontent.com',
      'client_secret' => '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',
    ),
    'instagram' => 
    array (
      'app_id' => '',
      'app_secret' => '',
      'graph_version' => 'v23.0',
    ),
    'github' => 
    array (
      'client_id' => 'Ov23liCkkBC4ZIKG6eZJ',
      'client_secret' => 'd8f112662f295194d8d8f05ad12ec66efbc37a05',
    ),
    'apple' => 
    array (
      'client_id' => 'beyond-id.technology.co.beyondimagination',
      'client_secret' => 'eyJhbGciOiJFUzI1NiIsImtpZCI6IkZBSFhZM1FGNzcifQ.eyJpc3MiOiJGSzlRTTNWVU5IIiwiaWF0IjoxNzkwMTg5ODU1LCJleHAiOjE4MDU3NDE4NTUsImF1ZCI6Imh0dHBzOi8vYXBwbGVpZC5hcHBsZS5jb20iLCJzdWIiOiJiZXlvbmQtaWQudGVjaG5vbG9neS5jby5iZXlvbmRpbWFnaW5hdGlvbiJ9.UVITi9WyObVFmjbQhWtgoJEEL-nYoKM9RG6gV3O3n3gFu4fL0dm5kcLy7WhSvqIMTQd1lU4YoTFPjGSurRTsbw
',
    ),
    'x' => 
    array (
      'client_id' => 'RjVtYnR2ZTBoY3pDblduUWRDTzY6MTpjaQ',
      'client_secret' => 'LNodZqXBEAVserS7DpEZn6OrdzaFwyn2YJShZMvVs1NFNCEnWM',
    ),
  ),
  'stripe' => 
  array (
    'public_key' => 'pk_live_51TowoPD5dbTEz20Yasn4FeKNIJdunJfyfB7CbLI2Is8JGcrq7WALw9d4rTmoFblUR7cey3oRQZhW0hTxrDff2q8o00JercR7MI',
    'secret_key' => 'mk_1TowoYD5dbTEz20YET5XwDHt',
    'webhook_secret' => '',
    'academy_webhook_secret' => '',
    'academy_price_id' => 'price_1UGMrGD5dbTEz20YOfZVa5JQ',
    'currency' => 'cad',
    'api_version' => '',
    'success_url' => 'https://beyondimagination.co.technology/checkout/success',
    'cancel_url' => 'https://beyondimagination.co.technology/checkout/cancel',
    'billing_portal_return_url' => 'https://beyondimagination.co.technology/account/billing',
  ),
  'media' => 
  array (
  ),
  'security' => 
  array (
    'jaguar_nonce_secret' => 'efb2a6392838b4a51d3fb77bed5dc0a869dedea3638918ec6e997fca9009c4c5',
  ),
  'session' => 
  array (
    'name' => 'beyond_session',
    'driver' => 'files',
    'lifetime' => 7200,
    'path' => '/',
    'domain' => '',
    'secure' => true,
    'http_only' => true,
    'same_site' => 'Lax',
  ),
  'cors' => 
  array (
    'allowed_origins' => 
    array (
      0 => 'https://beyondimagination.co.technology',
    ),
    'allowed_methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
      2 => 'PUT',
      3 => 'PATCH',
      4 => 'DELETE',
      5 => 'OPTIONS',
    ),
    'allowed_headers' => 
    array (
      0 => 'Accept',
      1 => 'Authorization',
      2 => 'Content-Type',
      3 => 'Origin',
      4 => 'X-CSRF-Token',
      5 => 'X-Requested-With',
    ),
    'exposed_headers' => 
    array (
    ),
    'allow_credentials' => true,
    'max_age' => 86400,
  ),
  'storage' => 
  array (
    'driver' => 'local',
    'root' => '/home/sites/42b/a/a9823859bb/beyondimagination.co.technology/var/storage',
    'public_url' => 'https://beyondimagination.co.technology/storage',
    'max_upload_bytes' => 20971520,
    'allowed_image_types' => 
    array (
      0 => 'image/jpeg',
      1 => 'image/png',
      2 => 'image/webp',
      3 => 'image/gif',
    ),
    'allowed_document_types' => 
    array (
      0 => 'application/pdf',
      1 => 'text/plain',
      2 => 'application/msword',
      3 => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ),
  ),
  'voice' => 
  array (
    'provider' => 'openai',
    'api_key' => 'sk_36587ed4a4a15263be6e2563997876ad22304fc0ac1ae1b9',
    'model_id' => 'eleven_v3',
    'openai_voice' => 'coral',
    'timeout' => 60,
    'voices' => 
    array (
      'en-US' => 'hpp4J3VqNfWAUOO0d1Us',
      'fr-FR' => 'FL0d5832ACnJkBaedeKX',
      'fr-CA' => 'hpp4J3VqNfWAUOO0d1Us',
      'es-ES' => 'hpp4J3VqNfWAUOO0d1Us',
      'ht-HT' => 'PEjMkBnSB6492eADs4Ew',
      'en-JM' => 'mrDMz4sYNCz18XYFpmyV',
      'ln-CD' => 'hpp4J3VqNfWAUOO0d1Us',
      'he-IL' => '',
      'ar-SA' => '',
      'it-IT' => '',
      'de-DE' => '',
      'ru-RU' => '',
      'pt-PT' => '',
    ),
  ),
  'narration' => 
  array (
    'default_provider' => 'openai',
    'timeout' => 90,
    'max_input_characters' => 10000,
    'openai' => 
    array (
      'api_key' => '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',
      'base_url' => 'https://api.openai.com/v1',
      'model' => 'gpt-4o-mini-tts',
      'response_format' => 'mp3',
      'voices' => 
      array (
        'en-US' => 'coral',
        'fr-FR' => 'coral',
        'fr-CA' => 'coral',
        'es-ES' => 'coral',
        'ht-HT' => 'coral',
        'en-JM' => 'coral',
      ),
    ),
    'elevenlabs' => 
    array (
      'api_key' => 'sk_36587ed4a4a15263be6e2563997876ad22304fc0ac1ae1b9',
      'base_url' => 'https://api.elevenlabs.io/v1',
      'model' => 'eleven_v3',
      'output_format' => 'mp3_44100_128',
      'voices' => 
      array (
        'en-US' => 'hpp4J3VqNfWAUOO0d1Us',
        'fr-FR' => 'FL0d5832ACnJkBaedeKX',
        'fr-CA' => 'hpp4J3VqNfWAUOO0d1Us',
        'es-ES' => 'hpp4J3VqNfWAUOO0d1Us',
        'ht-HT' => 'PEjMkBnSB6492eADs4Ew',
        'en-JM' => 'mrDMz4sYNCz18XYFpmyV',
        'ln-CD' => 'hpp4J3VqNfWAUOO0d1Us',
        'he-IL' => '',
        'ar-SA' => '',
        'it-IT' => '',
        'de-DE' => '',
        'ru-RU' => '',
        'pt-PT' => '',
      ),
      'character_voices' => 
      array (
        'pablo' => '00uevfcKk0GtPlbU69ZH',
        'chris' => 'Z6T21S2OyYi1iLYXumk4',
      ),
    ),
    'azure' => 
    array (
      'api_key' => 'FGOlQhJ3VZJ7GAERm3ya5SDwlCOww4SOqt33s4xabCM8vYut56ddJQQJ99CGACBsN54XJ3w3AAAYACOG5Gyx',
      'region' => 'canadacentral',
      'endpoint' => '',
      'output_format' => 'audio-24khz-48kbitrate-mono-mp3',
      'voices' => 
      array (
        'en-US' => 'en-US-AvaMultilingualNeural',
        'fr-FR' => 'fr-FR-VivienneMultilingualNeural',
        'fr-CA' => 'fr-FR-VivienneMultilingualNeural',
        'es-ES' => 'es-ES-ElviraNeural',
        'ht-HT' => 'fr-FR-VivienneMultilingualNeural',
        'en-JM' => 'en-US-AvaMultilingualNeural',
        'it-IT' => 'it-IT-IsabellaNeural',
        'de-DE' => 'de-DE-KatjaNeural',
        'ru-RU' => 'ru-RU-SvetlanaNeural',
        'pt-PT' => 'pt-PT-RaquelNeural',
        'ar-MA' => 'ar-MA-MounaNeural',
        'ar-EG' => 'ar-EG-ShakirNeural',
        'sw-KE' => 'sw-KE-ZuriNeural',
      ),
    ),
  ),
  'ai' => 
  array (
    'google' => 
    array (
      'imagen_api_key' => 'AQ.Ab8RN6JuIs9vBiv_qDXby3aOfs5QAszTq9ePItYIp90pTYVZHw',
      'imagen_model' => 'gemini-3.1-flash-image',
      'timeout' => 90,
      'azure_image' => 
      array (
        'api_key' => '6HINU4SN5FmaigXlCLIyZtVFF2H0BWSxsAixdywIsuKAmsaCuO4KJQQJ99CHACYeBjFXJ3w3AAAAACOGr84K',
        'endpoint' => 'https://beyond-image-generator.services.ai.azure.com',
        'model' => 'MAI-Image-2.5',
        'width' => 768,
        'height' => 1365,
      ),
    ),
    'openai' => 
    array (
      'api_key' => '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',
      'base_url' => 'https://api.openai.com/v1',
      'organization' => '',
      'project' => '',
      'quick_model' => 'gpt-4.1-mini',
      'advanced_model' => 'gpt-4.1',
      'timeout' => 90,
      'max_output_tokens' => 4096,
    ),
    'daily_request_limit' => 100,
    'per_minute_request_limit' => 10,
    'azure_image' => 
    array (
      'endpoint' => '',
      'model' => 'MAI-Image-2.5',
    ),
    'azure_translator' => 
    array (
      'api_key' => 'CV8WsSdOtiLs56JXRDAaVvI9AMWpXCP51Exe1nCB3RACdLsoVLOnJQQJ99CHACULyCpXJ3w3AAAbACOGUqoF',
      'endpoint' => 'https://api.cognitive.microsofttranslator.com',
      'region' => 'global',
    ),
  ),
  'rate_limits' => 
  array (
    'login_attempts' => 5,
    'login_window_seconds' => 900,
    'api_requests_per_minute' => 60,
    'password_reset_attempts' => 3,
  ),
  'logging' => 
  array (
    'level' => 'warning',
    'path' => '/home/sites/42b/a/a9823859bb/beyondimagination.co.technology/var/storage/logs/app.log',
    'max_files' => 14,
    'include_context' => true,
  ),
  'cache' => 
  array (
    'driver' => 'files',
    'prefix' => 'beyond_',
    'ttl' => 3600,
    'path' => '/home/sites/42b/a/a9823859bb/beyondimagination.co.technology/var/storage/cache',
  ),
  'queue' => 
  array (
    'driver' => 'database',
    'retry_after' => 90,
    'max_attempts' => 3,
  ),
  'music' => 
  array (
    'jamendo' => 
    array (
      'application' => 'Beyond Music',
      'client_id' => '3ed5d059',
      'client_secret' => '7e8a3a209cbcdf8ab8acfdb9ec098312',
      'redirect_url' => '',
      'platform' => 'ios',
      'usage' => 'Non-commercial',
      'home_page' => 'https://beyondimagination.co.technology',
      'state' => 'live',
      'plan' => 'Read & write',
    ),
    'youtube' => 
    array (
      'data_api_key' => 'AIzaSyAaq0e_qMeeXMRp9R56u7qK-oiy6XecHLE',
      'audio_api_base_url' => '54.245.130.87',
        'oauth_client_id' => '214111770670-kf64lsg2lvm9dk39aep327o6fj3o3ffr.apps.googleusercontent.com',
        'oauth_client_secret' => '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',
        'oauth_refresh_token' => '',
        'channel_id' => '',
    ),
  ),
  'remotion' => 
  array (
    'bridge_url' => 'https://render.beyondimagination.co.technology',
    'bridge_token' => '721672e72153c128f24dd9b4aaeab8747049d46c49eae320007243f9dc06c299',
  ),
        'jaguar' =>
    array (
        'draw_runtime_url' => 'https://beyondimaginationtechnology--jaguar-draw-v0-5-jaguar-draw-api.modal.run',
        'runtime_url' => 'https://beyondimaginationtechnology--llama-jaguar-v0-2-jaguar-api.modal.run',
        'runtime_token' => '70ff06386bd316ebc915812f16bb850da6cd2d7660ba96cbc2beec81e2fe8471',
                'gemini_api_key' => 'AQ.Ab8RN6JuIs9vBiv_qDXby3aOfs5QAszTq9ePItYIp90pTYVZHw',
        'gemini_model' => 'gemini-2.5-flash',
    ),
        'security' => array(
                    'jwt_secret' => '5f5648c157bb0fa9c5698e43f946ebacf1e88ee006c685a45d294fcf7644c93f83f5cb58db6e6caea236dba859fbf4e7',
                            'api_issuer' => 'https://beyondimagination.co.technology/beyond-id',
                                ),
    'dailybreath' => array(
                'local_worker_token' => 'dbtv_wkr_K4fX8rM2qV7nC5tH9pL3sW6yD1aJ0uE4bG7zR2kN',
                    ),
    'beyond_webs' => array(
        'provisioner_url' => 'https://beyond-webs-provisioner-214111770670.northamerica-northeast2.run.app',
        'provisioner_secret' => '1502538b65478aef4cf8d91bdc8f5441d1dabb7864006000e5717d034ba515a8',
        'gateway_origin' => 'https://beyond-webs-gateway-214111770670.northamerica-northeast2.run.app',
        'gateway_ticket_secret' => 'e50e3d6a8d8c848ba472e44c2325c5263b9b6fdddcf5944f3d1aa8c47c625339',
        'gateway_shared_secret' => 'af629783cc82dfd1f5be025b8ffba43c2a99aa87155eaf3ebbb5a14da399555b',
        'start_enabled' => true,
        'billing_enabled' => true,
        'profile_rates_json' => '{"Launch":{"amount":"0.50","currency":"USD"},"Build":{"amount":"1.00","currency":"USD"},"Power":{"amount":"2.50","currency":"USD"}}',
    ),
);
                    