<?php
declare(strict_types=1);

const DAILYBREATH_WEB_VERSION = '1.0.0';

function dailybreath_web_locale(): string
{
    $requested = strtolower((string)($_GET['lang'] ?? $_COOKIE['dailybreath_language'] ?? $_SESSION['dailybreath_language'] ?? 'en'));
    $locale = in_array($requested, ['en','fr','es'], true) ? $requested : 'en';
    $_SESSION['dailybreath_language'] = $locale;
    $_SESSION['locale'] = $locale;
    if (isset($_GET['lang'])) setcookie('dailybreath_language', $locale, ['expires'=>time()+31536000,'path'=>'/dailybreath/','samesite'=>'Lax']);
    return $locale;
}

dailybreath_web_locale();

function dailybreath_web_date(?string $date = null): string
{
    $time = $date ? strtotime($date) : time();
    $locale = dailybreath_web_locale();
    if ($locale === 'fr') {
        $days = [1=>'lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche'];
        $months = [1=>'janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
        return $days[(int)date('N',$time)].' '.date('j',$time).' '.$months[(int)date('n',$time)].' '.date('Y',$time);
    }
    if ($locale === 'es') {
        $days = [1=>'lunes','martes','miércoles','jueves','viernes','sábado','domingo'];
        $months = [1=>'enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
        return $days[(int)date('N',$time)].', '.date('j',$time).' de '.$months[(int)date('n',$time)].' de '.date('Y',$time);
    }
    return date('l, F j, Y', $time);
}

function dailybreath_web_head(string $title = 'The Day Breath'): string
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $reqPath = strtok((string)($_SERVER['REQUEST_URI'] ?? '/dailybreath/'), '?') ?: '/dailybreath/';
    $reqPath = preg_replace('#/index\.php$#i', '/', $reqPath) ?: '/dailybreath/';
    $ogImage = 'https://beyondimagination.co.technology/dailybreath/assets/icons/dailybreath-mark-v2.png?v=20260901-2';
    $desc = 'Daily Bible, Tanakh, and Quran readings with complete local readers, prayer, recovery, and reflection.';
    $isPrivate = (bool)preg_match('#(?:/admin/|/(?:history|settings)\.php$)#i', $reqPath);
    $isSearch = isset($_GET['q']) && is_scalar($_GET['q']) && trim((string)$_GET['q']) !== '';

    $seoTags = '';
    if ($isPrivate) {
        $seoTags = '<meta name="robots" content="noindex, nofollow">';
    } elseif ($isSearch) {
        $seoTags = '<meta name="robots" content="noindex, follow">';
    } else {
        $canonParams = [];
        foreach (['tradition', 'faith', 'book', 'chapter', 'section'] as $paramKey) {
            if (!isset($_GET[$paramKey]) || !is_scalar($_GET[$paramKey])) {
                continue;
            }
            $val = trim((string)$_GET[$paramKey]);
            if ($val === '') {
                continue;
            }
            if ($paramKey === 'faith' && strtolower($val) === 'bible' && $reqPath === '/dailybreath/') {
                continue;
            }
            $canonParams[$paramKey] = $val;
        }
        $canonQuery = $canonParams ? http_build_query($canonParams, '', '&', PHP_QUERY_RFC3986) : '';
        $canonicalUrl = 'https://beyondimagination.co.technology' . $reqPath . ($canonQuery !== '' ? '?' . $canonQuery : '');
        $safeCanonical = htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8');
        $safeDesc = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
        $seoTags = '<link rel="canonical" href="' . $safeCanonical . '">'
            . '<meta property="og:site_name" content="Daily Breath">'
            . '<meta property="og:type" content="website">'
            . '<meta property="og:title" content="' . $safeTitle . '">'
            . '<meta property="og:description" content="' . $safeDesc . '">'
            . '<meta property="og:url" content="' . $safeCanonical . '">'
            . '<meta property="og:image" content="' . $ogImage . '">'
            . '<meta name="twitter:card" content="summary_large_image">'
            . '<meta name="twitter:site" content="@beyondimaginationtech">'
            . '<meta name="twitter:title" content="' . $safeTitle . '">'
            . '<meta name="twitter:description" content="' . $safeDesc . '">'
            . '<meta name="twitter:image" content="' . $ogImage . '">';
    }

    return '<meta name="theme-color" content="#173f2c">'
        . '<meta name="application-name" content="The Day Breath">'
        . '<meta name="apple-mobile-web-app-capable" content="yes">'
        . '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">'
        . '<meta name="apple-mobile-web-app-title" content="The Day Breath">'
        . '<link rel="manifest" href="/dailybreath/manifest.webmanifest">'
        . '<link rel="apple-touch-icon" href="/dailybreath/assets/icons/dailybreath-mark-v2.png?v=20260901-2">'
        . '<link rel="icon" type="image/png" href="/dailybreath/assets/icons/dailybreath-mark-v2.png?v=20260901-2">'
        . '<link rel="stylesheet" href="/dailybreath/assets/css/web-app.css?v=' . DAILYBREATH_WEB_VERSION . '">'
        . $seoTags;
}

function dailybreath_web_scripts(): string
{
    return '<script src="/dailybreath/assets/js/locales.js?v=' . DAILYBREATH_WEB_VERSION . '" defer></script>'
        . '<script src="/dailybreath/assets/js/web-app.js?v=' . DAILYBREATH_WEB_VERSION . '" defer></script>'
        . '<script src="/dailybreath/assets/js/narration.js?v=' . DAILYBREATH_WEB_VERSION . '" defer></script>';
}

function dailybreath_ensure_web_tables(PDO $pdo): void
{
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    if ($sqlite) {
        $pdo->exec('CREATE TABLE IF NOT EXISTS dailybreath_challenge_progress (user_id INTEGER NOT NULL, challenge_key TEXT NOT NULL, completed_count INTEGER NOT NULL DEFAULT 0, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(user_id,challenge_key))');
        return;
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS dailybreath_challenge_progress (user_id BIGINT UNSIGNED NOT NULL, challenge_key VARCHAR(160) NOT NULL, completed_count TINYINT UNSIGNED NOT NULL DEFAULT 0, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY(user_id,challenge_key), KEY idx_dailybreath_challenge_updated(updated_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function dailybreath_ensure_content_table(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) return;
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS dailybreath_daily_content (id INTEGER PRIMARY KEY AUTOINCREMENT,publish_date TEXT NOT NULL,tradition TEXT NOT NULL,locale TEXT NOT NULL,passage TEXT NOT NULL,reference TEXT NOT NULL,reflection TEXT NOT NULL DEFAULT '',reader_book TEXT NOT NULL DEFAULT '',reader_chapter INTEGER NOT NULL DEFAULT 1,reader_verse INTEGER NOT NULL DEFAULT 1,theme TEXT NOT NULL DEFAULT 'seasonal',status TEXT NOT NULL DEFAULT 'draft',created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,published_at TEXT NULL,UNIQUE(publish_date,tradition,locale))");
        $initialized = true;
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS dailybreath_daily_content (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,publish_date DATE NOT NULL,tradition VARCHAR(16) NOT NULL,locale VARCHAR(5) NOT NULL,passage TEXT NOT NULL,reference VARCHAR(255) NOT NULL,reflection TEXT NOT NULL,reader_book VARCHAR(120) NOT NULL DEFAULT '',reader_chapter INT UNSIGNED NOT NULL DEFAULT 1,reader_verse INT UNSIGNED NOT NULL DEFAULT 1,theme VARCHAR(32) NOT NULL DEFAULT 'seasonal',status VARCHAR(16) NOT NULL DEFAULT 'draft',created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,published_at TIMESTAMP NULL,UNIQUE KEY uq_dailybreath_content_day(publish_date,tradition,locale),KEY idx_dailybreath_content_status(status,publish_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $initialized = true;
}

function dailybreath_published_content(PDO $pdo, string $date, string $tradition, string $locale): ?array
{
    dailybreath_ensure_content_table($pdo);
    $query = $pdo->prepare("SELECT * FROM dailybreath_daily_content WHERE publish_date=? AND tradition=? AND locale=? AND status='published' LIMIT 1");
    $query->execute([$date, $tradition, $locale]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

function dailybreath_narration_script(array $content): string
{
    $passage = trim((string)($content['passage'] ?? $content['text'] ?? $content['verse_text'] ?? ''));
    $reference = trim((string)($content['reference'] ?? $content['scripture_reference'] ?? ''));
    return $passage . "\n\n" . $reference;
}

function dailybreath_ensure_audio_table(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) return;
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS dailybreath_daily_audio (publish_date TEXT NOT NULL,tradition TEXT NOT NULL,locale TEXT NOT NULL,script_hash TEXT NOT NULL,audio_url TEXT NOT NULL,voice_id TEXT NOT NULL,provider TEXT NOT NULL DEFAULT 'elevenlabs',generated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(publish_date,tradition,locale))");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS dailybreath_daily_audio (publish_date DATE NOT NULL,tradition VARCHAR(16) NOT NULL,locale VARCHAR(5) NOT NULL,script_hash CHAR(64) NOT NULL,audio_url VARCHAR(512) NOT NULL,voice_id VARCHAR(120) NOT NULL,provider VARCHAR(24) NOT NULL DEFAULT 'elevenlabs',generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(publish_date,tradition,locale)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    $initialized = true;
}

function dailybreath_published_audio(PDO $pdo, array $content): ?array
{
    if (($content['status'] ?? '') !== 'published') return null;
    return dailybreath_audio_for_script(
        $pdo,
        (string)$content['publish_date'],
        (string)$content['tradition'],
        (string)$content['locale'],
        dailybreath_narration_script($content)
    );
}

function dailybreath_audio_for_script(PDO $pdo, string $date, string $tradition, string $locale, string $script): ?array
{
    dailybreath_ensure_audio_table($pdo);
    $query = $pdo->prepare('SELECT audio_url,voice_id,provider,generated_at,script_hash FROM dailybreath_daily_audio WHERE publish_date=? AND tradition=? AND locale=? LIMIT 1');
    $query->execute([$date, $tradition, $locale]);
    $audio = $query->fetch(PDO::FETCH_ASSOC);
    if (!is_array($audio) || !hash_equals(hash('sha256', $script), (string)$audio['script_hash'])) return null;
    // A matching passage recorded with Ryan is not a valid Chris recording.
    if ($tradition === 'bible' && $locale === 'en') {
        $snInclude = dirname(__DIR__, 4) . '/lib/core/includes/narration/StudioNarration.php';
        if (!is_file($snInclude)) $snInclude = dirname(__DIR__, 2) . '/includes/narration/StudioNarration.php';
        if (is_file($snInclude)) require_once $snInclude;
        if ((string)$audio['voice_id'] !== studio_character_voice('chris', 'en-US')) return null;
    }
    return $audio;
}

function dailybreath_scheduled_verse_audio(PDO $pdo, string $date, string $tradition, string $locale, array $verse): ?array
{
    $supported = ['bible'=>['en','fr','es'], 'torah'=>['he'], 'quran'=>['ar']];
    $scheduledSources = ['scheduled_recovery_library','bundled_recovery_rotation','matched_torah_theme','torah_theme_match','quran_theme_match'];
    if (!isset($supported[$tradition]) || !in_array($locale, $supported[$tradition], true)
        || !in_array((string)($verse['source'] ?? ''), $scheduledSources, true)) return null;
    return dailybreath_audio_for_script($pdo, $date, $tradition, $locale, dailybreath_narration_script($verse));
}
