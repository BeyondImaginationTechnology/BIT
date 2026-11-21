<?php
declare(strict_types=1);
require_once __DIR__ . '/anime-schedule.php';
require_once __DIR__ . '/beyond-cartoons-schedule.php';
require_once __DIR__ . '/movies-schedule.php';
require_once __DIR__ . '/catalog-rotation.php';

function beyond_tv_catalog_hourly_rows(string $slug): array {
    $catalog = json_decode((string)@file_get_contents(__DIR__ . '/../data/catalog.json'), true) ?: [];
    $items = [];
    foreach (beyond_tv_catalog_entries_for_channel($catalog, $slug) as $entry) {
        $map = trim((string)($entry['archive_episode_map'] ?? ''));
        if ($map !== '') {
            $episodes = json_decode((string)@file_get_contents(__DIR__ . '/../data/' . basename($map)), true) ?: [];
            $preferred = [];
            foreach ($episodes as $episode) {
                if (!is_array($episode)) continue;
                $number = (int)($episode['episode'] ?? count($preferred) + 1);
                $extension = strtolower(pathinfo((string)($episode['video_url'] ?? $episode['file'] ?? ''), PATHINFO_EXTENSION));
                if (!isset($preferred[$number]) || $extension === 'mp4') $preferred[$number] = $episode;
            }
            ksort($preferred);
            foreach ($preferred as $number => $episode) {
                $items[] = [
                    'title' => (string)($episode['title'] ?? $entry['title']),
                    'lineup' => (string)$entry['title'] . ' · Episode ' . $number,
                    'duration' => max(300, (int)($episode['runtime_seconds'] ?? 1380)),
                ];
            }
        } else {
            $items[] = [
                'title' => (string)($entry['title'] ?? 'Beyond TV'),
                'lineup' => (string)($entry['genre'] ?? $entry['subtitle'] ?? 'Featured presentation'),
                'duration' => max(900, (int)($entry['runtime_seconds'] ?? 5400)),
            ];
        }
    }
    if (!$items) return [];

    $channelIcons = [
        'beyond-comedy' => '😂',
        'beyond-family' => '✨',
        'bubble-guppies' => '🐾',
        'preschool-francais' => '🇫🇷',
        'beyond-mystery' => '🕵️',
    ];
    $icon = $channelIcons[$slug] ?? '▶';

    $total = array_sum(array_column($items, 'duration'));
    $day = new DateTimeImmutable('today', new DateTimeZone('America/Vancouver'));
    $dayIndex = (int)$day->format('z');
    $dailyOffset = ($dayIndex * 7200 * 3) % $total;
    $rows = [];
    for ($hour = 0; $hour < 24; $hour += 2) {
        $position = ($dailyOffset + ($hour * 3600)) % $total;
        $selected = $items[0];
        foreach ($items as $item) {
            if ($position < $item['duration']) {
                $selected = $item;
                break;
            }
            $position -= $item['duration'];
        }
        $rows[] = [
            'start' => $hour,
            'end' => $hour + 2,
            'icon' => $icon,
            'title' => $selected['title'],
            'lineup' => $selected['lineup'],
        ];
    }
    return $rows;
}

function beyond_tv_cartoon_hourly_rows(): array {
    $day = new DateTimeImmutable('today', new DateTimeZone('America/Vancouver'));
    $rows = [];
    for ($hour = 0; $hour < 24; $hour += 2) {
        $state = beyond_cartoons_schedule_state($day->setTime($hour, 0));
        $playing = $state['playing'];
        $episode = (int)$playing['index'] + 1;
        $showTitle = (string)($playing['title'] ?? 'Beyond Cartoons');
        $blockTitle = (string)($state['current']['title'] ?? 'Cartoons');
        $rows[] = [
            'start' => $hour,
            'end' => $hour + 2,
            'icon' => (string)($state['current']['icon'] ?? '📺'),
            'title' => $showTitle,
            'lineup' => 'Ep ' . $episode . ' · ' . $blockTitle,
        ];
    }
    return $rows;
}

function beyond_tv_movie_hourly_rows(): array {
    $day=new DateTimeImmutable('today',new DateTimeZone('America/Vancouver'));$rows=[];
    for($hour=0;$hour<24;$hour+=2){$state=beyond_movies_schedule_state($day->setTime($hour,0));$movie=$state['current'];$rows[]=['start'=>$hour,'end'=>$hour+2,'icon'=>'🎬','title'=>(string)$movie['title'],'lineup'=>(string)($movie['year']??'').' · '.(string)($movie['genre']??$state['label'])];}
    return $rows;
}

function beyond_tv_confirmed_presentation_rows(string $slug, array $fallbackRows): array {
    $channels=json_decode((string)@file_get_contents(__DIR__.'/../data/channels.json'),true)?:[];$channel=null;
    foreach($channels as $candidate)if(($candidate['slug']??'')===$slug)$channel=$candidate;
    if(!$channel)return $fallbackRows;$title=(string)($channel['youtube_title']??$channel['now']??'');if($title==='')return $fallbackRows;
    $rows=[];foreach($fallbackRows as $row){$rows[]=['start'=>(int)$row['start'],'end'=>(int)$row['end'],'icon'=>(string)($row['icon']??'▶'),'title'=>$title,'lineup'=>(string)($row['title']??$channel['up_next']??'Featured presentation')];}return $rows;
}

function beyond_tv_channel_fallback_rows(array $channel): array {
    $title = trim((string)($channel['now'] ?? $channel['name'] ?? 'Beyond TV'));
    $lineup = trim((string)($channel['up_next'] ?? $channel['description'] ?? 'Curated live library'));
    if ($title === '') $title = 'Beyond TV';
    if ($lineup === '') $lineup = 'Curated live library';
    $rows = [];
    for ($hour = 0; $hour < 24; $hour += 2) {
        $rows[] = [
            'start' => $hour,
            'end' => $hour + 2,
            'icon' => (string)($channel['icon'] ?? '▶'),
            'title' => $title,
            'lineup' => $lineup,
        ];
    }
    return $rows;
}

function beyond_tv_after_dark_hourly_rows(): array {
    $hauntingEpisodes = json_decode((string)@file_get_contents(__DIR__ . '/../data/haunting-hour-library.json'), true) ?: [];
    $preferred = [];
    foreach ($hauntingEpisodes as $episode) {
        if (!is_array($episode) || empty($episode['video_url'])) continue;
        $number = (int)($episode['episode'] ?? 0);
        $extension = strtolower(pathinfo((string)$episode['video_url'], PATHINFO_EXTENSION));
        $episode['series'] = 'The Haunting Hour';
        if (!isset($preferred[$number]) || $extension === 'mp4') $preferred[$number] = $episode;
    }
    ksort($preferred);
    $hauntingList = array_slice(array_values($preferred), 0, 15);

    // Are You Afraid of the Dark? (Season 1)
    $ayaotd = json_decode((string)@file_get_contents(__DIR__ . '/../data/are-you-afraid-of-the-dark-season-1.json'), true) ?: [];
    $ayaotdList = [];
    foreach ($ayaotd as $episode) {
        if (!is_array($episode) || empty($episode['archive_file'])) continue;
        $ayaotdList[] = [
            'series' => 'Are You Afraid of the Dark?',
            'episode' => (int)($episode['episode'] ?? 1),
            'title' => (string)($episode['title'] ?? 'Episode'),
            'runtime_seconds' => 1440,
            'video_url' => 'https://archive.org/download/are-you-afraid-of-the-dark-1992-season01/' . rawurlencode((string)$episode['archive_file']),
        ];
    }

    $goosebumps = json_decode((string)@file_get_contents(__DIR__ . '/../data/goosebumps-library.json'), true) ?: [];
    $gooseList = [];
    foreach ($goosebumps as $episode) {
        if (is_array($episode) && !empty($episode['video_url'])) {
            $episode['series'] = 'Goosebumps';
            $gooseList[] = $episode;
        }
    }

    $ghostList = [];
    for ($episode = 1; $episode <= 20; $episode++) {
        $ghostList[] = [
            'series' => 'Ghost Stories',
            'episode' => $episode,
            'title' => 'Ghost Stories (2000) · Episode ' . $episode,
            'runtime_seconds' => 1380,
            'video_url' => 'https://archive.org/details/17.-ghost-stories-2000-dual-audio-dvdrip-960x-720-10bit-hevc',
        ];
    }

    // Interleave the 4 series round-robin so the channel never repeats the same show back-to-back
    $playlist = [];
    $maxCount = max(count($hauntingList), count($ayaotdList), count($gooseList), count($ghostList));
    for ($i = 0; $i < $maxCount; $i++) {
        if (isset($ayaotdList[$i])) $playlist[] = $ayaotdList[$i];
        if (isset($ghostList[$i])) $playlist[] = $ghostList[$i];
        if (isset($gooseList[$i])) $playlist[] = $gooseList[$i];
        if (isset($hauntingList[$i])) $playlist[] = $hauntingList[$i];
    }
    if (!$playlist) return [];

    $day = new DateTimeImmutable('today', new DateTimeZone('America/Vancouver'));
    $dayIndex = (int)$day->format('z');
    $rows = [];
    for ($hour = 0; $hour < 24; $hour += 2) {
        $slot = intdiv($hour, 2);
        $shift = ($dayIndex * 9 + $slot * 3) % count($playlist);
        $episode = $playlist[$shift];
        $series = (string)($episode['series'] ?? 'Are You Afraid of the Dark?');
        $epTitle = (string)($episode['title'] ?? 'Episode');
        $lineup = !empty($episode['is_movie']) ? 'Feature film' : 'S1 E'.(int)($episode['episode'] ?? 1).' · '.$epTitle;
        $rows[] = [
            'start' => $hour,
            'end' => $hour + 2,
            'icon' => in_array($series, ['Are You Afraid of the Dark?','Goosebumps','Ghost Stories'], true) ? '👻' : '🌙',
            'title' => $series,
            'lineup' => $lineup,
        ];
    }
    return $rows;
}

function beyond_tv_anime_rows(): array {
    return beyond_anime_guide_rows();
}

/**
 * Returns dynamic 2-hour schedule rows for any channel, rotating episodes and movies by date & time.
 */
function beyond_tv_channel_resolved_rows(string $slug, array $channelMeta = []): array {
    if ($slug === 'classic-cinema') {
        return beyond_tv_movie_hourly_rows();
    }
    if ($slug === 'beyond-after-dark') {
        return beyond_tv_after_dark_hourly_rows();
    }
    if ($slug === 'beyond-cartoons') {
        return beyond_tv_cartoon_hourly_rows();
    }
    if ($slug === 'yugioh-tv') {
        return beyond_tv_anime_rows();
    }
    if (in_array($slug, ['classic-cartoon-theater', 'beyond-retro-cartoons'], true)) {
        $state = beyond_classic_schedule_state();
        if (!empty($state['blocks'])) return $state['blocks'];
    }
    if (in_array($slug, ['bubble-guppies','preschool-francais','beyond-comedy','beyond-family','beyond-mystery'], true)) {
        $catalogRows = beyond_tv_catalog_hourly_rows($slug);
        if ($catalogRows) return $catalogRows;
    }
    $schedules = json_decode((string)@file_get_contents(__DIR__ . '/../data/channel-schedules.json'), true) ?: [];
    if (in_array($slug, ['space-tv','beyond-ancient','beyond-health'], true)) {
        $baseRows = $schedules[$slug] ?? beyond_tv_channel_fallback_rows($channelMeta);
        return beyond_tv_confirmed_presentation_rows($slug, $baseRows);
    }
    if (!empty($schedules[$slug])) {
        return $schedules[$slug];
    }
    return beyond_tv_channel_fallback_rows($channelMeta);
}

/** Kept under the original function name for backwards compatibility. */
function beyond_tv_eight_channel_guide(array $classicState, array $cartoonState): array {
    $featured = json_decode((string) @file_get_contents(__DIR__ . '/../data/featured-channels.json'), true) ?: [];
    $catalogue = json_decode((string) @file_get_contents(__DIR__ . '/../data/channels.json'), true) ?: [];
    $catalogueBySlug = [];
    foreach ($catalogue as $catalogueChannel) {
        $catalogueSlug = (string)($catalogueChannel['slug'] ?? '');
        if ($catalogueSlug !== '') $catalogueBySlug[$catalogueSlug] = $catalogueChannel;
    }
    $guide = [];
    foreach ($featured as $channel) {
        $slug = (string)($channel['slug'] ?? '');
        $channelMeta = array_merge($catalogueBySlug[$slug] ?? [], $channel);
        $isPreview = ($channelMeta['source_type'] ?? '') === 'placeholder';
        if (in_array($slug, ['classic-cartoon-theater', 'beyond-retro-cartoons'], true) && ($channelMeta['source_type'] ?? '') !== 'placeholder' && !empty($classicState['blocks'])) {
            $rows = $classicState['blocks'];
        } else {
            $rows = $isPreview && empty($channelMeta['slate_file'])
                ? []
                : beyond_tv_channel_resolved_rows($slug, $channelMeta);
        }
        $guide[] = [
            'slug' => $slug,
            'name' => (string)($channelMeta['name'] ?? $slug),
            'icon' => (string)($channelMeta['icon'] ?? '📺'),
            'access' => $isPreview ? 'Programming preview' : 'Free · Live library',
            'preview' => $isPreview,
            'rows' => $rows,
        ];
    }
    return $guide;
}

function beyond_tv_guide_block(array $rows, int $hour): array {
    foreach ($rows as $row) {
        if ($hour >= (int)($row['start'] ?? 0) && $hour < (int)($row['end'] ?? 0)) { return $row; }
    }
    return $rows[0] ?? ['start'=>0,'end'=>24,'icon'=>'▶','title'=>'Beyond TV','lineup'=>'Curated library'];
}
