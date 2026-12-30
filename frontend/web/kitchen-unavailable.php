<?php
declare(strict_types=1);

http_response_code(503);
header('Cache-Control: no-store, max-age=0');
header('Retry-After: 86400');
header('X-Robots-Tag: noindex, nofollow');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Beyond Kitchen is unavailable</title>
  <style>body{font:16px/1.5 system-ui,sans-serif;background:#faf7f2;color:#213027;min-height:100vh;display:grid;place-items:center;margin:0;padding:24px;box-sizing:border-box}main{max-width:34rem;text-align:center}h1{font-size:clamp(2rem,6vw,3rem);margin:0 0 12px}a{color:#176b4b}</style>
</head>
<body><main><h1>Beyond Kitchen is unavailable</h1><p>The web app is temporarily offline.</p><p><a href="/">Return to Beyond Imagination Technology</a></p></main></body>
</html>
