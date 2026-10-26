<?php
declare(strict_types=1);

/**
 * Beyond Webs - One-Click Web VPN Proxy Gateway
 * Routes web traffic through the Beyond Webs cloud datacenter,
 * bypassing local network firewalls and SSL inspection (e.g. Fortinet).
 */

ini_set('display_errors', '0');
error_reporting(0);

$targetUrl = trim((string)($_GET['url'] ?? ''));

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
      <link rel="stylesheet" href="../assets/overrides.css?v=0.1.0">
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
        <p>Browse any site through Beyond Webs cloud servers. Requests route through clean datacenter egress IPs in Montreal, bypassing local Fortinet firewalls, network blocks, and SSL inspection.</p>
        <form class="surfer-form" method="GET" action="vpn-proxy.php">
          <input type="text" name="url" class="surfer-input" placeholder="https://www.playnow.com or any website" value="https://www.playnow.com" required>
          <button type="submit" class="surfer-btn">Surf <span>→</span></button>
        </form>
        <div class="quick-links">
          <a class="quick-link" href="vpn-proxy.php?url=https://www.playnow.com">🎲 PlayNow.com</a>
          <a class="quick-link" href="vpn-proxy.php?url=https://api.ipify.org?format=json">🔍 Check VPN IP</a>
          <a class="quick-link" href="vpn-proxy.php?url=https://duckduckgo.com">🌐 DuckDuckGo</a>
          <a class="quick-link" href="../#vpn">⚙️ VPN Dashboard</a>
        </div>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// Auto-prefix http if missing
if (!preg_match('#^https?://#i', $targetUrl)) {
    $targetUrl = 'https://' . $targetUrl;
}

$parsed = parse_url($targetUrl);
$host = strtolower((string)($parsed['host'] ?? ''));

// Security: Prevent SSRF into loopback, private ranges, or cloud metadata
$disallowed = [
    'localhost', '127.0.0.1', '::1', '0.0.0.0',
    'metadata.google.internal', '169.254.169.254'
];

if (in_array($host, $disallowed, true) ||
    preg_match('#^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)#', $host)) {
    http_response_code(403);
    echo "<h1>403 Forbidden</h1><p>Access to private or local network resources is restricted.</p>";
    exit;
}

// Perform proxy fetch via cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $targetUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36');

// Forward basic headers
$fwdHeaders = [
    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
    'Accept-Language: en-US,en;q=0.9',
    'Sec-Ch-Ua-Mobile: ?0',
    'Sec-Fetch-Dest: document',
    'Sec-Fetch-Mode: navigate',
    'Sec-Fetch-Site: none',
    'Sec-Fetch-User: ?1',
    'Upgrade-Insecure-Requests: 1'
];
curl_setopt($ch, CURLOPT_HTTPHEADER, $fwdHeaders);

$response = curl_exec($ch);

if ($response === false) {
    $err = curl_error($ch);
    curl_close($ch);
    http_response_code(502);
    echo "<h1>502 Bad Gateway</h1><p>Beyond Web VPN could not reach <code>" . htmlspecialchars($targetUrl) . "</code>: " . htmlspecialchars($err) . "</p>";
    exit;
}

$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

$headersRaw = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);

// Pass through response code
http_response_code($httpCode ?: 200);

if ($contentType) {
    header("Content-Type: {$contentType}");
}

// Remove framing protection so the user can view inside the Web VPN app
header_remove('X-Frame-Options');
header_remove('Content-Security-Policy');

// If HTML, inject base tag and Beyond VPN security bar
if (stripos($contentType, 'text/html') !== false) {
    $baseTag = '<base href="' . htmlspecialchars($effectiveUrl, ENT_QUOTES, 'UTF-8') . '">';
    
    // Inject floating security bar
    $vpnBar = '
    <div id="beyond-vpn-bar" style="position:fixed;top:0;left:0;right:0;height:42px;background:linear-gradient(90deg,#1c1533,#0c1a30);border-bottom:2px solid #c05621;display:flex;align-items:center;justify-content:space-between;padding:0 18px;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;font-size:13px;color:#f5f0eb;z-index:2147483647;box-shadow:0 4px 20px rgba(0,0,0,0.5);">
      <div style="display:flex;align-items:center;gap:10px;">
        <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(16,185,129,0.15);color:#10b981;font-weight:700;padding:3px 10px;border-radius:999px;font-size:11px;letter-spacing:0.04em;">
          <span style="width:7px;height:7px;border-radius:50%;background:#10b981;"></span>
          VPN SECURED
        </span>
        <strong style="color:#fff;">Beyond Web Gateway:</strong>
        <span style="color:#d8cbbd;">Montreal Datacenter IP</span>
        <span style="color:#8da3bf;font-size:12px;">(Fortinet / SSL inspection bypassed)</span>
      </div>
      <div style="display:flex;align-items:center;gap:12px;">
        <span style="color:#fbb05b;font-size:12px;font-family:monospace;">' . htmlspecialchars($host) . '</span>
        <a href="vpn-proxy.php" style="color:#fff;background:#c05621;text-decoration:none;padding:5px 12px;border-radius:6px;font-weight:600;font-size:12px;">Change URL</a>
        <a href="../vpn.php" style="color:#a89f91;text-decoration:none;font-size:12px;padding:4px 8px;">Exit App ✖</a>
      </div>
    </div>
    <div style="height:42px;"></div>';

    // Inject base tag inside <head>
    if (stripos($body, '<head>') !== false) {
        $body = preg_replace('#<head>#i', '<head>' . $baseTag, $body, 1);
    } elseif (stripos($body, '<head ') !== false) {
        $body = preg_replace('#<head([^>]*)>#i', '<head$1>' . $baseTag, $body, 1);
    } else {
        $body = $baseTag . $body;
    }

    // Inject security bar at the beginning of <body>
    if (stripos($body, '<body') !== false) {
        $body = preg_replace('#<body([^>]*)>#i', '<body$1>' . $vpnBar, $body, 1);
    } else {
        $body = $vpnBar . $body;
    }
}

echo $body;
