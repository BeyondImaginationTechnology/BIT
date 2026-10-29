<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/ecosystem.php';
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../includes/web-app.php';
require_once __DIR__ . '/../includes/verse-of-day.php';

@header_remove('Set-Cookie');
header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=300');

function dailybreath_rss_e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dailybreath_rss_resolve_audio_file(string $urlPath, string $webRoot, string $docRoot, string $legacyCoreRoot): ?string
{
    $decoded = rawurldecode($urlPath);
    if (!str_starts_with($decoded, '/dailybreath/')) {
        return null;
    }

    $webFile = $webRoot . $decoded;
    $docFile = $docRoot !== '' ? ($docRoot . $decoded) : '';
    $legacyFile = $legacyCoreRoot !== '' ? ($legacyCoreRoot . $decoded) : '';

    // Recover any MP3 previously written under lib/core/dailybreath/assets/audio/ into webRoot & docRoot
    if (!is_file($webFile) && $legacyFile !== '' && is_file($legacyFile) && filesize($legacyFile) >= 128) {
        if (is_dir(dirname($webFile)) || @mkdir(dirname($webFile), 0775, true)) {
            @copy($legacyFile, $webFile);
            @chmod($webFile, 0644);
        }
    }
    if ($docFile !== '' && $docFile !== $webFile && is_file($webFile) && !is_file($docFile)) {
        if (is_dir(dirname($docFile)) || @mkdir(dirname($docFile), 0775, true)) {
            @copy($webFile, $docFile);
            @chmod($docFile, 0644);
        }
    }

    foreach ([$docFile, $webFile, $legacyFile] as $candidate) {
        if ($candidate !== '' && is_file($candidate) && is_readable($candidate) && filesize($candidate) >= 128) {
            return $candidate;
        }
    }
    return null;
}

$origin = 'https://beyondimagination.co.technology';
$feedUrl = $origin . '/dailybreath/podcast/rss.xml';
$coverUrl = $origin . '/dailybreath/assets/icons/dailybreath-podcast-cover.png';
$webRoot = dirname(__DIR__, 2);
$docRoot = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
$legacyCoreRoot = dirname(__DIR__, 4) . '/lib/core';

$episodesByDate = [];
$tz = new DateTimeZone('America/Vancouver');
$today = (new DateTimeImmutable('now', $tz))->format('Y-m-d');

try {
    $pdo = beyond_db();
    dailybreath_ensure_content_table($pdo);
    dailybreath_ensure_audio_table($pdo);

    // 1. Approved daily content rows with saved audio
    $query = $pdo->prepare("SELECT * FROM dailybreath_daily_content WHERE tradition='bible' AND locale='en' AND status='published' AND publish_date<=? ORDER BY publish_date DESC LIMIT 60");
    $query->execute([$today]);
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $content) {
        $date = (string)($content['publish_date'] ?? '');
        if ($date === '' || isset($episodesByDate[$date])) continue;
        $audio = dailybreath_published_audio($pdo, $content);
        if (!$audio) continue;
        $path = parse_url((string)$audio['audio_url'], PHP_URL_PATH);
        if (!is_string($path)) continue;
        $file = dailybreath_rss_resolve_audio_file($path, $webRoot, $docRoot, $legacyCoreRoot);
        if ($file === null) continue;

        $dateTime = new DateTimeImmutable($date . ' 06:00:00', $tz);
        $reference = trim((string)$content['reference']);
        $passage = trim((string)$content['passage']);
        $description = $reference . ' (World English Bible): ' . $passage;
        if (trim((string)($content['reflection'] ?? '')) !== '') {
            $description .= ' ' . trim((string)$content['reflection']);
        }
        $bytes = (int)filesize($file);
        $durationSec = max(10, (int)round($bytes / 16000));
        $episodesByDate[$date] = [
            'date' => $date,
            'title' => 'Verse of the Day — ' . $reference . ' (' . $dateTime->format('F j, Y') . ')',
            'description' => $description,
            'guid' => 'dailybreath-verse-' . $date,
            'pubDate' => $dateTime->format(DATE_RSS),
            'url' => $origin . $path,
            'length' => $bytes,
            'type' => str_ends_with(strtolower($path), '.wav') ? 'audio/wav' : 'audio/mpeg',
            'duration' => gmdate('H:i:s', $durationSec),
            'link' => $origin . '/dailybreath/daily.php?date=' . rawurlencode($date) . '&tradition=bible&lang=en',
        ];
    }

    // 2. Automatic daily ElevenLabs Bible narrations stored in dailybreath_daily_audio
    $audioQuery = $pdo->prepare("SELECT publish_date, audio_url FROM dailybreath_daily_audio WHERE tradition='bible' AND locale='en' AND publish_date<=? ORDER BY publish_date DESC LIMIT 60");
    $audioQuery->execute([$today]);
    foreach ($audioQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $date = (string)($row['publish_date'] ?? '');
        if ($date === '' || isset($episodesByDate[$date])) continue;
        $path = parse_url((string)($row['audio_url'] ?? ''), PHP_URL_PATH);
        if (!is_string($path) || $path === '') continue;
        $file = dailybreath_rss_resolve_audio_file($path, $webRoot, $docRoot, $legacyCoreRoot);
        if ($file === null) continue;

        $verse = dailybreath_verse_of_day($pdo, 'en', $date);
        $reference = trim((string)($verse['reference'] ?? 'Verse of the Day'));
        $passage = trim((string)($verse['text'] ?? ''));
        if ($passage === '') continue;

        $dateTime = new DateTimeImmutable($date . ' 06:00:00', $tz);
        $bytes = (int)filesize($file);
        $durationSec = max(10, (int)round($bytes / 16000));
        $episodesByDate[$date] = [
            'date' => $date,
            'title' => 'Verse of the Day — ' . $reference . ' (' . $dateTime->format('F j, Y') . ')',
            'description' => $reference . ' (World English Bible): ' . $passage,
            'guid' => 'dailybreath-verse-' . $date,
            'pubDate' => $dateTime->format(DATE_RSS),
            'url' => $origin . $path,
            'length' => $bytes,
            'type' => str_ends_with(strtolower($path), '.wav') ? 'audio/wav' : 'audio/mpeg',
            'duration' => gmdate('H:i:s', $durationSec),
            'link' => $origin . '/dailybreath/daily.php?date=' . rawurlencode($date) . '&tradition=bible&lang=en',
        ];
    }
} catch (Throwable $exception) {
    error_log('Daily Breath podcast feed: ' . $exception->getMessage());
}

// 3. Always include bundled MP3 episodes if not overridden so the feed is never empty for YouTube Podcasts
$bundledEpisodes = [
    '2026-10-25' => [
        'rel' => '/dailybreath/podcast/episodes/2026-10-25-isaiah-26-3.mp3',
        'title' => 'Verse of the Day — Isaiah 26:3 (October 25, 2026)',
        'description' => 'Isaiah 26:3 (World English Bible): You will keep whoever’s mind is steadfast in perfect peace, because he trusts in you.',
        'guid' => 'dailybreath-verse-2026-10-25',
        'pubDate' => 'Sun, 25 Oct 2026 13:00:00 +0000',
        'duration' => '00:00:15',
        'link' => $origin . '/dailybreath/daily.php?date=2026-10-25&tradition=bible&lang=en',
    ],
    '2026-09-25' => [
        'rel' => '/dailybreath/podcast/episodes/2026-09-25-daily-verse.mp3',
        'title' => 'Verse of the Day — Psalm 121:7 (September 25, 2026)',
        'description' => 'Psalm 121:7 (World English Bible): The LORD will keep you from all evil. He will keep your soul.',
        'guid' => 'dailybreath-verse-2026-09-25',
        'pubDate' => 'Fri, 25 Sep 2026 17:06:00 +0000',
        'duration' => '00:00:31',
        'link' => $origin . '/dailybreath/',
    ],
];

foreach ($bundledEpisodes as $bDate => $bMeta) {
    if ($bDate > $today || isset($episodesByDate[$bDate])) continue;
    $bFile = dailybreath_rss_resolve_audio_file($bMeta['rel'], $webRoot, $docRoot, '');
    if ($bFile === null) continue;
    $episodesByDate[$bDate] = [
        'date' => $bDate,
        'title' => $bMeta['title'],
        'description' => $bMeta['description'],
        'guid' => $bMeta['guid'],
        'pubDate' => $bMeta['pubDate'],
        'url' => $origin . $bMeta['rel'],
        'length' => (int)filesize($bFile),
        'type' => 'audio/mpeg',
        'duration' => $bMeta['duration'],
        'link' => $bMeta['link'],
    ];
}

krsort($episodesByDate);
$episodes = array_slice(array_values($episodesByDate), 0, 30);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd">
  <channel>
    <title>Daily Breath: Verse of the Day</title>
    <link><?=dailybreath_rss_e($origin)?>/dailybreath/</link>
    <description>A quiet daily reading from the World English Bible, with a brief moment to breathe and reflect.</description>
    <language>en-us</language>
    <copyright>Scripture text: World English Bible (public domain). Audio: Daily Breath.</copyright>
    <webMaster>support@beyondimagination.co.technology (Daily Breath)</webMaster>
    <managingEditor>support@beyondimagination.co.technology (Daily Breath)</managingEditor>
    <image><url><?=dailybreath_rss_e($coverUrl)?></url><title>Daily Breath: Verse of the Day</title><link><?=dailybreath_rss_e($origin)?>/dailybreath/</link></image>
    <atom:link href="<?=dailybreath_rss_e($feedUrl)?>" rel="self" type="application/rss+xml" />
    <itunes:author>Daily Breath</itunes:author>
    <itunes:type>episodic</itunes:type>
    <itunes:summary>A quiet daily reading from the World English Bible, with a brief moment to breathe and reflect.</itunes:summary>
    <itunes:owner><itunes:name>Daily Breath</itunes:name><itunes:email>support@beyondimagination.co.technology</itunes:email></itunes:owner>
    <itunes:image href="<?=dailybreath_rss_e($coverUrl)?>" />
    <itunes:category text="Religion &amp; Spirituality"><itunes:category text="Christianity" /></itunes:category>
    <itunes:explicit>false</itunes:explicit>
<?php foreach ($episodes as $episode): ?>
    <item>
      <title><?=dailybreath_rss_e($episode['title'])?></title>
      <link><?=dailybreath_rss_e($episode['link'])?></link>
      <description><?=dailybreath_rss_e($episode['description'])?></description>
      <guid isPermaLink="false"><?=dailybreath_rss_e($episode['guid'])?></guid>
      <pubDate><?=dailybreath_rss_e($episode['pubDate'])?></pubDate>
      <enclosure url="<?=dailybreath_rss_e($episode['url'])?>" length="<?=dailybreath_rss_e($episode['length'])?>" type="<?=dailybreath_rss_e($episode['type'] ?? 'audio/mpeg')?>" />
      <itunes:episodeType>full</itunes:episodeType>
<?php if (isset($episode['duration'])): ?>      <itunes:duration><?=dailybreath_rss_e($episode['duration'])?></itunes:duration>
<?php endif; ?>      <itunes:explicit>false</itunes:explicit>
    </item>
<?php endforeach; ?>
  </channel>
</rss>
