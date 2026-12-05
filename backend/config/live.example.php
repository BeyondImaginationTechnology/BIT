<?php
declare(strict_types=1);
/* Example configuration template. Copy to live.php and populate with actual credentials. */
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
    'google_maps_api_key' => 'YOUR_GOOGLE_MAPS_API_KEY',
    'maintenance_mode' => false,
  ),
  'database' => 
  array (
    'driver' => 'mysql',
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'YOUR_DATABASE_NAME',
    'user' => 'YOUR_DATABASE_USER',
    'pass' => 'YOUR_DATABASE_PASSWORD',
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
    'host' => 'smtp.example.com',
    'port' => 465,
    'secure' => 'ssl',
    'auth' => true,
    'user' => 'noreply@example.com',
    'username' => 'noreply@example.com',
    'pass' => 'YOUR_SMTP_PASSWORD',
    'from' => 'noreply@example.com',
    'from_name' => 'Beyond Imagination',
    'reply_to' => 'support@example.com',
    'timeout' => 15,
    'verify_peer' => true,
    'verify_peer_name' => true,
    'allow_self_signed' => false,
  ),
  'oauth' => 
  array (
    'google' => 
    array (
      'client_id' => 'YOUR_GOOGLE_CLIENT_ID',
      'client_secret' => 'YOUR_GOOGLE_CLIENT_SECRET',
    ),
    'instagram' => 
    array (
      'app_id' => '',
      'app_secret' => '',
      'graph_version' => 'v23.0',
    ),
    'github' => 
    array (
      'client_id' => 'YOUR_GITHUB_CLIENT_ID',
      'client_secret' => 'YOUR_GITHUB_CLIENT_SECRET',
    ),
    'apple' => 
    array (
      'client_id' => 'YOUR_APPLE_CLIENT_ID',
      'client_secret' => 'YOUR_APPLE_CLIENT_SECRET_JWT',
    ),
    'x' => 
    array (
      'client_id' => 'YOUR_X_CLIENT_ID',
      'client_secret' => 'YOUR_X_CLIENT_SECRET',
    ),
  ),
  'stripe' => 
  array (
    'public_key' => 'YOUR_STRIPE_PUBLIC_KEY',
    'secret_key' => 'YOUR_STRIPE_SECRET_KEY',
    'webhook_secret' => '',
    'academy_webhook_secret' => '',
    'academy_price_id' => '',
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
    'jaguar_nonce_secret' => 'YOUR_JAGUAR_NONCE_SECRET',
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
    'root' => '/path/to/storage',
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
    'api_key' => 'YOUR_VOICE_API_KEY',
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
      'api_key' => 'YOUR_OPENAI_API_KEY',
      'base_url' => 'https://api.openai.com/v1',
      'model' => 'gpt-4o-mini-tts',
      'response_format' => 'mp3',
      'voices' => 
      array (
        'en-US' => 'coral',
        'fr-FR' => 'coral',
        'fr-CA' => 'coral',
        'es-ES' => 'echo',
        'ht-HT' => 'coral',
        'en-JM' => 'coral',
      ),
    ),
    'elevenlabs' => 
    array (
      'api_key' => 'YOUR_ELEVENLABS_API_KEY',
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
      'api_key' => 'YOUR_AZURE_API_KEY',
      'region' => 'canadacentral',
      'endpoint' => '',
      'output_format' => 'audio-24khz-48kbitrate-mono-mp3',
      'voices' => 
      array (
        'en-US' => 'en-US-AvaMultilingualNeural',
        'fr-FR' => 'fr-FR-VivienneMultilingualNeural',
        'fr-CA' => 'fr-FR-VivienneMultilingualNeural',
        'es-ES' => 'es-ES-AlvaroNeural',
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
      'imagen_api_key' => 'YOUR_IMAGEN_API_KEY',
      'imagen_model' => 'gemini-3.1-flash-image',
      'timeout' => 90,
      'azure_image' => 
      array (
        'api_key' => 'YOUR_AZURE_IMAGE_API_KEY',
        'endpoint' => 'https://beyond-image-generator.services.ai.azure.com',
        'model' => 'MAI-Image-2.5',
        'width' => 768,
        'height' => 1365,
      ),
    ),
    'openai' => 
    array (
      'api_key' => 'YOUR_OPENAI_API_KEY',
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
      'api_key' => 'YOUR_AZURE_TRANSLATOR_KEY',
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
    'path' => '/path/to/storage/logs/app.log',
    'max_files' => 14,
    'include_context' => true,
  ),
  'cache' => 
  array (
    'driver' => 'files',
    'prefix' => 'beyond_',
    'ttl' => 3600,
    'path' => '/path/to/storage/cache',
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
      'client_id' => 'YOUR_JAMENDO_CLIENT_ID',
      'client_secret' => 'YOUR_JAMENDO_CLIENT_SECRET',
      'redirect_url' => '',
      'platform' => 'ios',
      'usage' => 'Non-commercial',
      'home_page' => 'https://beyondimagination.co.technology',
      'state' => 'live',
      'plan' => 'Read & write',
    ),
    'youtube' => 
    array (
      'data_api_key' => 'YOUR_YOUTUBE_DATA_API_KEY',
      'audio_api_base_url' => '',
      'oauth_client_id' => 'YOUR_YOUTUBE_OAUTH_CLIENT_ID',
      'oauth_client_secret' => 'YOUR_YOUTUBE_OAUTH_CLIENT_SECRET',
      'oauth_refresh_token' => '',
      'channel_id' => '',
    ),
  ),
  'remotion' => 
  array (
    'bridge_url' => 'https://render.beyondimagination.co.technology',
    'bridge_token' => 'YOUR_BRIDGE_TOKEN',
  ),
  'jaguar' => 
  array (
    'draw_runtime_url' => 'https://beyondimaginationtechnology--jaguar-draw-v0-5-jaguar-draw-api.modal.run',
    'runtime_url' => 'https://beyondimaginationtechnology--llama-jaguar-v0-2-jaguar-api.modal.run',
    'runtime_token' => 'YOUR_RUNTIME_TOKEN',
    'gemini_api_key' => 'YOUR_GEMINI_API_KEY',
    'gemini_model' => 'gemini-2.5-flash',
  ),
  'security' => 
  array (
    'jwt_secret' => 'YOUR_JWT_SECRET',
    'api_issuer' => 'https://beyondimagination.co.technology/beyond-id',
  ),
  'dailybreath' => 
  array (
    'local_worker_token' => 'YOUR_LOCAL_WORKER_TOKEN',
  ),
  'beyond_webs' => 
  array (
    'provisioner_url' => 'https://beyond-webs-provisioner-214111770670.northamerica-northeast2.run.app',
    'provisioner_secret' => 'YOUR_PROVISIONER_SECRET',
    'gateway_origin' => 'https://beyond-webs-gateway-214111770670.northamerica-northeast2.run.app',
    'gateway_ticket_secret' => 'YOUR_GATEWAY_TICKET_SECRET',
    'gateway_shared_secret' => 'YOUR_GATEWAY_SHARED_SECRET',
    'start_enabled' => true,
    'billing_enabled' => true,
    'profile_rates_json' => '{"Launch":{"amount":"0.50","currency":"USD"},"Build":{"amount":"1.00","currency":"USD"},"Power":{"amount":"2.50","currency":"USD"}}',
  ),
  'beyond_phone' => 
  array (
    'provider' => 'telnyx',
    'gateway_e164' => '+13102691195',
    'gateway_display' => '+1 (310) 269-1195',
    'telnyx_number_id' => 'YOUR_TELNYX_NUMBER_ID',
    'telnyx_api_key' => 'YOUR_TELNYX_API_KEY',
    'telnyx_connection_id' => 'YOUR_TELNYX_CONNECTION_ID',
    'telnyx_credential_connection_id' => 'YOUR_TELNYX_SIP_CREDENTIAL_CONNECTION_ID',
    'telnyx_outbound_voice_profile_id' => 'YOUR_TELNYX_OUTBOUND_VOICE_PROFILE_ID',
    'telnyx_public_key' => '', // Base64 Ed25519 webhook public key from Telnyx.
    'telnyx_messaging_profile_id' => 'YOUR_TELNYX_MESSAGING_PROFILE_ID',
    'megaesim_api_key' => 'YOUR_MEGAESIM_API_KEY',
    'megaesim_base_url' => 'https://megaesim.com/api/v1',
    'megaesim_mode' => 'live',
    'whatsapp_token' => '',
    'whatsapp_phone_number_id' => '',
    'meta_page_token' => '',
    'meta_verify_token' => 'beyond-meta-verify',
  ),
);
