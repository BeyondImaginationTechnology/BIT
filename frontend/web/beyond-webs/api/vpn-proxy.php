<?php
declare(strict_types=1);

/**
 * Beyond Webs - One-Click Web VPN Proxy Gateway
 * Routes web traffic, embeds, HLS playlists, and media streams through Beyond Webs
 * cloud servers, bypassing local network firewalls and SSL inspection (e.g. Fortinet).
 */

ini_set('display_errors', '0');
error_reporting(0);

$targetUrl = trim((string)($_GET['url'] ?? ''));
$vpnRegions = [
    'toronto'  => ['label' => 'Toronto, CA (northamerica-northeast2)', 'short' => 'Toronto, CA', 'egress' => 'https://beyond-vpn-egress-214111770670.northamerica-northeast2.run.app'],
    'montreal' => ['label' => 'Montréal, CA (northamerica-northeast1)', 'short' => 'Montréal, CA', 'egress' => 'https://beyond-vpn-egress-214111770670.northamerica-northeast1.run.app'],
    'us-east'  => ['label' => 'US East, SC (us-east1)', 'short' => 'US East (SC)', 'egress' => 'https://beyond-vpn-egress-214111770670.us-east1.run.app'],
    'us-west'  => ['label' => 'US West, OR (us-west1)', 'short' => 'US West (OR)', 'egress' => 'https://beyond-vpn-egress-214111770670.us-west1.run.app'],
];
$regionKey = strtolower(trim((string)($_GET['region'] ?? ($_COOKIE['bw_vpn_region'] ?? 'toronto'))));
if (!isset($vpnRegions[$regionKey])) {
    $regionKey = 'toronto';
}
if (isset($_GET['region']) && isset($vpnRegions[$regionKey])) {
    $isHttpsReq = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    setcookie('bw_vpn_region', $regionKey, ['expires' => time() + 86400 * 30, 'path' => '/', 'secure' => $isHttpsReq, 'httponly' => false, 'samesite' => 'Lax']);
}
$activeRegion = $vpnRegions[$regionKey];
$proxyScript = (string)($_SERVER['SCRIPT_NAME'] ?? '/api/vpn-proxy.php');
if ($proxyScript === '' || $proxyScript[0] !== '/') {
    $proxyScript = '/api/vpn-proxy.php';
}

// If no URL provided, render the Web Surfer launcher UI
if ($targetUrl === '') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Beyond Web VPN - Secure Cloud Surfer</title>
      <link rel="stylesheet" href="../assets/overrides.css?v=0.1.2">
      <style>
        body {
          margin: 0;
          padding: 40px 20px;
          background: #110d1f;
          color: #f5f0eb;
          font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
          display: flex;
          align-items: center;
          justify-content: center;
          min-height: 100vh;
          box-sizing: border-box;
        }
        .surfer-card {
          background: #1c1533;
          border: 1px solid rgba(192, 86, 33, 0.4);
          border-radius: 20px;
          padding: 40px;
          max-width: 640px;
          width: 100%;
          box-shadow: 0 20px 50px rgba(0,0,0,0.5);
          text-align: center;
        }
        .surfer-card h1 {
          font-size: 28px;
          margin-bottom: 8px;
          color: #fff;
        }
        .surfer-card p {
          color: #a89f91;
          font-size: 14px;
          line-height: 1.6;
          margin-bottom: 28px;
        }
        .surfer-form {
          display: flex;
          gap: 10px;
          margin-bottom: 24px;
        }
        .surfer-input {
          flex: 1;
          padding: 14px 18px;
          border-radius: 12px;
          border: 1px solid rgba(255,255,255,0.15);
          background: rgba(0,0,0,0.3);
          color: #fff;
          font-size: 15px;
          outline: none;
        }
        .surfer-input:focus {
          border-color: #c05621;
          box-shadow: 0 0 0 3px rgba(192, 86, 33, 0.25);
        }
        .surfer-btn {
          padding: 14px 24px;
          border-radius: 12px;
          border: 0;
          background: linear-gradient(145deg, #c05621, #9c4215);
          color: #fff;
          font-size: 15px;
          font-weight: 700;
          cursor: pointer;
          transition: transform 0.15s ease;
        }
        .surfer-btn:hover {
          transform: translateY(-2px);
        }
        .quick-links {
          display: flex;
          gap: 10px;
          flex-wrap: wrap;
          justify-content: center;
        }
        .quick-link {
          padding: 8px 14px;
          border-radius: 8px;
          background: rgba(255,255,255,0.06);
          color: #d8cbbd;
          text-decoration: none;
          font-size: 13px;
          border: 1px solid rgba(255,255,255,0.08);
          transition: all 0.2s ease;
        }
        .quick-link:hover {
          background: rgba(192, 86, 33, 0.25);
          border-color: #c05621;
          color: #fff;
        }
        .badge-bar {
          display: inline-flex;
          align-items: center;
          gap: 8px;
          padding: 6px 14px;
          border-radius: 999px;
          background: rgba(16, 185, 129, 0.15);
          color: #10b981;
          font-size: 12px;
          font-weight: 700;
          letter-spacing: 0.05em;
          margin-bottom: 20px;
        }
      </style>
    </head>
    <body>
      <div class="surfer-card">
        <div class="badge-bar">
          <span style="width:8px;height:8px;border-radius:50%;background:#10b981;display:inline-block;"></span>
          ONE-CLICK PRE-CONFIGURED WEB VPN ACTIVE
        </div>
        <h1>Beyond Web VPN Surfer</h1>
        <p>Browse any site through Beyond Webs cloud servers. Requests route through clean datacenter egress IPs in Toronto (northamerica-northeast2), bypassing local Fortinet firewalls, network blocks, and SSL inspection.</p>
        <form class="surfer-form" method="GET" action="<?= htmlspecialchars($proxyScript, ENT_QUOTES, 'UTF-8') ?>">
          <select name="region" aria-label="VPN Region" style="padding:14px 12px;border-radius:12px;border:1px solid rgba(255,255,255,0.15);background:rgba(0,0,0,0.4);color:#fff;font-size:14px;outline:none;">
            <?php foreach ($vpnRegions as $rKey => $rInfo): ?>
              <option value="<?= htmlspecialchars($rKey, ENT_QUOTES, 'UTF-8') ?>"<?= $rKey === $regionKey ? ' selected' : '' ?>><?= htmlspecialchars($rInfo['short'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="url" class="surfer-input" placeholder="https://www.playnow.com or any website" value="https://www.playnow.com" required>
          <button type="submit" class="surfer-btn">Surf <span>→</span></button>
        </form>
        <div class="quick-links">
          <a class="quick-link" href="<?= htmlspecialchars($proxyScript, ENT_QUOTES, 'UTF-8') ?>?url=https://www.playnow.com">🎲 PlayNow.com</a>
          <a class="quick-link" href="<?= htmlspecialchars($proxyScript, ENT_QUOTES, 'UTF-8') ?>?url=https://api.ipify.org?format=json">🔍 Check VPN IP</a>
          <a class="quick-link" href="<?= htmlspecialchars($proxyScript, ENT_QUOTES, 'UTF-8') ?>?url=https://duckduckgo.com">🌐 DuckDuckGo</a>
          <a class="quick-link" href="../#vpn">⚙️ VPN Dashboard</a>
        </div>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// Auto-prefix https if missing
if (!preg_match('#^https?://#i', $targetUrl)) {
    $targetUrl = 'https://' . $targetUrl;
}

$parsed = parse_url($targetUrl);
$scheme = strtolower((string)($parsed['scheme'] ?? ''));
$host = strtolower((string)($parsed['host'] ?? ''));

function webs_is_forbidden_host(string $host): bool
{
    if ($host === '' || in_array($host, [
        'localhost', '127.0.0.1', '::1', '0.0.0.0',
        'metadata.google.internal', '169.254.169.254',
    ], true)) {
        return true;
    }
    if (str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return true;
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
    $resolved = @gethostbynamel($host);
    if (is_array($resolved)) {
        foreach ($resolved as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return true;
            }
        }
    }
    return false;
}

if (!in_array($scheme, ['http', 'https'], true) || webs_is_forbidden_host($host)) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>403 Forbidden</h1><p>Access to private or local network resources is restricted.</p>';
    exit;
}

function webs_resolve_url(string $rel, string $base): string
{
    $rel = trim($rel);
    if ($rel === '' || preg_match('~^(?:javascript:|data:|blob:|about:|mailto:|tel:|#)~i', $rel)) {
        return $rel;
    }
    if (str_starts_with($rel, '//')) {
        $baseScheme = parse_url($base, PHP_URL_SCHEME) ?: 'https';
        return $baseScheme . ':' . $rel;
    }
    if (preg_match('#^https?://#i', $rel)) {
        return $rel;
    }
    $p = parse_url($base);
    $scheme = $p['scheme'] ?? 'https';
    $host = $p['host'] ?? '';
    $port = isset($p['port']) ? ':' . $p['port'] : '';
    if (str_starts_with($rel, '?')) {
        $path = $p['path'] ?? '/';
        return "{$scheme}://{$host}{$port}{$path}{$rel}";
    }
    if (str_starts_with($rel, '/')) {
        return "{$scheme}://{$host}{$port}{$rel}";
    }
    $path = $p['path'] ?? '/';
    $dir = str_ends_with($path, '/') ? rtrim($path, '/') : rtrim(str_replace('\\', '/', dirname($path)), '/');
    return "{$scheme}://{$host}{$port}" . ($dir === '' ? '' : $dir) . '/' . ltrim($rel, './');
}

function webs_proxy_url(
    string $url,
    string $base,
    string $proxyScript,
    string $referer = '',
    bool $embed = false,
    bool $xhr = false
): string {
    $trimmed = trim($url);
    if ($trimmed === '' || preg_match('~^(?:javascript:|data:|blob:|about:|mailto:|tel:|#)~i', $trimmed)) {
        return $trimmed;
    }
    if (str_contains($trimmed, 'vpn-proxy.php?')) {
        return $trimmed;
    }
    $abs = webs_resolve_url($trimmed, $base);
    $q = $proxyScript . '?url=' . rawurlencode($abs);
    if ($referer !== '' && preg_match('#^https?://#i', $referer)) {
        $q .= '&ref=' . rawurlencode($referer);
    }
    if ($embed) {
        $q .= '&embed=1';
    }
    if ($xhr) {
        $q .= '&xhr=1';
    }
    return $q;
}

function webs_html_attr_proxy(
    string $rawAttrVal,
    string $base,
    string $proxyScript,
    string $referer = '',
    bool $embed = false
): string {
    $decoded = html_entity_decode($rawAttrVal, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $proxied = webs_proxy_url($decoded, $base, $proxyScript, $referer, $embed);
    return htmlspecialchars($proxied, ENT_QUOTES, 'UTF-8');
}

function webs_rewrite_srcset(string $srcset, string $base, string $proxyScript, string $referer): string
{
    $decoded = html_entity_decode($srcset, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $parts = explode(',', $decoded);
    $out = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        $tokens = preg_split('/\s+/', $part, 2);
        $u = $tokens[0] ?? '';
        $desc = isset($tokens[1]) ? ' ' . $tokens[1] : '';
        $out[] = webs_proxy_url($u, $base, $proxyScript, $referer) . $desc;
    }
    return htmlspecialchars(implode(', ', $out), ENT_QUOTES, 'UTF-8');
}

// Persistent per-browser session cookie jar so upstream CDNs (e.g. Dailymotion ts/v1st/dmvk) match tokens across requests
$sid = (string)($_COOKIE['bw_vpn_sid'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $sid)) {
    $sid = bin2hex(random_bytes(16));
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    setcookie('bw_vpn_sid', $sid, [
        'expires' => time() + 86400 * 7,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
$cookieFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bw_vpn_cookies_' . $sid . '.txt';
if (!is_file($cookieFile)) {
    @touch($cookieFile);
    @chmod($cookieFile, 0600);
}

$reqMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($reqMethod === 'OPTIONS') {
    http_response_code(204);
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, HEAD, OPTIONS');
    header('Access-Control-Allow-Headers: *');
    exit;
}

$isEmbed = !empty($_GET['embed'])
    || strtolower((string)($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '')) === 'iframe';
$isXhr = !empty($_GET['xhr'])
    || (bool)preg_match('#(?:\.m3u8|\.mpd|/player/metadata/|dmcdn\.net|cdndirector\.dailymotion\.com)#i', $targetUrl);

$refUrl = trim((string)($_GET['ref'] ?? ''));
if (!preg_match('#^https?://#i', $refUrl)) {
    $refUrl = '';
}
if ($refUrl === '' && preg_match('#(?:dailymotion\.com|dmcdn\.net|dm-event\.net)$#i', $host)) {
    $refUrl = 'https://geo.dailymotion.com/';
}

$ua = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
if ($ua === '') {
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36';
}

$fwdHeaders = [
    'Accept: ' . (!empty($_SERVER['HTTP_ACCEPT']) ? $_SERVER['HTTP_ACCEPT'] : '*/*'),
    'Accept-Language: en-US,en;q=0.9',
];
if ($refUrl !== '') {
    $fwdHeaders[] = 'Referer: ' . $refUrl;
    if ($isXhr || $reqMethod === 'POST') {
        $rp = parse_url($refUrl);
        if (!empty($rp['scheme']) && !empty($rp['host'])) {
            $rPort = isset($rp['port']) ? ':' . $rp['port'] : '';
            $fwdHeaders[] = 'Origin: ' . $rp['scheme'] . '://' . $rp['host'] . $rPort;
        }
    }
}
if (!empty($_SERVER['HTTP_RANGE'])) {
    $fwdHeaders[] = 'Range: ' . $_SERVER['HTTP_RANGE'];
}
if (!empty($_SERVER['HTTP_IF_RANGE'])) {
    $fwdHeaders[] = 'If-Range: ' . $_SERVER['HTTP_IF_RANGE'];
}
if (!empty($_SERVER['CONTENT_TYPE']) && $reqMethod === 'POST') {
    $fwdHeaders[] = 'Content-Type: ' . $_SERVER['CONTENT_TYPE'];
}

$egressFetchUrl = $activeRegion['egress'] . '/proxy?url=' . rawurlencode($targetUrl);
$fwdHeaders[] = 'X-Beyond-Proxy-Secret: bw_egress_9f4c2a7e8d1b6035a9c4e7f21084d3b6';
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $egressFetchUrl,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 6,
    CURLOPT_TIMEOUT => 180,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    CURLOPT_ENCODING => '',
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_USERAGENT => $ua,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_HTTPHEADER => $fwdHeaders,
]);

if ($reqMethod === 'POST') {
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, (string)file_get_contents('php://input'));
} elseif ($reqMethod === 'HEAD') {
    curl_setopt($ch, CURLOPT_NOBODY, true);
}

$respStatus = 200;
$respHeaders = [];
$headersComplete = false;
$streamDirect = false;
$headersSent = false;
$buffer = '';
$maxRewriteBytes = 12 * 1024 * 1024;

$sendPassthroughHeaders = static function () use (&$respStatus, &$respHeaders, &$headersSent): void {
    if ($headersSent) {
        return;
    }
    $headersSent = true;
    http_response_code($respStatus ?: 200);
    foreach (['content-type', 'content-length', 'content-range', 'accept-ranges', 'etag', 'last-modified', 'cache-control'] as $name) {
        if (isset($respHeaders[$name]) && $respHeaders[$name] !== '') {
            header(ucwords($name, '-') . ': ' . $respHeaders[$name]);
        }
    }
    header_remove('X-Frame-Options');
    header_remove('Content-Security-Policy');
    header_remove('X-Content-Security-Policy');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Expose-Headers: Content-Length, Content-Range, Accept-Ranges');
};

curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($curlHandle, string $line) use (&$respStatus, &$respHeaders, &$headersComplete, &$streamDirect, &$buffer): int {
    $len = strlen($line);
    $trimmed = trim($line);
    if ($trimmed === '') {
        if ($respStatus >= 300 && $respStatus < 400 && isset($respHeaders['location'])) {
            return $len;
        }
        $headersComplete = true;
        $ct = strtolower((string)($respHeaders['content-type'] ?? ''));
        $effUrl = (string)(curl_getinfo($curlHandle, CURLINFO_EFFECTIVE_URL) ?: '');
        $hasRange = !empty($_SERVER['HTTP_RANGE']) || $respStatus === 206;
        $isRewriteCandidate = !$hasRange && (
            str_contains($ct, 'text/html')
            || str_contains($ct, 'application/xhtml+xml')
            || str_contains($ct, 'text/css')
            || str_contains($ct, 'mpegurl')
            || (bool)preg_match('#\.m3u8(?:\?|$)#i', $effUrl)
        );
        $streamDirect = !$isRewriteCandidate;
        return $len;
    }
    if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $trimmed, $m)) {
        $respStatus = (int)$m[1];
        $respHeaders = [];
        $headersComplete = false;
        $streamDirect = false;
        $buffer = '';
        return $len;
    }
    $colon = strpos($trimmed, ':');
    if ($colon !== false) {
        $name = strtolower(trim(substr($trimmed, 0, $colon)));
        $val = trim(substr($trimmed, $colon + 1));
        $respHeaders[$name] = $val;
    }
    return $len;
});

curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($curlHandle, string $chunk) use (&$streamDirect, &$headersSent, &$buffer, $maxRewriteBytes, $sendPassthroughHeaders): int {
    if ($streamDirect) {
        if (!$headersSent) {
            $sendPassthroughHeaders();
        }
        echo $chunk;
        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
        return strlen($chunk);
    }
    if (strlen($buffer) + strlen($chunk) > $maxRewriteBytes) {
        $streamDirect = true;
        if (!$headersSent) {
            $sendPassthroughHeaders();
        }
        echo $buffer . $chunk;
        $buffer = '';
        flush();
        return strlen($chunk);
    }
    $buffer .= $chunk;
    return strlen($chunk);
});

$ok = curl_exec($ch);
$curlErr = curl_error($ch);
$effectiveUrl = (string)(curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) ?: $targetUrl);
$contentType = (string)($respHeaders['content-type'] ?? curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?? '');
unset($ch);

if ($ok === false && !$headersSent) {
    http_response_code(502);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>502 Bad Gateway</h1><p>Beyond Web VPN could not reach <code>' . htmlspecialchars($targetUrl) . '</code>: ' . htmlspecialchars($curlErr) . '</p>';
    exit;
}

if ($streamDirect) {
    if (!$headersSent) {
        $sendPassthroughHeaders();
    }
    exit;
}

// Rewritten buffered formats (M3U8, CSS, HTML)
http_response_code($respStatus ?: 200);
header_remove('X-Frame-Options');
header_remove('Content-Security-Policy');
header_remove('X-Content-Security-Policy');
header('Access-Control-Allow-Origin: *');

$effectiveHost = strtolower((string)(parse_url($effectiveUrl, PHP_URL_HOST) ?: $host));

// 1. Rewrite HLS (.m3u8) master and variant playlists so every stream/segment goes through Beyond Web VPN
if (stripos($contentType, 'mpegurl') !== false
    || (preg_match('#\.m3u8(?:\?|$)#i', $effectiveUrl) && str_starts_with(ltrim($buffer), '#EXTM3U'))
    || str_starts_with(ltrim($buffer), '#EXTM3U')
) {
    header('Content-Type: application/vnd.apple.mpegurl; charset=utf-8');
    $lines = preg_split("/\r\n|\n|\r/", $buffer);
    $rewrittenLines = [];
    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '') {
            $rewrittenLines[] = '';
            continue;
        }
        if ($trim[0] === '#') {
            $rewrittenLines[] = preg_replace_callback('/\bURI=(["\'])([^"\']+)\1/i', static function (array $m) use ($effectiveUrl, $proxyScript): string {
                return 'URI=' . $m[1] . webs_proxy_url($m[2], $effectiveUrl, $proxyScript, $effectiveUrl, false, true) . $m[1];
            }, $line);
            continue;
        }
        $rewrittenLines[] = webs_proxy_url($trim, $effectiveUrl, $proxyScript, $effectiveUrl, false, true);
    }
    echo implode("\n", $rewrittenLines);
    exit;
}

if ($contentType !== '') {
    header("Content-Type: {$contentType}");
}

// 2. Rewrite CSS url(...) rules
if (stripos($contentType, 'text/css') !== false) {
    echo preg_replace_callback('/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i', static function (array $m) use ($effectiveUrl, $proxyScript): string {
        $u = trim($m[2]);
        if ($u === '' || preg_match('~^(?:data:|#)~i', $u)) {
            return $m[0];
        }
        return 'url("' . webs_proxy_url($u, $effectiveUrl, $proxyScript, $effectiveUrl) . '")';
    }, $buffer);
    exit;
}

// 3. Rewrite HTML documents + inject early client-side proxy shim
if (stripos($contentType, 'text/html') !== false || stripos($contentType, 'application/xhtml+xml') !== false) {
    $docBase = $effectiveUrl;
    if (preg_match('/<base\b[^>]*\bhref=(["\'])([^"\']+)\1[^>]*>/i', $buffer, $bm)) {
        $docBase = webs_resolve_url(html_entity_decode($bm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $effectiveUrl);
        $buffer = preg_replace('/<base\b[^>]*>/i', '', $buffer);
    }

    // Remove SRI hashes and meta CSP policies that would block proxied scripts/frames
    $buffer = preg_replace('/\s+integrity=(["\'])[^"\']*\1/i', '', $buffer);
    $buffer = preg_replace('/<meta\b[^>]*http-equiv=(["\'])content-security-policy\1[^>]*>/i', '', $buffer);

    // Protect inline <script> and <style> blocks before rewriting HTML attributes
    $scripts = [];
    $buffer = preg_replace_callback('#(<script\b[^>]*>)([\s\S]*?)(</script>)#i', static function (array $m) use (&$scripts, $docBase, $effectiveUrl, $proxyScript): string {
        $openTag = preg_replace_callback('/\b(src|data-src|data-litespeed-src)=(["\'])([^"\']+)\2/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return $am[1] . '=' . $am[2] . webs_html_attr_proxy($am[3], $docBase, $proxyScript, $effectiveUrl) . $am[2];
        }, $m[1]);
        $key = '<!--__BW_SCRIPT_' . count($scripts) . '__-->';
        $scripts[$key] = $openTag . $m[2] . $m[3];
        return $key;
    }, $buffer);

    $styles = [];
    $buffer = preg_replace_callback('#(<style\b[^>]*>)([\s\S]*?)(</style>)#i', static function (array $m) use (&$styles, $docBase, $effectiveUrl, $proxyScript): string {
        $css = preg_replace_callback('/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i', static function (array $cm) use ($docBase, $effectiveUrl, $proxyScript): string {
            $u = trim($cm[2]);
            if ($u === '' || preg_match('~^(?:data:|#)~i', $u)) {
                return $cm[0];
            }
            return 'url("' . webs_proxy_url($u, $docBase, $proxyScript, $effectiveUrl) . '")';
        }, $m[2]);
        $key = '<!--__BW_STYLE_' . count($styles) . '__-->';
        $styles[$key] = $m[1] . $css . $m[3];
        return $key;
    }, $buffer);

    // Rewrite tags safely outside <script>/<style> bodies
    $buffer = preg_replace_callback('/<link\b[^>]*>/i', static function (array $m) use ($docBase, $effectiveUrl, $proxyScript): string {
        return preg_replace_callback('/\bhref=(["\'])([^"\']+)\1/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return 'href=' . $am[1] . webs_html_attr_proxy($am[2], $docBase, $proxyScript, $effectiveUrl) . $am[1];
        }, $m[0]);
    }, $buffer);

    $buffer = preg_replace_callback('/<iframe\b[^>]*>/i', static function (array $m) use ($docBase, $effectiveUrl, $proxyScript): string {
        return preg_replace_callback('/\b(src|data-src|data-lazy-src)=(["\'])([^"\']+)\2/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return $am[1] . '=' . $am[2] . webs_html_attr_proxy($am[3], $docBase, $proxyScript, $effectiveUrl, true) . $am[2];
        }, $m[0]);
    }, $buffer);

    $buffer = preg_replace_callback('/<(?:video|audio|source|track|embed)\b[^>]*>/i', static function (array $m) use ($docBase, $effectiveUrl, $proxyScript): string {
        $tag = preg_replace_callback('/\b(src|poster|data-src)=(["\'])([^"\']+)\2/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return $am[1] . '=' . $am[2] . webs_html_attr_proxy($am[3], $docBase, $proxyScript, $effectiveUrl) . $am[2];
        }, $m[0]);
        $tag = preg_replace_callback('/\bsrcset=(["\'])([^"\']+)\1/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return 'srcset=' . $am[1] . webs_rewrite_srcset($am[2], $docBase, $proxyScript, $effectiveUrl) . $am[1];
        }, $tag);
        return $tag;
    }, $buffer);

    $buffer = preg_replace_callback('/<img\b[^>]*>/i', static function (array $m) use ($docBase, $effectiveUrl, $proxyScript): string {
        $tag = preg_replace_callback('/\b(src|data-src|data-lazy-src)=(["\'])([^"\']+)\2/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return $am[1] . '=' . $am[2] . webs_html_attr_proxy($am[3], $docBase, $proxyScript, $effectiveUrl) . $am[2];
        }, $m[0]);
        $tag = preg_replace_callback('/\bsrcset=(["\'])([^"\']+)\1/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return 'srcset=' . $am[1] . webs_rewrite_srcset($am[2], $docBase, $proxyScript, $effectiveUrl) . $am[1];
        }, $tag);
        return $tag;
    }, $buffer);

    $buffer = preg_replace_callback('/<(?:a|area)\b[^>]*>/i', static function (array $m) use ($docBase, $effectiveUrl, $proxyScript): string {
        return preg_replace_callback('/\bhref=(["\'])([^"\']+)\1/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return 'href=' . $am[1] . webs_html_attr_proxy($am[2], $docBase, $proxyScript, $effectiveUrl) . $am[1];
        }, $m[0]);
    }, $buffer);

    $buffer = preg_replace_callback('/<form\b[^>]*>/i', static function (array $m) use ($docBase, $effectiveUrl, $proxyScript): string {
        return preg_replace_callback('/\baction=(["\'])([^"\']+)\1/i', static function (array $am) use ($docBase, $effectiveUrl, $proxyScript): string {
            return 'action=' . $am[1] . webs_html_attr_proxy($am[2], $docBase, $proxyScript, $effectiveUrl) . $am[1];
        }, $m[0]);
    }, $buffer);

    $buffer = preg_replace_callback('/\bstyle=(["\'])([^"\']*url\([^"\']*)\1/i', static function (array $m) use ($docBase, $effectiveUrl, $proxyScript): string {
        $val = preg_replace_callback('/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i', static function (array $cm) use ($docBase, $effectiveUrl, $proxyScript): string {
            $u = trim(html_entity_decode($cm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($u === '' || preg_match('~^(?:data:|#)~i', $u)) {
                return $cm[0];
            }
            return 'url(\'' . htmlspecialchars(webs_proxy_url($u, $docBase, $proxyScript, $effectiveUrl), ENT_QUOTES, 'UTF-8') . '\')';
        }, $m[2]);
        return 'style=' . $m[1] . $val . $m[1];
    }, $buffer);

    // Client-side proxy interceptor so dynamic video players (Dailymotion/HLS/mirrors) stay routed through VPN
    $jsProxyBase = json_encode($proxyScript, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    $jsTargetUrl = json_encode($docBase, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    $runtimeShim = '<script>(function(){'
        . 'if(window.__BW_SHIM__)return;window.__BW_SHIM__=1;'
        . 'var PB=' . $jsProxyBase . ',TU=' . $jsTargetUrl . ';'
        . 'function skip(u){return !u||typeof u!=="string"||/^(?:data:|blob:|javascript:|about:|mailto:|tel:|#)/i.test(u.trim());}'
        . 'function px(u,em,xh){'
        .   'if(skip(u))return u;'
        .   'var s=u.trim();'
        .   'if(s.indexOf("vpn-proxy.php?")!==-1)return s;'
        .   'try{var a=new URL(s,TU).href;'
        .     'if(!/^https?:/i.test(a))return u;'
        .     'if(a.indexOf(location.origin+PB)===0)return s;'
        .     'return PB+"?url="+encodeURIComponent(a)+"&ref="+encodeURIComponent(TU)+(em?"&embed=1":"")+(xh?"&xhr=1":"");'
        .   '}catch(_){return u;}'
        . '}'
        . 'function rwHtml(html){'
        .   'if(typeof html!=="string"||html.indexOf("<")===-1)return html;'
        .   'return html.replace(/<(iframe|video|audio|source|script|img|embed)\\b([^>]*)>/gi,function(full,tag,attrs){'
        .     'var em=/^iframe$/i.test(tag);'
        .     'var na=attrs.replace(/\\b(src|poster|data-src|data-litespeed-src)=(["\'])([^"\']+)\\2/gi,function(_,k,q,v){return k+"="+q+px(v,em,false)+q;});'
        .     'return "<"+tag+na+">";'
        .   '});'
        . '}'
        . 'function rwNode(n){'
        .   'if(!n||n.nodeType!==1)return;'
        .   'var t=n.tagName;'
        .   'var em=(t==="IFRAME");'
        .   'if(t==="IFRAME"||t==="VIDEO"||t==="AUDIO"||t==="SOURCE"||t==="SCRIPT"||t==="IMG"||t==="EMBED"||t==="TRACK"){'
        .     '["src","poster","data-src","data-litespeed-src"].forEach(function(k){'
        .       'var v=n.getAttribute&&n.getAttribute(k);'
        .       'if(v&&!skip(v)&&v.indexOf("vpn-proxy.php?")===-1)n.setAttribute(k,px(v,em,false));'
        .     '});'
        .   '}else if(t==="A"||t==="LINK"){'
        .     'var h=n.getAttribute&&n.getAttribute("href");'
        .     'if(h&&!skip(h)&&h.indexOf("vpn-proxy.php?")===-1)n.setAttribute("href",px(h,false,false));'
        .   '}'
        .   'if(n.querySelectorAll)n.querySelectorAll("iframe,video,audio,source,script,img,embed,track").forEach(rwNode);'
        . '}'
        . 'if(window.fetch){var nf=window.fetch;window.fetch=function(inp,init){'
        .   'try{'
        .     'if(typeof inp==="string"){inp=px(inp,false,true);}'
        .     'else if(inp&&typeof inp.url==="string"&&!(inp.url.indexOf("vpn-proxy.php?")!==-1)&&!skip(inp.url)){'
        .       'inp=new Request(px(inp.url,false,true),inp);'
        .     '}'
        .   '}catch(_){}'
        .   'return nf.call(this,inp,init);'
        . '};}'
        . 'if(window.XMLHttpRequest){var xo=XMLHttpRequest.prototype.open;XMLHttpRequest.prototype.open=function(m,u){'
        .   'var args=Array.prototype.slice.call(arguments);'
        .   'if(typeof u==="string")args[1]=px(u,false,true);'
        .   'return xo.apply(this,args);'
        . '};}'
        . 'var ow=window.open;window.open=function(u,n,f){return ow.call(window,typeof u==="string"?px(u,false,false):u,n,f);};'
        . '[[HTMLIFrameElement,"src",true],[HTMLMediaElement,"src",false],[HTMLSourceElement,"src",false],[HTMLScriptElement,"src",false],[HTMLImageElement,"src",false]].forEach(function(p){'
        .   'try{var d=Object.getOwnPropertyDescriptor(p[0].prototype,p[1]);'
        .   'if(d&&d.set&&d.configurable){Object.defineProperty(p[0].prototype,p[1],{configurable:true,enumerable:d.enumerable,get:d.get,set:function(v){return d.set.call(this,v==null?v:px(String(v),p[2],false));}});}}'
        .   'catch(_){}'
        . '});'
        . 'try{var sa=Element.prototype.setAttribute;Element.prototype.setAttribute=function(k,v){'
        .   'var kl=String(k).toLowerCase();'
        .   'if(v!=null&&(kl==="src"||kl==="poster"||kl==="data-src"||kl==="data-litespeed-src"||(kl==="href"&&(this.tagName==="A"||this.tagName==="LINK")))){'
        .     'v=px(String(v),this.tagName==="IFRAME"&&kl==="src",false);'
        .   '}'
        .   'return sa.call(this,k,v);'
        . '};}catch(_){}'
        . 'try{var id=Object.getOwnPropertyDescriptor(Element.prototype,"innerHTML");'
        .   'if(id&&id.set&&id.configurable){Object.defineProperty(Element.prototype,"innerHTML",{configurable:true,enumerable:id.enumerable,get:id.get,set:function(v){return id.set.call(this,rwHtml(v));}});}}'
        . 'catch(_){}'
        . 'try{var ia=Element.prototype.insertAdjacentHTML;Element.prototype.insertAdjacentHTML=function(pos,v){return ia.call(this,pos,rwHtml(v));};}catch(_){}'
        . 'try{["appendChild","insertBefore","replaceChild"].forEach(function(fn){'
        .   'var orig=Node.prototype[fn];'
        .   'Node.prototype[fn]=function(n){try{rwNode(n);}catch(_){}return orig.apply(this,arguments);};'
        . '});}catch(_){}'
        . 'try{new MutationObserver(function(ms){ms.forEach(function(m){if(m.type==="childList")m.addedNodes.forEach(rwNode);});}).observe(document.documentElement,{childList:true,subtree:true});}catch(_){}'
        . '})();</script>';

    // Restore original script & style blocks
    if (!empty($scripts)) {
        $buffer = strtr($buffer, $scripts);
    }
    if (!empty($styles)) {
        $buffer = strtr($buffer, $styles);
    }

    // Place runtime shim as the very first script in <head>
    if (preg_match('/<head\b[^>]*>/i', $buffer)) {
        $buffer = preg_replace('/(<head\b[^>]*>)/i', '$1' . $runtimeShim, $buffer, 1);
    } else {
        $buffer = $runtimeShim . $buffer;
    }

    // Only inject the top Beyond VPN bar on top-level page navigations (not inside player iframes)
    if (!$isEmbed) {
        $regionShort = htmlspecialchars($activeRegion['short'], ENT_QUOTES, 'UTF-8');
        $vpnBar = '
    <div id="beyond-vpn-bar" style="position:fixed;top:0;left:0;right:0;height:42px;background:linear-gradient(90deg,#1c1533,#0c1a30);border-bottom:2px solid #c05621;display:flex;align-items:center;justify-content:space-between;padding:0 18px;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;font-size:13px;color:#f5f0eb;z-index:2147483647;box-shadow:0 4px 20px rgba(0,0,0,0.5);">
      <div style="display:flex;align-items:center;gap:10px;">
        <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(16,185,129,0.15);color:#10b981;font-weight:700;padding:3px 10px;border-radius:999px;font-size:11px;letter-spacing:0.04em;">
          <span style="width:7px;height:7px;border-radius:50%;background:#10b981;"></span>
          VPN SECURED
        </span>
        <strong style="color:#fff;">Beyond Web Gateway:</strong>
        <span style="color:#d8cbbd;">' . $regionShort . ' Egress</span>
        <span style="color:#8da3bf;font-size:12px;">(Fortinet / SSL inspection bypassed)</span>
      </div>
      <div style="display:flex;align-items:center;gap:12px;">
        <span style="color:#fbb05b;font-size:12px;font-family:monospace;">' . htmlspecialchars($effectiveHost, ENT_QUOTES, 'UTF-8') . '</span>
        <a href="' . htmlspecialchars($proxyScript, ENT_QUOTES, 'UTF-8') . '" style="color:#fff;background:#c05621;text-decoration:none;padding:5px 12px;border-radius:6px;font-weight:600;font-size:12px;">Change URL</a>
        <a href="../vpn.php" style="color:#a89f91;text-decoration:none;font-size:12px;padding:4px 8px;">Exit App ✖</a>
      </div>
    </div>
    <div style="height:42px;"></div>';

        if (stripos($buffer, '<body') !== false) {
            $buffer = preg_replace('#<body([^>]*)>#i', '<body$1>' . $vpnBar, $buffer, 1);
        } else {
            $buffer = $vpnBar . $buffer;
        }
    }
}

echo $buffer;
