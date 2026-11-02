<?php
declare(strict_types=1);

/**
 * IndexNow Batch Submitter for Beyond Imagination Technology
 * Submits updated site URLs to Microsoft Bing, Yandex, Naver, and Seznam.
 */

$key = '87e16713bcb748c7bea3ac0ad71c4c35';
$host = 'beyondimagination.co.technology';
$keyLocation = 'https://beyondimagination.co.technology/' . $key . '.txt';

$sitemapPath = dirname(__DIR__) . '/frontend/web/sitemap.xml';
if (!is_file($sitemapPath)) {
    echo "[IndexNow] Error: sitemap.xml not found at {$sitemapPath}\n";
    exit(1);
}

$xmlContent = file_get_contents($sitemapPath);
$urls = [];
if (preg_match_all('#<loc>(https://[^<]+)</loc>#i', $xmlContent, $matches)) {
    $urls = array_values(array_unique($matches[1]));
}

if (empty($urls)) {
    echo "[IndexNow] No URLs found in sitemap.xml\n";
    exit(1);
}

echo "[IndexNow] Found " . count($urls) . " URLs to submit for host: {$host}\n";

$payload = [
    'host' => $host,
    'key' => $key,
    'keyLocation' => $keyLocation,
    'urlList' => $urls
];

$jsonPayload = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

$endpoints = [
    'https://api.indexnow.org/indexnow',
    'https://www.bing.com/indexnow'
];

foreach ($endpoints as $endpoint) {
    echo "[IndexNow] Submitting to {$endpoint}...\n";
    
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonPayload,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json; charset=utf-8',
            'User-Agent: BeyondImagination-IndexNow/1.0'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        echo "  [Error] {$error}\n";
    } elseif ($httpCode === 200 || $httpCode === 202) {
        echo "  [Success] HTTP {$httpCode}: Submitted successfully!\n";
    } else {
        echo "  [Response] HTTP {$httpCode}: " . ($response ?: 'No response body') . "\n";
    }
}

echo "[IndexNow] Done.\n";
