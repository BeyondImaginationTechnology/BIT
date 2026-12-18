<?php
declare(strict_types=1);

/**
 * Syncs Beyond TV catalog.json with real posters and free Tubi / Pluto TV
 * watch_url links via Watchmode API.
 *
 * Usage:
 *   WATCHMODE_API_KEY=your_key php tools/sync-watchmode-posters.php [--limit=400]
 */

$apiKey = getenv('WATCHMODE_API_KEY') ?: ($argv[1] ?? '');
if ($apiKey === '' || str_starts_with($apiKey, '--')) {
    fwrite(STDERR, "Set WATCHMODE_API_KEY env var or pass API key as first argument.\n");
    exit(1);
}

$limit = 400;
foreach ($argv as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int)$m[1]);
    }
}

$catalogPath = dirname(__DIR__) . '/frontend/web/beyond-tv/data/catalog.json';
$catalog = json_decode((string)file_get_contents($catalogPath), true);
if (!is_array($catalog)) {
    fwrite(STDERR, "Failed to read catalog.json\n");
    exit(1);
}

function wm_get_json(string $url): ?array {
    $raw = shell_exec('curl.exe -s ' . escapeshellarg($url));
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

$updated = 0;
$processed = 0;

foreach ($catalog as &$item) {
    if ($processed >= $limit) {
        break;
    }
    if (!empty($item['poster_url']) && !empty($item['trailer_youtube_id']) && !empty($item['user_rating']) && !empty($item['cast'])) {
        continue;
    }
    $title = trim((string)($item['title'] ?? ''));
    if ($title === '') {
        continue;
    }
    $cleanTitle = trim((string)preg_replace('/\s*\((?:19|20)\d{2}\)\s*$/u', '', $title));
    $cleanTitle = trim((string)preg_replace('/\s*[·:]\s*Season\s+\d+.*$/iu', '', $cleanTitle));

    $processed++;
    $searchUrl = 'https://api.watchmode.com/v1/search/?' . http_build_query([
        'apiKey' => $apiKey,
        'search_field' => 'name',
        'search_value' => $cleanTitle,
    ]);
    $searchRes = wm_get_json($searchUrl);
    $wmId = $searchRes['title_results'][0]['id'] ?? null;
    if (!$wmId) {
        $err = $searchRes['statusMessage'] ?? $searchRes['error'] ?? '';
        echo "[-] Not found: {$title}" . ($err ? " ({$err})" : '') . "\n";
        continue;
    }

    $detailsUrl = "https://api.watchmode.com/v1/title/{$wmId}/details/?" . http_build_query([
        'apiKey' => $apiKey,
        'append_to_response' => 'sources,cast_and_crew',
    ]);
    $details = wm_get_json($detailsUrl);
    if (!is_array($details)) {
        continue;
    }

    if (empty($item['poster_url']) && !empty($details['poster'])) {
        $item['poster_url'] = (string)$details['poster'];
    }
    if (!empty($details['plot_overview']) && (empty($item['description']) || str_contains((string)$item['description'], 'Internet Archive collection'))) {
        $item['description'] = (string)$details['plot_overview'];
    }
    if (!empty($details['trailer']) && preg_match('/(?:v=|youtu\.be\/|embed\/)([A-Za-z0-9_-]{11})/', (string)$details['trailer'], $tm)) {
        $item['trailer_youtube_id'] = $tm[1];
    }
    if (!empty($details['user_rating'])) {
        $item['user_rating'] = (float)$details['user_rating'];
    }
    if (!empty($details['critic_score'])) {
        $item['critic_score'] = (int)$details['critic_score'];
    }
    if (!empty($details['cast_and_crew']) && is_array($details['cast_and_crew'])) {
        $castNames = [];
        foreach ($details['cast_and_crew'] as $person) {
            $pName = trim((string)($person['full_name'] ?? $person['name'] ?? ''));
            if ($pName !== '' && !in_array($pName, $castNames, true)) {
                $castNames[] = $pName;
            }
            if (count($castNames) >= 12) break;
        }
        if ($castNames) {
            $item['cast'] = $castNames;
        }
    }

    foreach ((array)($details['sources'] ?? []) as $src) {
        $name = strtolower((string)($src['name'] ?? ''));
        if (str_contains($name, 'tubi') || str_contains($name, 'pluto')) {
            $item['provider'] = str_contains($name, 'tubi') ? 'Tubi' : 'Pluto TV';
            $item['watch_url'] = (string)($src['web_url'] ?? '');
            break;
        }
    }

    $updated++;
    echo "[+] Updated: {$title}" . (!empty($item['provider']) ? " ({$item['provider']})" : '') . "\n";
    usleep(200000);
}
unset($item);

file_put_contents(
    $catalogPath,
    json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
);

echo "Done. Processed {$processed}, updated {$updated} items in catalog.json.\n";
