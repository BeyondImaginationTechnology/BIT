<?php
declare(strict_types=1);

/**
 * First-party public clients. These clients never receive a client secret;
 * native authorization is protected with PKCE and an exact callback scheme.
 */
return [
    'beyond-music-ios' => [
        'name' => 'Beyond Music for Apple',
        'app_slug' => 'beyond-music',
        'scheme' => 'beyondmusic',
        'scopes' => ['profile:read', 'email:read', 'wallet:read'],
    ],
    'beyond-tv-ios' => [
        'name' => 'Beyond TV for Apple',
        'app_slug' => 'beyond-tv',
        'scheme' => 'beyondtv',
        'scopes' => ['profile:read', 'email:read', 'watchlist:write'],
    ],
    'french-quest-ios' => [
        'name' => 'French Quest for Apple',
        'app_slug' => 'beyond-french',
        'scheme' => 'frenchquest',
        'scopes' => ['profile:read', 'email:read', 'progress:read', 'progress:write', 'trivia:play'],
    ],
    'beyond-french-ios' => [
        'name' => 'Beyond French for Apple',
        'app_slug' => 'beyond-french',
        'scheme' => 'beyondfrench',
        'scopes' => ['profile:read', 'email:read', 'progress:read', 'progress:write', 'trivia:play', 'account:delete'],
    ],
    'beyond-french-android' => [
        'name' => 'Beyond French for Android',
        'app_slug' => 'beyond-french',
        'scheme' => 'beyondfrenchandroid',
        'scopes' => ['profile:read', 'email:read', 'progress:read', 'progress:write', 'trivia:play', 'account:delete'],
    ],
    'daily-breath-ios' => [
        'name' => 'DailyBreath for Apple',
        'app_slug' => 'dailybreath',
        'scheme' => 'dailybreath',
        'scopes' => ['profile:read', 'email:read', 'streaks:write', 'account:delete'],
    ],
    'jaguar-ios' => [
        'name' => 'Llama Jaguar for Apple',
        'app_slug' => 'jaguar',
        'scheme' => 'jaguar',
        'scopes' => ['profile:read'],
    ],
    'jaguar-android' => [
        'name' => 'Llama Jaguar for Android',
        'app_slug' => 'jaguar',
        'scheme' => 'jaguarandroid',
        'scopes' => ['profile:read'],
    ],
    'beyond-pay-ios' => [
        'name' => 'Beyond Pay Wallet for Apple',
        'app_slug' => 'beyond-wallet',
        'scheme' => 'beyondpay',
        'scopes' => ['profile:read', 'email:read', 'wallet:read', 'wallet:write', 'account:delete'],
    ],
    'beyond-kitchen-ios' => [
        'name' => 'Beyond Kitchen for Apple',
        'app_slug' => 'beyond-kitchen',
        'scheme' => 'beyondkitchen',
        'scopes' => ['profile:read', 'email:read', 'wallet:read', 'wallet:write', 'account:delete'],
    ],
    'beyond-webs-ios' => [
        'name' => 'Beyond Webs VPS for Apple',
        'app_slug' => 'beyond-webs',
        'scheme' => 'beyondwebs',
        'scopes' => ['profile:read', 'email:read', 'vps:manage', 'account:delete'],
    ],
    'beyond-webs-android' => [
        'name' => 'Beyond Webs VPS for Android',
        'app_slug' => 'beyond-webs',
        'scheme' => 'beyondwebsandroid',
        'scopes' => ['profile:read', 'email:read', 'vps:manage', 'account:delete'],
    ],
    'beyond-phone-ios' => [
        'name' => 'Beyond Phone for Apple',
        'app_slug' => 'beyond-phone',
        'scheme' => 'beyondphone',
        'scopes' => ['profile:read', 'email:read', 'telecom:use', 'account:delete'],
    ],
    'beyond-phone-android' => [
        'name' => 'Beyond Phone for Android',
        'app_slug' => 'beyond-phone',
        'scheme' => 'beyondphoneandroid',
        'scopes' => ['profile:read', 'email:read', 'telecom:use', 'account:delete'],
    ],
    'beyond-messages-ios' => [
        'name' => 'Beyond Messages for Apple',
        'app_slug' => 'beyond-messages',
        'scheme' => 'beyondmessages',
        'scopes' => ['profile:read', 'email:read', 'telecom:use', 'account:delete'],
    ],
    'beyond-messages-android' => [
        'name' => 'Beyond Messages for Android',
        'app_slug' => 'beyond-messages',
        'scheme' => 'beyondmessagesandroid',
        'scopes' => ['profile:read', 'email:read', 'telecom:use', 'account:delete'],
    ],
    'beyond-math-ios' => [
        'name' => 'Beyond Math for Apple',
        'app_slug' => 'beyond-math',
        'scheme' => 'beyondmath',
        'scopes' => ['profile:read', 'email:read', 'progress:read', 'progress:write', 'wallet:read', 'wallet:write', 'account:delete'],
    ],
];
