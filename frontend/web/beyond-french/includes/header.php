<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../../includes/ecosystem.php';
beyond_nav_bootstrap('Beyond French');
$pageTitle = $pageTitle ?? APP_NAME;
$frenchBase = rtrim(beyond_url('beyond-french/'), '/') . '/';
$frenchCssVersion = substr((string)(@hash_file('sha256', __DIR__ . '/../assets/css/style.css') ?: time()), 0, 12);
$academyCssVersion = (string)(@filemtime(__DIR__ . '/../assets/css/academy.css') ?: time());
$frenchReqPath = strtok((string)($_SERVER['REQUEST_URI'] ?? '/beyond-french/'), '?') ?: '/beyond-french/';
$frenchReqPath = preg_replace('#/index\.php$#i', '/', $frenchReqPath) ?: '/beyond-french/';
$frenchIsPrivate = (bool)preg_match('#/(?:thank-you|settings|academy-test|academy-exam)\.php$#i', $frenchReqPath);
$frenchIsSearch = isset($_GET['q']) && is_scalar($_GET['q']) && trim((string)$_GET['q']) !== '';
$frenchCanonicalUrl = '';
if (!$frenchIsPrivate && !$frenchIsSearch) {
    $frenchCanonParams = [];
    foreach (['id', 'age', 'difficulty', 'module', 'lesson'] as $paramKey) {
        if (isset($_GET[$paramKey]) && is_scalar($_GET[$paramKey]) && trim((string)$_GET[$paramKey]) !== '') {
            $frenchCanonParams[$paramKey] = trim((string)$_GET[$paramKey]);
        }
    }
    $frenchCanonQuery = $frenchCanonParams ? http_build_query($frenchCanonParams, '', '&', PHP_QUERY_RFC3986) : '';
    $frenchCanonicalUrl = 'https://beyondimagination.co.technology' . $frenchReqPath . ($frenchCanonQuery !== '' ? '?' . $frenchCanonQuery : '');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <meta name="description" content="French first. 12 language bridges. Every day.">
    <?php if ($frenchIsPrivate): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php elseif ($frenchIsSearch): ?>
    <meta name="robots" content="noindex, follow">
    <?php else: ?>
    <link rel="canonical" href="<?= h($frenchCanonicalUrl) ?>">
    <meta property="og:site_name" content="Beyond French">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= h($pageTitle) ?>">
    <meta property="og:description" content="French first. 12 language bridges. Every day.">
    <meta property="og:url" content="<?= h($frenchCanonicalUrl) ?>">
    <meta property="og:image" content="https://beyondimagination.co.technology<?= h($frenchBase) ?>assets/images/beyond-french-logo.webp">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@beyondimaginationtech">
    <meta name="twitter:title" content="<?= h($pageTitle) ?>">
    <meta name="twitter:description" content="French first. 12 language bridges. Every day.">
    <meta name="twitter:image" content="https://beyondimagination.co.technology<?= h($frenchBase) ?>assets/images/beyond-french-logo.webp">
    <?php if ($frenchReqPath === '/beyond-french/'): ?>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "Beyond French",
      "applicationCategory": "EducationalApplication",
      "operatingSystem": "Web, iOS",
      "url": "https://beyondimagination.co.technology/beyond-french/",
      "description": "Daily French language learning with multi-dialect support and pronunciation guidance.",
      "publisher": {
        "@type": "Organization",
        "name": "Beyond Imagination Technology",
        "url": "https://beyondimagination.co.technology/"
      }
    }
    </script>
    <?php endif; ?>
    <?php endif; ?>
    <meta name="theme-color" content="#1768ff">
    <meta name="application-name" content="Beyond French">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Beyond French">
    <link rel="manifest" href="<?= h($frenchBase) ?>manifest.webmanifest">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800;900&family=Roboto:ital,wght@0,300;0,400;0,500;0,700;0,900;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= h($frenchBase) ?>assets/css/style.css?v=<?= h($frenchCssVersion) ?>">
    <link rel="stylesheet" href="<?= h($frenchBase) ?>assets/css/app-navigation-1.3.1.css">
    <link rel="stylesheet" href="<?= h($frenchBase) ?>assets/css/academy.css?v=<?= h($academyCssVersion) ?>">
</head>
<body class="<?= !empty($appShell) ? 'app-shell' : '' ?>" data-beyond-french-base="<?= h($frenchBase) ?>">
<header class="site-header">
    <a class="brand" href="<?= h($frenchBase) ?>">
        <img src="<?= h($frenchBase) ?>assets/images/beyond-french-logo.webp" alt="Beyond French logo">
        <span><strong>Beyond French</strong><small>Daily Academy</small></span>
    </a>
    <nav class="nav">
        <a href="<?= h($frenchBase) ?>">Home</a>
        <a href="<?= h($frenchBase) ?>academy.php">Academy</a>
        <a href="<?= h($frenchBase) ?>translate.php">Translate</a>
        <a href="<?= h($frenchBase) ?>dictionary.php">Dictionary</a>
        <a href="<?= h($frenchBase) ?>game.php">Trivia</a>
        <a class="nav-cta" href="<?= h($frenchBase) ?>settings.php">Settings</a>
    </nav>
</header>
<main>
