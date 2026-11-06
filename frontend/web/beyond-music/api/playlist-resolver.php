<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

function playlist_fetch_url(string $url): ?string {
    $body = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        ]);
        $result = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (is_string($result) && $status >= 200 && $status < 400) {
            $body = $result;
        }
    }
    if ($body === null && filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 12,
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
            ]
        ]);
        $result = @file_get_contents($url, false, $ctx);
        if (is_string($result)) $body = $result;
    }
    return $body;
}

$input = json_decode(file_get_contents('php://input') ?: '', true) ?: [];
$url = trim((string)($input['url'] ?? $_GET['url'] ?? ''));

if ($url === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please provide a playlist link.']);
    exit;
}

// 1. Detect Spotify Playlist or Album
if (preg_match('#spotify\.com/(?:intl-[a-z]{2}/)?(playlist|album|track)/([a-zA-Z0-9]+)#i', $url, $matches)) {
    $type = strtolower($matches[1]);
    $id = $matches[2];
    
    // Use Spotify oEmbed to fetch official title & artwork
    $oembedUrl = 'https://open.spotify.com/oembed?url=' . urlencode("https://open.spotify.com/{$type}/{$id}");
    $oembedJson = playlist_fetch_url($oembedUrl);
    $oembedData = $oembedJson ? json_decode($oembedJson, true) : null;
    
    $title = $oembedData['title'] ?? ucfirst($type);
    $thumbnail = $oembedData['thumbnail_url'] ?? null;
    
    // Fetch HTML page to scrape tracks from Spotify pre-rendered markup or meta tags
    $embedPageUrl = "https://open.spotify.com/embed/{$type}/{$id}";
    $embedHtml = playlist_fetch_url($embedPageUrl) ?: '';
    
    $tracks = [];
    
    // Attempt 1: Extract __NEXT_DATA__ or Spotify entity json
    if (preg_match('#<script id="(?:__NEXT_DATA__|initial-state)" type="application/json">(.+?)</script>#is', $embedHtml, $jsonMatch)) {
        $state = json_decode($jsonMatch[1], true);
        $entity = $state['props']['pageProps']['state']['data']['entity'] ?? $state['data']['entity'] ?? null;
        if ($entity && !empty($entity['trackList'])) {
            foreach ($entity['trackList'] as $t) {
                $tracks[] = [
                    'title' => (string)($t['title'] ?? $t['name'] ?? ''),
                    'artist' => (string)($t['subtitle'] ?? $t['artists'][0]['name'] ?? 'Spotify Artist'),
                    'durationSeconds' => isset($t['duration']) ? (int)round($t['duration'] / 1000) : null,
                ];
            }
        }
    }
    
    // Attempt 2: Fallback to og:description / meta or regular track regex in embed HTML
    if (empty($tracks) && preg_match_all('#<div class="[^"]*track-name[^"]*">([^<]+)</div>.*?<div class="[^"]*artist-name[^"]*">([^<]+)</div>#is', $embedHtml, $tMatches, PREG_SET_ORDER)) {
        foreach ($tMatches as $tm) {
            $tracks[] = [
                'title' => trim(html_entity_decode($tm[1])),
                'artist' => trim(html_entity_decode($tm[2])),
                'durationSeconds' => null
            ];
        }
    }
    
    // Attempt 3: If single track
    if (empty($tracks) && $type === 'track') {
        $tracks[] = [
            'title' => $title,
            'artist' => 'Spotify Artist',
            'durationSeconds' => null
        ];
    }

    echo json_encode([
        'ok' => true,
        'platform' => 'spotify',
        'type' => $type,
        'id' => $id,
        'title' => $title,
        'thumbnail' => $thumbnail,
        'source_url' => "https://open.spotify.com/{$type}/{$id}",
        'embed_url' => "https://open.spotify.com/embed/{$type}/{$id}",
        'tracks' => $tracks,
        'track_count' => count($tracks)
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Detect Apple Music Playlist, Album, or Song
if (preg_match('#music\.apple\.com/([a-z]{2})/([a-z-]+)/([^/]+)/([a-zA-Z0-9.-]+)#i', $url, $matches) || preg_match('#music\.apple\.com/([a-z]{2})/album/([^/]+)/([0-9]+)#i', $url, $matches)) {
    $html = playlist_fetch_url($url);
    if (!$html) {
        http_response_code(502);
        echo json_encode(['ok' => false, 'error' => 'Unable to reach Apple Music page.']);
        exit;
    }
    
    // Extract metadata
    $title = 'Apple Music Playlist';
    $thumbnail = null;
    if (preg_match('#<meta property="og:title" content="([^"]+)"#i', $html, $m)) {
        $title = html_entity_decode($m[1]);
    }
    if (preg_match('#<meta property="og:image" content="([^"]+)"#i', $html, $m)) {
        $thumbnail = $m[1];
    }
    
    // Parse tracks from schema.org / MusicPlaylist ld+json
    $tracks = [];
    if (preg_match_all('#<script type="application/ld\+json"[^>]*>(.+?)</script>#is', $html, $ldMatches)) {
        foreach ($ldMatches[1] as $rawLd) {
            $data = json_decode($rawLd, true);
            if (!is_array($data)) continue;
            
            // Check for MusicPlaylist or MusicAlbum
            $items = $data['track'] ?? $data['tracks'] ?? [];
            if (!empty($items)) {
                foreach ($items as $item) {
                    $tracks[] = [
                        'title' => (string)($item['name'] ?? ''),
                        'artist' => (string)($item['byArtist']['name'] ?? $item['author']['name'] ?? 'Apple Music Artist'),
                        'durationSeconds' => null
                    ];
                }
            }
        }
    }
    
    // Embed URL for Apple Music player widget
    $embedUrl = preg_replace('#^https://music\.apple\.com#i', 'https://embed.music.apple.com', $url);

    echo json_encode([
        'ok' => true,
        'platform' => 'apple',
        'title' => $title,
        'thumbnail' => $thumbnail,
        'source_url' => $url,
        'embed_url' => $embedUrl,
        'tracks' => $tracks,
        'track_count' => count($tracks)
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode([
    'ok' => false,
    'error' => 'Unrecognized link. Please paste a valid Spotify (open.spotify.com/playlist/...) or Apple Music (music.apple.com/playlist/...) link.'
]);
