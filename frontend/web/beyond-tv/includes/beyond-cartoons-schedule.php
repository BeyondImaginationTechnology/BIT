<?php
declare(strict_types=1);

/** Channel 2 confirmed-source scheduler.
 * Rotates the starting episode/source daily and keeps a fallback chain.
 */
function beyond_cartoons_schedule_state(?DateTimeImmutable $now = null): array
{
    $tz = new DateTimeZone('America/Vancouver');
    $now = ($now ?? new DateTimeImmutable('now', $tz))->setTimezone($tz);
    $hour = (int)$now->format('G');
    $dayIndex = (int)$now->format('z');

    $libraries = [
        'mr-bean' => ['title'=>'Mr. Bean: The Animated Series','id'=>'PLUJhKGzDNqVVdzmYhoY9xZyQGoNLwukQq','duration'=>660,'count'=>18],
        'courage' => ['title'=>'Courage the Cowardly Dog','id'=>'PLToQtMHGzmM0TTzBSVOfxrU-pgAZm6nlK','duration'=>1320,'count'=>13],
        'adventure-time' => ['title'=>'Adventure Time','id'=>'PLjW1ObFDddxNu8bA8-J_FYh-_S6v270PW','duration'=>660,'count'=>26],
        'yugioh' => ['title'=>'Yu-Gi-Oh! Season 1','id'=>'PLXBcsPKqNstD_1Km3OzyynMJdcJSQEmiz','duration'=>1440,'count'=>49],
        'zatch-bell' => ['title'=>'Zatch Bell! Season 1','type'=>'archive','id'=>'zatch-bell-collection','duration'=>1320,'count'=>50,'template'=>'Zatch Bell/Season 1/Zatch Bell S01E%02d.mp4'],
    ];

    $seriesOrder = [
        ['library'=>'mr-bean', 'title'=>'Cartoon Comedy', 'lineup'=>'Mr. Bean: The Animated Series', 'icon'=>'🧸'],
        ['library'=>'courage', 'title'=>'Courage Mystery', 'lineup'=>'Courage the Cowardly Dog', 'icon'=>'🐶'],
        ['library'=>'adventure-time', 'title'=>'Land of Ooo Adventure', 'lineup'=>'Adventure Time', 'icon'=>'🌈'],
        ['library'=>'yugioh', 'title'=>'Duel Monsters Arena', 'lineup'=>'Yu-Gi-Oh! Season 1', 'icon'=>'🃏'],
        ['library'=>'zatch-bell', 'title'=>'Mamodo Battles', 'lineup'=>'Zatch Bell! Season 1', 'icon'=>'⚡'],
    ];

    $blocks = [];
    for ($s = 0; $s < 12; $s++) {
        $seriesIndex = ($s + ($dayIndex * 2)) % count($seriesOrder);
        $blocks[] = [
            'start' => $s * 2,
            'end' => ($s + 1) * 2,
            'title' => $seriesOrder[$seriesIndex]['title'],
            'lineup' => $seriesOrder[$seriesIndex]['lineup'],
            'icon' => $seriesOrder[$seriesIndex]['icon'],
            'library' => $seriesOrder[$seriesIndex]['library'],
        ];
    }

    $slot = intdiv($hour, 2);
    $current = $blocks[$slot];
    $next = $blocks[($slot + 1) % count($blocks)];
    $source = $libraries[$current['library']];
    $slotStart = $now->setTime($slot * 2, 0, 0);
    $elapsed = max(0, $now->getTimestamp() - $slotStart->getTimestamp());
    $dailyStart = ($dayIndex * 3 + $slot * 2) % max(1, (int)$source['count']);
    $episodeOffset = (int)floor($elapsed / max(1, (int)$source['duration']));
    $episodeIndex = ($dailyStart + $episodeOffset) % max(1, (int)$source['count']);
    $startOffset = $elapsed % max(1, (int)$source['duration']);

    if (($source['type'] ?? 'youtube') === 'archive') {
        $archiveFile = sprintf((string)$source['template'], $episodeIndex + 1);
        $embed = 'https://archive.org/download/' . rawurlencode((string)$source['id']) . '/' . str_replace('%2F', '/', rawurlencode($archiveFile));
    } else {
        $query=['list'=>$source['id'],'index'=>$episodeIndex,'start'=>$startOffset,'autoplay'=>1,'mute'=>1,'controls'=>1,'rel'=>0,'playsinline'=>1];
        $embed='https://www.youtube-nocookie.com/embed/videoseries?'.http_build_query($query);
    }

    return [
        'timezone'=>'America/Vancouver','timezone_label'=>$now->format('T'),'time_label'=>$now->format('g:i A'),'date_label'=>$now->format('l, F j'),
        'current'=>$current,'next'=>$next,'blocks'=>$blocks,
        'playing'=>['type'=>(($source['type'] ?? 'youtube') === 'archive' ? 'archive_video' : 'playlist'),'id'=>$source['id'],'title'=>$source['title'],'index'=>$episodeIndex],
        'fallbacks'=>[
            ['type'=>'playlist','id'=>$source['id'],'title'=>$source['title']],
            ['type'=>'last_successful','library'=>$current['library']],
            ['type'=>'intermission','title'=>'Beyond TV intermission'],
        ],
        'start_offset'=>$startOffset,'embed_url'=>$embed,'server_time'=>$now->getTimestamp(),
    ];
}
