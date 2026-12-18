<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/movie-art.php';

$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['slug'] ?? '')));
$useCoverFallback = (string)($_GET['fallback'] ?? '') === 'cover';
$catalog = json_decode((string)@file_get_contents(__DIR__ . '/../data/catalog.json'), true) ?: [];
$item = null;
foreach ($catalog as $candidate) {
    if (($candidate['slug'] ?? '') === $slug) {
        $item = $candidate;
        break;
    }
}

if (!is_array($item)) {
    http_response_code(404);
    exit;
}

$poster = beyond_tv_poster_url($item);
if (!$poster && $useCoverFallback) {
    http_response_code(404);
    exit;
}
if (!$poster) {
    $titleText = htmlspecialchars((string)($item['title'] ?? 'Beyond TV'), ENT_XML1, 'UTF-8');
    $yearText = htmlspecialchars((string)($item['year'] ?? ''), ENT_XML1, 'UTF-8');
    $genreText = htmlspecialchars((string)($item['genre'] ?? 'Beyond TV'), ENT_XML1, 'UTF-8');
    header('Content-Type: image/svg+xml; charset=utf-8');
    header('Cache-Control: public, max-age=86400');
    echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 600">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1e1b4b"/><stop offset="100%" stop-color="#090d1f"/></linearGradient></defs>'
        . '<rect width="400" height="600" fill="url(#g)"/>'
        . '<rect x="18" y="18" width="364" height="564" rx="18" fill="none" stroke="rgba(196,181,253,0.35)" stroke-width="2"/>'
        . '<text x="34" y="64" fill="#a78bfa" font-family="Inter,system-ui,sans-serif" font-size="16" font-weight="800" letter-spacing="2">BEYOND TV</text>'
        . '<foreignObject x="34" y="190" width="332" height="260"><div xmlns="http://www.w3.org/1999/xhtml" style="color:#fff;font-family:Inter,system-ui,sans-serif;font-size:32px;font-weight:900;line-height:1.15;">' . $titleText . '</div></foreignObject>'
        . '<text x="34" y="546" fill="#cbd5e1" font-family="Inter,system-ui,sans-serif" font-size="18" font-weight="700">' . $genreText . ($yearText !== '' ? ' · ' . $yearText : '') . '</text>'
        . '</svg>';
    exit;
}

$host = strtolower((string)parse_url((string)$poster, PHP_URL_HOST));
$path = (string)parse_url((string)$poster, PHP_URL_PATH);
$allowedHosts = [
    'image.tmdb.org',
    'm.media-amazon.com',
    'ia.media-imdb.com',
    'api.ratingposterdb.com',
    'archive.org',
    'i.ytimg.com',
    'img.youtube.com',
    'upload.wikimedia.org',
    'static.tvmaze.com',
    'cdn.watchmode.com',
    'is1-ssl.mzstatic.com',
    'is2-ssl.mzstatic.com',
    'is3-ssl.mzstatic.com',
    'is4-ssl.mzstatic.com',
    'is5-ssl.mzstatic.com',
];
$isLocalAsset = $host === '' && preg_match('#^/(?:assets|beyond-tv)/#', $path) === 1;
if (!$poster || (!in_array($host, $allowedHosts, true) && !$isLocalAsset)) {
    header('Cache-Control: no-store');
    http_response_code(404);
    exit;
}

header('Cache-Control: public, max-age=604800, stale-while-revalidate=2592000');
header('Location: ' . $poster, true, 302);
exit;
