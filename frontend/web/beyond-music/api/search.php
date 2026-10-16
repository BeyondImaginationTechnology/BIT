<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

function music_fetch_json(string $url): ?array {
    $body = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'BeyondMusicWeb/1.2 (Beyond Imagination Technology)',
        ]);
        $result = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (is_string($result) && $status >= 200 && $status < 300) {
            $body = $result;
        }
    }
    if ($body === null && filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $result = @file_get_contents($url, false, stream_context_create([
            'http' => [
                'timeout' => 10,
                'user_agent' => 'BeyondMusicWeb/1.2 (Beyond Imagination Technology)'
            ]
        ]));
        if (is_string($result)) {
            $body = $result;
        }
    }
    if ($body === null) return null;
    $decoded = json_decode($body, true);
    return is_array($decoded) ? $decoded : null;
}

function clean_music_id(string $id): string {
    $clean = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $id));
    return trim($clean, '-');
}

$query = trim((string)($_GET['q'] ?? ''));
$station = trim((string)($_GET['station'] ?? ''));
$providerFilter = strtolower(trim((string)($_GET['provider'] ?? 'all')));
$page = max(1, (int)($_GET['page'] ?? 1));

// If station selected without explicit query, map station to search query
if ($query === '' && $station !== '') {
    $stationMap = [
        'focus' => 'chill lo-fi ambient instrumental',
        'calm' => 'peaceful meditation piano ambient',
        'energy' => 'electronic synthwave upbeat dance',
        'kids' => 'kids nursery songs playful acoustic',
        'lofi' => 'lofi study beats chill instrumental',
        'mixtapes' => 'hip hop underground mixtape instrumentals',
    ];
    $query = $stationMap[$station] ?? 'ambient lo-fi';
}

if ($query === '') {
    $query = 'lo-fi beats chill instrumental';
}

if (strlen($query) > 120) {
    $query = substr($query, 0, 120);
}

$tracks = [];
$summaries = [];

// 1. Search Internet Archive (General Open Audio)
$shouldSearchArchive = ($providerFilter === 'all' || $providerFilter === 'archive');
if ($shouldSearchArchive) {
    $safeWords = preg_replace('/[^\pL\pN\s\-\'".]/u', ' ', $query);
    $safeWords = trim((string)preg_replace('/\s+/', ' ', (string)$safeWords));
    $archiveQuery = 'mediatype:audio AND (licenseurl:* OR collection:opensource_audio OR subject:"public domain") AND (' . $safeWords . ')';
    $archiveParams = http_build_query([
        'q' => $archiveQuery,
        'fl[]' => ['identifier', 'title', 'creator', 'licenseurl', 'description'],
        'sort[]' => $page % 2 === 0 ? 'random' : 'downloads desc',
        'rows' => 6,
        'page' => $page,
        'output' => 'json'
    ]);
    
    $archiveData = music_fetch_json('https://archive.org/advancedsearch.php?' . $archiveParams);
    $docs = $archiveData['response']['docs'] ?? [];
    $archiveCount = 0;
    
    foreach ($docs as $doc) {
        $identifier = preg_replace('/[^A-Za-z0-9_.-]/', '', (string)($doc['identifier'] ?? ''));
        if ($identifier === '') continue;
        
        $meta = music_fetch_json('https://archive.org/metadata/' . rawurlencode($identifier));
        if (!$meta || empty($meta['files'])) continue;
        
        $creator = $doc['creator'] ?? 'Open Archive';
        if (is_array($creator)) $creator = implode(', ', array_map('strval', $creator));
        
        foreach ($meta['files'] as $file) {
            $name = (string)($file['name'] ?? '');
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, ['mp3', 'm4a', 'wav', 'ogg', 'aac'], true)) continue;
            
            $fileUrl = 'https://archive.org/download/' . rawurlencode($identifier) . '/' . rawurlencode($name);
            $duration = isset($file['length']) ? (int)round((float)$file['length']) : null;
            $cleanTitle = preg_replace('/\.[a-z0-9]+$/i', '', $name);
            
            $tracks[] = [
                'id' => clean_music_id($identifier . '-' . $name),
                'title' => !empty($doc['title']) ? (string)$doc['title'] : $cleanTitle,
                'artist' => (string)$creator,
                'album' => (string)($meta['metadata']['title'] ?? 'Internet Archive'),
                'durationSeconds' => $duration,
                'mood' => $station ?: 'focus',
                'streamURL' => $fileUrl,
                'downloadURL' => $fileUrl,
                'artworkURL' => 'https://archive.org/services/img/' . rawurlencode($identifier),
                'sourceURL' => 'https://archive.org/details/' . rawurlencode($identifier),
                'licenseNote' => (string)($doc['licenseurl'] ?? 'Open Archive License'),
                'providerName' => 'Internet Archive',
            ];
            $archiveCount++;
            break; // take best file per doc
        }
        if ($archiveCount >= 5) break;
    }
    if ($archiveCount > 0) {
        $summaries[] = 'Archive ' . $archiveCount;
    }
}

// 2. Search Internet Archive Mixtapes
$shouldSearchMixtapes = ($providerFilter === 'all' || $providerFilter === 'mixtapes');
if ($shouldSearchMixtapes) {
    $mixtapeQuery = 'mediatype:audio AND collection:hiphopmixtapes AND (' . trim(preg_replace('/[^\pL\pN\s\-\'".]/u', ' ', $query)) . ')';
    $mixtapeParams = http_build_query([
        'q' => $mixtapeQuery,
        'fl[]' => ['identifier', 'title', 'creator', 'licenseurl'],
        'sort[]' => 'downloads desc',
        'rows' => 5,
        'page' => $page,
        'output' => 'json'
    ]);
    
    $mixtapeData = music_fetch_json('https://archive.org/advancedsearch.php?' . $mixtapeParams);
    $docs = $mixtapeData['response']['docs'] ?? [];
    $mixtapeCount = 0;
    
    foreach ($docs as $doc) {
        $identifier = preg_replace('/[^A-Za-z0-9_.-]/', '', (string)($doc['identifier'] ?? ''));
        if ($identifier === '') continue;
        
        $meta = music_fetch_json('https://archive.org/metadata/' . rawurlencode($identifier));
        if (!$meta || empty($meta['files'])) continue;
        
        $creator = $doc['creator'] ?? 'Mixtape Vault';
        if (is_array($creator)) $creator = implode(', ', array_map('strval', $creator));
        
        $fileCount = 0;
        foreach ($meta['files'] as $file) {
            $name = (string)($file['name'] ?? '');
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, ['mp3', 'm4a', 'wav'], true)) continue;
            
            $fileUrl = 'https://archive.org/download/' . rawurlencode($identifier) . '/' . rawurlencode($name);
            $duration = isset($file['length']) ? (int)round((float)$file['length']) : null;
            $cleanTitle = preg_replace('/\.[a-z0-9]+$/i', '', $name);
            
            $tracks[] = [
                'id' => clean_music_id($identifier . '-' . $name),
                'title' => $cleanTitle,
                'artist' => (string)$creator,
                'album' => (string)($doc['title'] ?? 'Hip-Hop Mixtape Archive'),
                'durationSeconds' => $duration,
                'mood' => 'energy',
                'streamURL' => $fileUrl,
                'downloadURL' => $fileUrl,
                'artworkURL' => 'https://archive.org/services/img/' . rawurlencode($identifier),
                'sourceURL' => 'https://archive.org/details/' . rawurlencode($identifier),
                'licenseNote' => 'Mixtape Archive Stream',
                'providerName' => 'Mixtape Archive',
            ];
            $mixtapeCount++;
            $fileCount++;
            if ($fileCount >= 2) break;
        }
        if ($mixtapeCount >= 6) break;
    }
    if ($mixtapeCount > 0) {
        $summaries[] = 'Mixtapes ' . $mixtapeCount;
    }
}

// 3. Search Audius
$shouldSearchAudius = ($providerFilter === 'all' || $providerFilter === 'audius');
if ($shouldSearchAudius) {
    $audiusUrl = 'https://api.audius.co/v1/tracks/search?' . http_build_query([
        'query' => $query,
        'limit' => 8,
        'offset' => max(0, $page - 1) * 8,
        'has_downloads' => 'true'
    ]);
    $audiusData = music_fetch_json($audiusUrl);
    $audiusItems = $audiusData['data'] ?? [];
    $audiusCount = 0;
    
    if (is_array($audiusItems)) {
        foreach ($audiusItems as $item) {
            $trackId = (string)($item['id'] ?? '');
            if ($trackId === '') continue;
            
            $isStreamable = !empty($item['is_streamable']);
            $isDownloadable = !empty($item['is_downloadable']) && empty($item['is_download_gated']);
            
            $streamURL = $isStreamable ? "https://api.audius.co/v1/tracks/{$trackId}/stream" : null;
            $downloadURL = $isDownloadable ? "https://api.audius.co/v1/tracks/{$trackId}/download" : null;
            if (!$streamURL && !$downloadURL) continue;
            
            $artworks = $item['artwork'] ?? [];
            $artworkURL = $artworks['1000x1000'] ?? $artworks['480x480'] ?? $artworks['150x150'] ?? null;
            
            $tracks[] = [
                'id' => clean_music_id('audius-' . $trackId),
                'title' => html_entity_decode((string)($item['title'] ?? 'Untitled Track')),
                'artist' => html_entity_decode((string)($item['user']['name'] ?? $item['user']['handle'] ?? 'Audius Artist')),
                'album' => (string)($item['genre'] ?? 'Audius Music'),
                'durationSeconds' => (int)($item['duration'] ?? 0),
                'mood' => $station ?: 'focus',
                'streamURL' => $streamURL ?: $downloadURL,
                'downloadURL' => $downloadURL ?: $streamURL,
                'artworkURL' => $artworkURL,
                'sourceURL' => 'https://audius.co' . ($item['permalink'] ?? ''),
                'licenseNote' => (string)($item['license'] ?? ($downloadURL ? 'Downloadable via Audius' : 'Streaming via Audius')),
                'providerName' => 'Audius',
            ];
            $audiusCount++;
        }
    }
    if ($audiusCount > 0) {
        $summaries[] = 'Audius ' . $audiusCount;
    }
}

// 4. Search ccMixter
$shouldSearchCCMixter = ($providerFilter === 'all' || $providerFilter === 'ccmixter');
if ($shouldSearchCCMixter) {
    $ccUrl = 'https://ccmixter.org/api/query?' . http_build_query([
        'search' => $query,
        'f' => 'json',
        'limit' => 8,
        'offset' => max(0, $page - 1) * 8
    ]);
    $ccData = music_fetch_json($ccUrl);
    $ccCount = 0;
    
    if (is_array($ccData)) {
        foreach ($ccData as $upload) {
            if (!is_array($upload)) continue;
            $uploadId = (int)($upload['upload_id'] ?? 0);
            $files = $upload['files'] ?? [];
            $audioFile = null;
            foreach ($files as $file) {
                if (!empty($file['download_url'])) {
                    $audioFile = $file;
                    break;
                }
            }
            if (!$audioFile) continue;
            
            $downloadUrl = (string)($audioFile['download_url'] ?? '');
            if ($downloadUrl === '') continue;
            
            $artist = !empty($upload['user_real_name']) ? (string)$upload['user_real_name'] : (string)($upload['user_name'] ?? 'ccMixter Creator');
            $duration = null;
            if (!empty($audioFile['file_format_info']['ps'])) {
                $parts = explode(':', (string)$audioFile['file_format_info']['ps']);
                if (count($parts) === 2) {
                    $duration = ((int)$parts[0] * 60) + (int)$parts[1];
                }
            }
            
            $tracks[] = [
                'id' => clean_music_id('ccmixter-' . $uploadId . '-' . ($audioFile['file_id'] ?? '1')),
                'title' => html_entity_decode((string)($upload['upload_name'] ?? 'ccMixter Sound')),
                'artist' => html_entity_decode($artist),
                'album' => 'ccMixter Remix Vault',
                'durationSeconds' => $duration,
                'mood' => $station ?: 'calm',
                'streamURL' => $downloadUrl,
                'downloadURL' => $downloadUrl,
                'artworkURL' => null,
                'sourceURL' => (string)($upload['file_page_url'] ?? 'https://ccmixter.org'),
                'licenseNote' => (string)($upload['license_name'] ?? 'Creative Commons'),
                'providerName' => 'ccMixter',
            ];
            $ccCount++;
        }
    }
    if ($ccCount > 0) {
        $summaries[] = 'ccMixter ' . $ccCount;
    }
}

// Deduplicate and balance results
$deduped = [];
$seen = [];
foreach ($tracks as $track) {
    $sig = strtolower($track['title'] . '::' . ($track['artist'] ?? ''));
    if (isset($seen[$track['id']]) || isset($seen[$sig])) continue;
    $seen[$track['id']] = true;
    $seen[$sig] = true;
    $deduped[] = $track;
}

echo json_encode([
    'ok' => true,
    'query' => $query,
    'station' => $station,
    'page' => $page,
    'total' => count($deduped),
    'providerSummaries' => $summaries,
    'tracks' => $deduped
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
