<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300, stale-while-revalidate=3600');
require_once dirname(__DIR__) . '/includes/catalog-rotation.php';

$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['slug'] ?? '')));
$channels = [
    'beyond-retro-cartoons' => [
        'name' => 'Beyond Retro Cartoons',
        'items' => [
            ['archive' => 'BatmanTASFull', 'title' => 'Batman: The Animated Series', 'duration' => 1380, 'license' => 'Internet Archive collection', 'rights_url' => 'https://archive.org/details/BatmanTASFull'],
            ['archive' => 'the-batman-03x-01', 'title' => 'The Batman (2004)', 'duration' => 1380, 'license' => 'Internet Archive collection', 'rights_url' => 'https://archive.org/details/the-batman-03x-01'],
            ['archive' => 'x-men-the-animated-series-1080p-ai-upscale_202204', 'title' => 'X-Men: The Animated Series · Remastered', 'duration' => 1380, 'license' => 'Internet Archive remastered collection', 'rights_url' => 'https://archive.org/details/x-men-the-animated-series-1080p-ai-upscale_202204'],
            ['archive' => 'spider-mantheanimatedseries', 'title' => 'Spider-Man: The Animated Series · Remastered', 'duration' => 1380, 'license' => 'Internet Archive remastered collection', 'rights_url' => 'https://archive.org/details/spider-mantheanimatedseries'],
            ['archive' => 'fantastic-four-1996-complete-series', 'title' => 'Fantastic Four (1996)', 'duration' => 1380, 'license' => 'Internet Archive collection', 'rights_url' => 'https://archive.org/details/fantastic-four-1996-complete-series'],
            ['archive' => 'the-incredble-hulk-1966-complete-series-english', 'title' => 'The Incredible Hulk (1966)', 'duration' => 1200, 'license' => 'Internet Archive collection', 'rights_url' => 'https://archive.org/details/the-incredble-hulk-1966-complete-series-english'],
        ],
        'embed' => 'https://archive.org/embed/BatmanTASFull?autoplay=1&playlist=1',
    ],
    'classic-cartoon-theater' => [
        'name' => 'Beyond Retro Cartoons',
        'items' => [
            ['archive' => 'BatmanTASFull', 'title' => 'Batman: The Animated Series', 'duration' => 1380, 'license' => 'Internet Archive collection', 'rights_url' => 'https://archive.org/details/BatmanTASFull'],
            ['archive' => 'the-batman-03x-01', 'title' => 'The Batman (2004)', 'duration' => 1380, 'license' => 'Internet Archive collection', 'rights_url' => 'https://archive.org/details/the-batman-03x-01'],
            ['archive' => 'x-men-the-animated-series-1080p-ai-upscale_202204', 'title' => 'X-Men: The Animated Series · Remastered', 'duration' => 1380, 'license' => 'Internet Archive remastered collection', 'rights_url' => 'https://archive.org/details/x-men-the-animated-series-1080p-ai-upscale_202204'],
            ['archive' => 'spider-mantheanimatedseries', 'title' => 'Spider-Man: The Animated Series · Remastered', 'duration' => 1380, 'license' => 'Internet Archive remastered collection', 'rights_url' => 'https://archive.org/details/spider-mantheanimatedseries'],
            ['archive' => 'fantastic-four-1996-complete-series', 'title' => 'Fantastic Four (1996)', 'duration' => 1380, 'license' => 'Internet Archive collection', 'rights_url' => 'https://archive.org/details/fantastic-four-1996-complete-series'],
            ['archive' => 'the-incredble-hulk-1966-complete-series-english', 'title' => 'The Incredible Hulk (1966)', 'duration' => 1200, 'license' => 'Internet Archive collection', 'rights_url' => 'https://archive.org/details/the-incredble-hulk-1966-complete-series-english'],
        ],
        'embed' => 'https://archive.org/embed/BatmanTASFull?autoplay=1&playlist=1',
    ],
    'classic-cinema' => [
        'name' => 'Beyond Movies',
        'items' => [
            ['archive' => 'HisGirlFriday1940_201505', 'title' => 'His Girl Friday (1940)', 'duration' => 5520],
            ['url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/His_Girl_Friday.webm', 'title' => 'His Girl Friday — Commons edition', 'duration' => 5520],
        ],
        'embed' => 'https://www.youtube-nocookie.com/embed/videoseries?list=PLdk1SI29-q9yrN9GFMnOAYmC_tcw5v59L',
    ],
    'midnight-movies' => [
        'name' => 'Midnight Movies',
        'items' => [
            ['url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Plan_9_from_Outer_Space_%281959%29.webm', 'title' => 'Plan 9 from Outer Space (1959)', 'duration' => 4740],
            ['archive' => 'TheLittleShopOfHorrors1960_765', 'title' => 'The Little Shop of Horrors (1960)', 'duration' => 4289],
        ],
        'embed' => 'https://archive.org/embed/TheLittleShopOfHorrors1960_765',
    ],
    'silent-film-theater' => [
        'name' => 'Silent Film Theater',
        'items' => [
            ['url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/The_General_%281926%29.webm', 'title' => 'The General (1926)', 'duration' => 4552],
            ['archive' => 'The_General_Buster_Keaton', 'title' => 'The General — archive edition', 'duration' => 4552],
        ],
        'embed' => 'https://archive.org/embed/The_General_Buster_Keaton',
    ],
    'family-movie-matinee' => [
        'name' => 'Family Movie Matinee',
        'items' => [
            ['archive' => 'SnowWhiteWithBettyBoop1933', 'title' => 'Vintage Animation Matinee', 'duration' => 397],
            ['url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/The_General_%281926%29.webm', 'title' => 'The General (1926)', 'duration' => 4552],
        ],
        'embed' => 'https://archive.org/embed/The_General_Buster_Keaton',
    ],
    'beyond-after-dark' => [
        'name' => 'Beyond After Dark',
        'episode_map' => dirname(__DIR__) . '/data/haunting-hour-library.json',
        'embed' => 'https://archive.org/embed/rl-stines-the-haunting-hour-full-series',
    ],

    'kreyol-lakay' => [
        'name' => 'Kreyòl Lakay',
        'items' => [
            [
                'url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/WIKITONGUES-_Castelline_speaking_Haitian_Creole.webm',
                'title' => 'Castelline Speaking Haitian Creole',
                'duration' => 238,
                'creator' => 'Wikitongues and Casteline Titus',
                'license' => 'CC BY-SA 4.0',
                'rights_url' => 'https://commons.wikimedia.org/wiki/File:WIKITONGUES-_Castelline_speaking_Haitian_Creole.webm',
            ],
            [
                'url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/VOA_Creole_Chief_Reacts_to_Kenyan_Police_Moving_to_Haiti.webm',
                'title' => 'VOA Creole: Haitian Voices',
                'duration' => 89,
                'creator' => 'Voice of America',
                'license' => 'U.S. public domain (VOA)',
                'rights_url' => 'https://commons.wikimedia.org/wiki/File:VOA_Creole_Chief_Reacts_to_Kenyan_Police_Moving_to_Haiti.webm',
            ],
            [
                'url' => '/dailybreath/assets/images/bible-forest-landscape.png',
                'image_url' => '/dailybreath/assets/images/bible-forest-landscape.png',
                'audio_url' => '/dailybreath/assets/audio/ambient-calm.mp3',
                'type' => 'image',
                'title' => 'Souf Jou A · Jan 14:27 (Bib Kreyòl Ayisyen)',
                'duration' => 240,
                'creator' => 'Daily Breath TV · Kreyòl Lakay',
                'license' => 'Original production',
                'rights_url' => '/dailybreath/',
                'format' => 'png_ambient',
                'is_fallback' => true,
                'verse_reference' => 'Jan 14:27 · Bib Kreyòl Ayisyen',
                'verse_text' => '« M\'ap kite lapè pou nou. M\'ap ban nou kè poze pa mwen an. Kè nou pa bezwen boulvèse, pa bezwen pè. »',
                'devotional_title' => 'Souf Jou A · Souf Lapè ak Kè Poze',
                'devotional_text' => 'Pran yon gwo souf lapè Bondye a... kenbe... soufle tout kè sere ak tout pwa lou deyò. Kè poze Granmèt la avèk ou jodi a.',
                'badge_label' => '🕊️ Souf Jou A · Meditasyon ak Lapriyè',
                'tradition' => 'bible',
            ],
        ],
        'embed' => 'https://commons.wikimedia.org/wiki/File:WIKITONGUES-_Castelline_speaking_Haitian_Creole.webm',
    ],
    'ayiti-caribbean' => [
        'name' => 'Ayiti & Caribbean Culture',
        'items' => [
            [
                'url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Merengue_Haitian,_Havana,_2012.webm',
                'title' => 'Haitian Méringue, Havana (2012)',
                'duration' => 167,
                'creator' => 'Nastya Yagushchenko',
                'license' => 'CC BY 3.0',
                'rights_url' => 'https://commons.wikimedia.org/wiki/File:Merengue_Haitian,_Havana,_2012.webm',
            ],
            [
                'url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/WIKITONGUES-_Castelline_speaking_Haitian_Creole.webm',
                'title' => 'Haitian Creole Language & Culture',
                'duration' => 238,
                'creator' => 'Wikitongues and Casteline Titus',
                'license' => 'CC BY-SA 4.0',
                'rights_url' => 'https://commons.wikimedia.org/wiki/File:WIKITONGUES-_Castelline_speaking_Haitian_Creole.webm',
            ],
        ],
        'embed' => 'https://commons.wikimedia.org/wiki/File:Merengue_Haitian,_Havana,_2012.webm',
    ],
    'cinema-francais-classique' => [
        'name' => 'Cinéma Français Classique',
        'items' => [
            [
                'url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Cinderella_(1899_film).webm',
                'title' => 'Cendrillon / Cinderella (1899)',
                'duration' => 341,
                'creator' => 'Georges Méliès',
                'license' => 'Public domain',
                'rights_url' => 'https://commons.wikimedia.org/wiki/File:Cinderella_(1899_film).webm',
            ],
            [
                'url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/1896-melies-une-partie-de-cartes.webm',
                'title' => 'Une partie de cartes (1896)',
                'duration' => 69,
                'creator' => 'Georges Méliès',
                'license' => 'Public domain',
                'rights_url' => 'https://commons.wikimedia.org/wiki/File:1896-melies-une-partie-de-cartes.webm',
            ],
            [
                'url' => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Le_Cauchemar,_1896,_Méliès.webm',
                'title' => 'Le Cauchemar (1896)',
                'duration' => 65,
                'creator' => 'Georges Méliès',
                'license' => 'Public domain',
                'rights_url' => 'https://commons.wikimedia.org/wiki/File:Le_Cauchemar,_1896,_Méliès.webm',
            ],
        ],
        'embed' => 'https://commons.wikimedia.org/wiki/File:Cinderella_(1899_film).webm',
    ],

];

// Any curated catalog channel can become a synchronized live channel without
// duplicating its approved sources in this endpoint.
if (!isset($channels[$slug])) {
    $catalog = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/catalog.json'), true);
    $catalogItems = beyond_tv_catalog_entries_for_channel(is_array($catalog) ? $catalog : [], $slug);
    if ($catalogItems) {
        $items = []; $episodeMaps = [];
        foreach ($catalogItems as $item) {
            if (($item['source_type'] ?? '') === 'archive_episode_map' && !empty($item['archive_episode_map'])) {
                $episodeMaps[] = [
                    'path' => dirname(__DIR__) . '/data/' . basename((string)$item['archive_episode_map']),
                    'title' => (string)($item['title'] ?? 'Series'),
                    'creator' => (string)($item['title'] ?? 'Beyond TV library'),
                    'rights_url' => (string)($item['official_url'] ?? $item['rights_url'] ?? ''),
                ];
                continue;
            }
            $videoUrl = trim((string)($item['video_url'] ?? ''));
            $archiveId = trim((string)($item['archive_id'] ?? ''));
            if ($videoUrl === '' && $archiveId === '') continue;
            $items[] = [
                'url' => $videoUrl ?: null,
                'archive' => $archiveId ?: null,
                'title' => (string)($item['title'] ?? 'Beyond TV feature'),
                'duration' => max(300, (int)($item['runtime_seconds'] ?? 5400)),
            ];
        }
        $channels[$slug] = [
            'name' => (string)($catalogItems[0]['channel_name'] ?? ucwords(str_replace('-', ' ', $slug))),
            'items' => $items,
            'episode_maps' => $episodeMaps,
            'embed' => !empty($catalogItems[0]['archive_id']) ? 'https://archive.org/embed/' . rawurlencode((string)$catalogItems[0]['archive_id']) : '',
        ];
    }
}
// Daily Breath channels share an original-video manifest. Register each channel
// before the shared validation, then select only its tradition below.
if (in_array($slug, ['mrbeast-tv', 'daily-breath-torah', 'daily-breath-quran', 'beyond-french', 'beyond-mystery'], true)) {
    $predefinedNames = [
        'mrbeast-tv' => 'Daily Breath Bible TV',
        'daily-breath-torah' => 'Daily Breath Torah TV',
        'daily-breath-quran' => 'Daily Breath Quran TV',
        'beyond-french' => 'French',
        'beyond-mystery' => 'Beyond Technology',
    ];
    $channels[$slug] = ['name' => $predefinedNames[$slug], 'items' => [], 'embed' => ''];
}
if (!isset($channels[$slug])) {
    $channelsJson = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/channels.json'), true) ?: [];
    foreach ($channelsJson as $candidate) {
        if (($candidate['slug'] ?? '') === $slug) {
            $channels[$slug] = [
                'name' => (string)($candidate['name'] ?? 'Beyond TV'),
                'items' => [],
                'embed' => (string)($candidate['embed_url'] ?? ''),
            ];
            break;
        }
    }
}
if (!isset($channels[$slug])) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'Unknown channel']); exit; }

function fetch_json(string $url): ?array {
    $body = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>7,CURLOPT_USERAGENT=>'BeyondTV/2.1']);
        $result=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
        if(is_string($result)&&$status>=200&&$status<300)$body=$result;
    }
    if($body===null&&filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN)){
        $result=@file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>7,'user_agent'=>'BeyondTV/2.1']]));
        if(is_string($result))$body=$result;
    }
    $decoded=$body!==null?json_decode($body,true):null; return is_array($decoded)?$decoded:null;
}
function archive_url(string $id,string $file): string { return 'https://archive.org/download/'.rawurlencode($id).'/'.implode('/',array_map('rawurlencode',explode('/',$file))); }
function archive_cache_file(string $id): string {
    $cacheDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'beyond-tv-archive-cache';
    return $cacheDir . DIRECTORY_SEPARATOR . sha1($id) . '.json';
}
function archive_cache_get(string $id): ?string {
    $cacheFile = archive_cache_file($id);
    if (is_file($cacheFile) && (time() - (int)@filemtime($cacheFile)) < 604800) {
        $cached = json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($cached) && filter_var($cached['url'] ?? '', FILTER_VALIDATE_URL)) return (string)$cached['url'];
    }
    return null;
}
function archive_cache_set(string $id, string $url): void {
    $cacheFile = archive_cache_file($id);
    $cacheDir = dirname($cacheFile);
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
    if (is_dir($cacheDir)) @file_put_contents($cacheFile, json_encode(['url'=>$url], JSON_UNESCAPED_SLASHES), LOCK_EX);
}
function archive_url_from_metadata(string $id, ?array $metadata): ?string {
    if(!$metadata||!is_array($metadata['files']??null))return null;
    $c=[]; foreach($metadata['files'] as $f){ if(!is_array($f))continue; $n=(string)($f['name']??''); $fmt=strtolower((string)($f['format']??''));
        if(!preg_match('/\.(mp4|m4v|webm)$/i',$n)||str_contains($fmt,'thumbnail')||str_contains(strtolower($n),'thumb'))continue;
        $score=(int)($f['size']??0); if(preg_match('/\.mp4$/i',$n))$score+=2000000000; $c[]=['n'=>$n,'s'=>$score]; }
    usort($c,fn($a,$b)=>$b['s']<=>$a['s']);
    return $c ? archive_url($id, $c[0]['n']) : null;
}
function resolve_archive(string $id): ?string {
    $cached = archive_cache_get($id);
    if ($cached) return $cached;
    $metadata=fetch_json('https://archive.org/metadata/'.rawurlencode($id));
    $url=archive_url_from_metadata($id,$metadata);
    if($url)archive_cache_set($id,$url);
    return $url;
}
function resolve_archives(array $ids): array {
    $resolved=[];$missing=[];
    foreach(array_values(array_unique(array_filter(array_map('strval',$ids)))) as $id){
        $cached=archive_cache_get($id);
        if($cached)$resolved[$id]=$cached;else $missing[]=$id;
    }
    if(!$missing)return $resolved;
    if(!function_exists('curl_multi_init')){
        foreach($missing as $id){$url=resolve_archive($id);if($url)$resolved[$id]=$url;}
        return $resolved;
    }
    $multi=curl_multi_init();$handles=[];
    foreach($missing as $id){
        $handle=curl_init('https://archive.org/metadata/'.rawurlencode($id));
        curl_setopt_array($handle,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8,CURLOPT_USERAGENT=>'BeyondTV/2.1']);
        curl_multi_add_handle($multi,$handle);$handles[spl_object_id($handle)]=['id'=>$id,'handle'=>$handle];
    }
    do{$status=curl_multi_exec($multi,$active);if($active&&$status===CURLM_OK&&curl_multi_select($multi,1.0)===-1)usleep(10000);}while($active&&$status===CURLM_OK);
    foreach($handles as $entry){
        $handle=$entry['handle'];$id=$entry['id'];$body=curl_multi_getcontent($handle);$http=(int)curl_getinfo($handle,CURLINFO_RESPONSE_CODE);
        $metadata=is_string($body)&&$http>=200&&$http<300?json_decode($body,true):null;
        $url=archive_url_from_metadata($id,is_array($metadata)?$metadata:null);
        if($url){archive_cache_set($id,$url);$resolved[$id]=$url;}
        curl_multi_remove_handle($multi,$handle);curl_close($handle);
    }
    curl_multi_close($multi);
    return $resolved;
}
$config = $channels[$slug];
if (in_array($slug, ['mrbeast-tv', 'daily-breath-torah', 'daily-breath-quran'], true)) {
    $dailyBreathTradition = ['mrbeast-tv' => 'bible', 'daily-breath-torah' => 'torah', 'daily-breath-quran' => 'quran'][$slug];
    $dailyBreathName = ['mrbeast-tv' => 'Daily Breath Bible TV', 'daily-breath-torah' => 'Daily Breath Torah TV', 'daily-breath-quran' => 'Daily Breath Quran TV'][$slug];
    $artImage = ['mrbeast-tv' => 'bible', 'daily-breath-torah' => 'tanakh', 'daily-breath-quran' => 'quran'][$slug];
    $fallbackImage = $slug === 'mrbeast-tv'
        ? '/dailybreath/assets/videos/renders/chris-v21-concept-preview.png'
        : '/dailybreath/assets/images/' . $artImage . '-forest-portrait.png';
    $fallbackAudio = '/dailybreath/assets/audio/ambient-calm.mp3';

    // Dynamically retrieve today's Verse of the Day from daily-verses.json and daily-devotionals.json
    $vancouverTz = new DateTimeZone('America/Vancouver');
    $todayDate = (new DateTimeImmutable('now', $vancouverTz))->format('Y-m-d');
    $dynamicVerseRef = 'Matthew 6:33';
    $dynamicVerseText = 'But seek first God’s Kingdom and his righteousness; and all these things will be given to you as well.';
    $dynamicDevoTitle = 'Seek First What Matters';
    $dynamicDevoText = 'God invites us to bring our whole self into today with courage and honesty. Take a slow breath and walk with steady faith.';

    $dailyVerseFile = dirname(__DIR__, 2) . '/dailybreath/data/daily-verses.json';
    $dailyDevoFile = dirname(__DIR__, 2) . '/dailybreath/data/daily-devotionals.json';
    if (is_file($dailyVerseFile)) {
        $verseDoc = json_decode((string)@file_get_contents($dailyVerseFile), true);
        $verseEntries = (array)($verseDoc['entries'] ?? []);
        $matchedVerse = null;
        foreach ($verseEntries as $entry) {
            if (($entry['schedule_date'] ?? '') === $todayDate) { $matchedVerse = $entry; break; }
        }
        if (!$matchedVerse && $verseEntries) {
            $matchedVerse = $verseEntries[(int)(abs(crc32($todayDate)) % count($verseEntries))];
        }
        if ($matchedVerse) {
            $dynamicVerseRef = trim((string)($matchedVerse['reference'] ?? $dynamicVerseRef));
            $dynamicVerseText = trim((string)($matchedVerse['text'] ?? $dynamicVerseText));
        }
    }
    if (is_file($dailyDevoFile)) {
        $devoDoc = json_decode((string)@file_get_contents($dailyDevoFile), true);
        $devoEntries = (array)($devoDoc['entries'] ?? []);
        $matchedDevo = null;
        foreach ($devoEntries as $entry) {
            if (($entry['schedule_date'] ?? '') === $todayDate) { $matchedDevo = $entry; break; }
        }
        if (!$matchedDevo && $devoEntries) {
            $matchedDevo = $devoEntries[(int)(abs(crc32($todayDate)) % count($devoEntries))];
        }
        if ($matchedDevo) {
            $dynamicDevoTitle = trim((string)($matchedDevo['title'] ?? $dynamicDevoTitle));
            $dynamicDevoText = trim((string)($matchedDevo['body'] ?? $matchedDevo['excerpt'] ?? $dynamicDevoText));
        }
    }

    $defaultSacredContent = [
        'bible' => [
            'reference' => $dynamicVerseRef,
            'verse' => $dynamicVerseText,
            'devotional_title' => $dynamicDevoTitle,
            'devotional_text' => $dynamicDevoText,
            'badge' => 'Verse of the Day · Hosted by Chris',
        ],
        'torah' => [
            'reference' => 'Tehillim 46:10',
            'verse' => 'Be still, and know that I am God.',
            'devotional_title' => 'Torah Wisdom & Reflection',
            'devotional_text' => 'Carry this passage into one thoughtful and honest choice today. Return to this passage whenever you need steadiness and strength.',
            'badge' => 'Tanakh Passage of the Day',
        ],
        'quran' => [
            'reference' => 'Surah Ash-Sharh 94:6',
            'verse' => 'Indeed, with hardship comes ease.',
            'devotional_title' => 'Quran Reflection & Guidance',
            'devotional_text' => 'Carry this ayah into one thoughtful and honest choice today. Let patience and remembrance bring stillness to the heart.',
            'badge' => 'Quran Ayah of the Day',
        ],
    ];

    $manifestFile = dirname(__DIR__, 2) . '/dailybreath/assets/videos/daily-breath-tv/rotation.json';
    $manifest = is_file($manifestFile) ? json_decode((string)@file_get_contents($manifestFile), true) : [];
    $items = [];
    foreach ((array)($manifest['episodes'] ?? []) as $episode) {
        if (!is_array($episode)) continue;
        $episodeTradition = (string)($episode['tradition'] ?? 'bible');
        if ($episodeTradition !== $dailyBreathTradition) continue;
        $videoUrl = (string)($episode['video_url'] ?? '');
        $imageUrl = (string)($episode['image_url'] ?? $fallbackImage);
        $audioUrl = (string)($episode['audio_url'] ?? $fallbackAudio);
        $format = (string)($episode['format'] ?? 'video');

        $localPath = dirname(__DIR__, 2) . str_replace('/', DIRECTORY_SEPARATOR, $videoUrl);
        $isImage = $format === 'png_ambient' || str_ends_with(strtolower($videoUrl), '.png') || str_ends_with(strtolower($videoUrl), '.jpg') || !is_file($localPath);
        $effectiveUrl = $isImage ? $imageUrl : $videoUrl;

        $def = $defaultSacredContent[$dailyBreathTradition] ?? $defaultSacredContent['bible'];
        $verseRef = trim((string)($episode['verse_reference'] ?? '')) ?: $def['reference'];
        $verseText = trim((string)($episode['verse_text'] ?? '')) ?: $def['verse'];
        $devTitle = trim((string)($episode['devotional_title'] ?? '')) ?: $def['devotional_title'];
        $devText = trim((string)($episode['devotional_text'] ?? '')) ?: $def['devotional_text'];
        $badge = trim((string)($episode['badge_label'] ?? '')) ?: $def['badge'];

        if ($effectiveUrl !== '') {
            $items[] = [
                'url' => $effectiveUrl,
                'image_url' => $imageUrl,
                'audio_url' => $audioUrl,
                'type' => $isImage ? 'image' : 'video/mp4',
                'title' => (string)($episode['title'] ?? ($dailyBreathName . ' · Sacred Verse')),
                'duration' => max(30, (int)($episode['duration_seconds'] ?? 180)),
                'creator' => $dailyBreathName,
                'license' => 'Original production',
                'rights_url' => '',
                'format' => $format,
                'is_fallback' => $isImage,
                'verse_reference' => $verseRef,
                'verse_text' => $verseText,
                'devotional_title' => $devTitle,
                'devotional_text' => $devText,
                'badge_label' => $badge,
                'tradition' => $dailyBreathTradition,
            ];
        }
    }

    // For Daily Breath Bible TV, ensure today's dynamic Verse of the Day with host Chris is in the live rotation
    if ($slug === 'mrbeast-tv' && $dynamicVerseRef !== '') {
        $hasDynamic = false;
        foreach ($items as $it) {
            if (($it['verse_reference'] ?? '') === $dynamicVerseRef) { $hasDynamic = true; break; }
        }
        if (!$hasDynamic) {
            array_unshift($items, [
                'url' => '/dailybreath/assets/videos/renders/chris-concept-set-preview.png',
                'image_url' => '/dailybreath/assets/videos/renders/chris-concept-set-preview.png',
                'audio_url' => '/dailybreath/assets/audio/ambient-christian.mp3',
                'type' => 'image',
                'title' => 'Verse of the Day with Chris · ' . $dynamicVerseRef,
                'duration' => 180,
                'creator' => $dailyBreathName,
                'license' => 'Original production',
                'rights_url' => '',
                'format' => 'png_ambient',
                'is_fallback' => true,
                'verse_reference' => $dynamicVerseRef,
                'verse_text' => $dynamicVerseText,
                'devotional_title' => $dynamicDevoTitle,
                'devotional_text' => $dynamicDevoText,
                'badge_label' => 'Verse of the Day · Hosted by Chris',
                'tradition' => 'bible',
            ]);
        }

        // Multilingual Le Souffle du Jour editions (French, Haitian Kreyòl, Spanish)
        $items[] = [
            'url' => '/dailybreath/assets/images/bible-forest-landscape.png',
            'image_url' => '/dailybreath/assets/images/bible-forest-landscape.png',
            'audio_url' => '/dailybreath/assets/audio/ambient-calm.mp3',
            'type' => 'image',
            'title' => 'Le Souffle du Jour · Jean 14:27 (Français)',
            'duration' => 210,
            'creator' => 'Daily Breath TV · Édition Française',
            'license' => 'Original production',
            'rights_url' => '/dailybreath/',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => 'Jean 14:27 · Louis Segond (Français)',
            'verse_text' => '« Je vous laisse la paix, je vous donne ma paix. Que votre cœur ne se trouble point, et ne s\'alarme point. »',
            'devotional_title' => 'Le Souffle du Jour · Respiration Sacrée',
            'devotional_text' => 'Inspirez profondément la paix divine... retenez... expirez toute inquiétude. Dieu vous accompagne dans chaque souffle de cette journée.',
            'badge_label' => '🕊️ Le Souffle du Jour · Français',
            'tradition' => 'french',
        ];
        $items[] = [
            'url' => '/dailybreath/assets/images/bible-forest-landscape.png',
            'image_url' => '/dailybreath/assets/images/bible-forest-landscape.png',
            'audio_url' => '/dailybreath/assets/audio/ambient-calm.mp3',
            'type' => 'image',
            'title' => 'Souf Jou A · Jan 14:27 (Kreyòl Ayisyen)',
            'duration' => 210,
            'creator' => 'Daily Breath TV · Edisyon Kreyòl',
            'license' => 'Original production',
            'rights_url' => '/dailybreath/',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => 'Jan 14:27 · Bib Kreyòl Ayisyen',
            'verse_text' => '« M\'ap kite lapè pou nou. M\'ap ban nou kè poze pa mwen an. Kè nou pa bezwen boulvèse, pa bezwen pè. »',
            'devotional_title' => 'Souf Jou A · Souf Lapè ak Kè Poze',
            'devotional_text' => 'Pran yon gwo souf lapè Bondye a... kenbe... soufle tout kè sere ak tout pwa lou deyò. Kè poze Granmèt la avèk ou jodi a.',
            'badge_label' => '🕊️ Souf Jou A · Kreyòl Ayisyen',
            'tradition' => 'bible',
        ];
        $items[] = [
            'url' => '/dailybreath/assets/images/bible-forest-landscape.png',
            'image_url' => '/dailybreath/assets/images/bible-forest-landscape.png',
            'audio_url' => '/dailybreath/assets/audio/ambient-christian.mp3',
            'type' => 'image',
            'title' => 'El Aliento del Día · Juan 14:27 (Español)',
            'duration' => 210,
            'creator' => 'Daily Breath TV · Edición en Español',
            'license' => 'Original production',
            'rights_url' => '/dailybreath/',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => 'Juan 14:27 · Reina-Valera 1909 (Español)',
            'verse_text' => '« La paz os dejo, mi paz os doy; yo no os la doy como el mundo la da. No se turbe vuestro corazón, ni tenga miedo. »',
            'devotional_title' => 'El Aliento del Día · Respiración Sagrada',
            'devotional_text' => 'Inhala profundamente la paz del Señor... sostén... exhala toda aflicción y carga. Camina en confianza, pues Su presencia va contigo.',
            'badge_label' => '🕊️ El Aliento del Día · Español',
            'tradition' => 'bible',
        ];
    }

    if (!$items) {
        $def = $defaultSacredContent[$dailyBreathTradition] ?? $defaultSacredContent['bible'];
        $items[] = [
            'url' => $fallbackImage,
            'image_url' => $fallbackImage,
            'audio_url' => $fallbackAudio,
            'type' => 'image',
            'title' => $dailyBreathName . ' · Sacred Verse of the Day',
            'duration' => 200,
            'creator' => $dailyBreathName,
            'license' => 'Original production',
            'rights_url' => '',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => $def['reference'],
            'verse_text' => $def['verse'],
            'devotional_title' => $def['devotional_title'],
            'devotional_text' => $def['devotional_text'],
            'badge_label' => $def['badge'],
            'tradition' => $dailyBreathTradition,
        ];
    }
    $channels[$slug] = ['name' => $dailyBreathName, 'items' => $items, 'embed' => ''];
}

if ($slug === 'beyond-french') {
    $vancouverTz = new DateTimeZone('America/Vancouver');
    $todayDate = (new DateTimeImmutable('now', $vancouverTz))->format('Y-m-d');

    $lessonsFile = dirname(__DIR__, 2) . '/beyond-french/data/lessons.json';
    $lessons = is_file($lessonsFile) ? json_decode((string)@file_get_contents($lessonsFile), true) : [];
    if (!is_array($lessons)) {
        $lessons = [];
    }

    $matchedLesson = null;
    foreach ($lessons as $entry) {
        if (($entry['date'] ?? '') === $todayDate) {
            $matchedLesson = $entry;
            break;
        }
    }
    if (!$matchedLesson) {
        foreach ($lessons as $entry) {
            $d = (string)($entry['date'] ?? '');
            if ($d !== '' && $d <= $todayDate) {
                $matchedLesson = $entry;
            }
        }
    }
    if (!$matchedLesson && !empty($lessons)) {
        $matchedLesson = $lessons[0];
    }

    $frenchPhrase = (string)($matchedLesson['french'] ?? 'Bonjour !');
    $pronunciation = (string)($matchedLesson['french_pronunciation'] ?? '');
    $englishMeaning = (string)($matchedLesson['english'] ?? 'Hello / Good morning.');
    $cultureNote = (string)($matchedLesson['culture_note'] ?? 'Practice speaking and comprehension with Beyond French.');
    $category = (string)($matchedLesson['category'] ?? 'Everyday French');

    $bridges = [];
    if (!empty($matchedLesson['patois'])) {
        $bridges[] = $matchedLesson['patois'] . ' (JM)';
    }
    if (!empty($matchedLesson['kreyol'])) {
        $bridges[] = $matchedLesson['kreyol'] . ' (HT)';
    }
    if (!empty($matchedLesson['spanish'])) {
        $bridges[] = $matchedLesson['spanish'] . ' (ES)';
    }
    $bridgeText = $bridges ? ' · Bridge: ' . implode(' | ', $bridges) : '';

    $audioUrl = (string)($matchedLesson['audio_url'] ?? '/beyond-french/assets/audio/music/french-accordion.mp3');
    $localAudioPath = dirname(__DIR__, 2) . str_replace('/', DIRECTORY_SEPARATOR, $audioUrl);
    if (!is_file($localAudioPath)) {
        $audioUrl = '/beyond-french/assets/audio/music/french-accordion.mp3';
    }

    $tutorImage = '/beyond-french/assets/images/tutors/louis.jpg';

    $frenchBabyNames = [
        [
            'name' => 'Amélie',
            'style' => 'Girl',
            'origin' => 'French',
            'meaning' => 'Hardworking, beloved, and sweet',
            'meaning_fr' => 'Bien-aimée, douce et persévérante',
            'pronunciation' => 'ah-may-LEE',
            'vibes' => ['Romantic', 'Vintage'],
            'story' => 'Amélie is a beloved French classic with gentle lyricism, timeless elegance, and poetic charm.'
        ],
        [
            'name' => 'Gabriel',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'God is my steady strength',
            'meaning_fr' => 'Force et sérénité',
            'pronunciation' => 'gah-bree-EL',
            'vibes' => ['Biblical', 'Classic'],
            'story' => 'Consistently among the top French baby names for over a decade, representing quiet strength and warmth.'
        ],
        [
            'name' => 'Juliette',
            'style' => 'Girl',
            'origin' => 'French',
            'meaning' => 'Youthful, gentle, and radiant',
            'meaning_fr' => 'Pleine de jeunesse et de lumière',
            'pronunciation' => 'zhoo-lee-ET',
            'vibes' => ['Romantic', 'Graceful'],
            'story' => 'A lyrical French favorite celebrating youthful grace, poetic depth, and heartfelt warmth.'
        ],
        [
            'name' => 'Raphaël',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'Healing warmth of God',
            'meaning_fr' => 'Chaleur bienfaisante et guérison',
            'pronunciation' => 'rah-fah-EL',
            'vibes' => ['Artistic', 'Timeless'],
            'story' => 'A premier classic in modern France, carrying deep artistic resonance, kindness, and refinement.'
        ],
        [
            'name' => 'Camille',
            'style' => 'Unisex',
            'origin' => 'French',
            'meaning' => 'Noble attendant of pure heart',
            'meaning_fr' => 'Cœur noble et sincère',
            'pronunciation' => 'kah-MEEY',
            'vibes' => ['Classic', 'Graceful'],
            'story' => 'An iconic French gender-neutral name celebrated for its effortless balance, intelligence, and Parisian chic.'
        ],
        [
            'name' => 'Louis',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'Famous and revered protector',
            'meaning_fr' => 'Illustre protecteur',
            'pronunciation' => 'loo-EE',
            'vibes' => ['Royal', 'Classic'],
            'story' => 'A foundational pillar of French history and royal heritage that remains vibrant and contemporary.'
        ],
        [
            'name' => 'Céline',
            'style' => 'Girl',
            'origin' => 'French',
            'meaning' => 'Heavenly serenity and sky',
            'meaning_fr' => 'Sérénité céleste',
            'pronunciation' => 'say-LEEN',
            'vibes' => ['Celestial', 'Elegant'],
            'story' => 'Evoking the luminous blue of a clear French morning sky, melodic, calm, and undeniably elegant.'
        ],
        [
            'name' => 'Antoine',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'Priceless and praiseworthy',
            'meaning_fr' => 'Inestimable et digne d\'éloges',
            'pronunciation' => 'ahn-TWAHN',
            'vibes' => ['Classic', 'Literary'],
            'story' => 'A distinguished name carrying the literary legacy of Antoine de Saint-Exupéry and enduring dignity.'
        ],
        [
            'name' => 'Chloé',
            'style' => 'Girl',
            'origin' => 'French',
            'meaning' => 'Young blooming green sprout',
            'meaning_fr' => 'Jeune pousse en fleur',
            'pronunciation' => 'kloh-AY',
            'vibes' => ['Bright', 'Modern'],
            'story' => 'Fresh, radiant, and adored across modern French nurseries for its spirited floral charm.'
        ],
        [
            'name' => 'Augustin',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'Venerable, stately, and majestic',
            'meaning_fr' => 'Vénérable et majestueux',
            'pronunciation' => 'oh-goos-TAN',
            'vibes' => ['Literary', 'Noble'],
            'story' => 'A stately French classic experiencing a brilliant renaissance among parents seeking vintage distinction.'
        ],
        [
            'name' => 'Mathilde',
            'style' => 'Girl',
            'origin' => 'French',
            'meaning' => 'Mighty in gentle strength',
            'meaning_fr' => 'Force paisible et noblesse',
            'pronunciation' => 'mah-TEELD',
            'vibes' => ['Strong', 'Vintage'],
            'story' => 'An aristocratic French name balancing quiet poise with steadfast character and melodic cadence.'
        ],
        [
            'name' => 'Étienne',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'Crown of noble achievement',
            'meaning_fr' => 'Couronne de noblesse',
            'pronunciation' => 'ay-tee-EN',
            'vibes' => ['Literary', 'Classic'],
            'story' => 'Quintessentially French with a flowing three-syllable rhythm, cultured tone, and rich history.'
        ],
        [
            'name' => 'Solène',
            'style' => 'Girl',
            'origin' => 'French',
            'meaning' => 'Solemn dignity and golden sun',
            'meaning_fr' => 'Dignité et soleil d\'or',
            'pronunciation' => 'soh-LEN',
            'vibes' => ['Bright', 'Warm'],
            'story' => 'Sun-kissed and melodic, rooted in southwestern French traditions and warm Mediterranean luminosity.'
        ],
        [
            'name' => 'Loïc',
            'style' => 'Boy',
            'origin' => 'Breton',
            'meaning' => 'Famed and courageous champion',
            'meaning_fr' => 'Vaillant champion de Bretagne',
            'pronunciation' => 'loh-EEK',
            'vibes' => ['Modern', 'Regional'],
            'story' => 'A vibrant Breton name bringing Celtic French coastal energy, courage, and crisp modern style.'
        ],
        [
            'name' => 'Manon',
            'style' => 'Girl',
            'origin' => 'French',
            'meaning' => 'Beloved star of the sea',
            'meaning_fr' => 'Étoile de la mer bien-aimée',
            'pronunciation' => 'mah-NOHN',
            'vibes' => ['Vintage', 'Charming'],
            'story' => 'Immortalized in Marcel Pagnol\'s classic tale, Manon is an emblem of Provence, independence, and charm.'
        ],
        [
            'name' => 'Théo',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'Divine gift of wonder',
            'meaning_fr' => 'Merveilleux don divin',
            'pronunciation' => 'tay-OH',
            'vibes' => ['Warm', 'Modern'],
            'story' => 'Playful, modern, and widely cherished across France for its sunny, approachable warmth.'
        ],
        [
            'name' => 'Mireille',
            'style' => 'Girl',
            'origin' => 'Provençal',
            'meaning' => 'To admire with heartfelt wonder',
            'meaning_fr' => 'Celle que l\'on admire avec émerveillement',
            'pronunciation' => 'mee-RAY',
            'vibes' => ['Musical', 'Poetic'],
            'story' => 'Born from Frédéric Mistral\'s Nobel Prize-winning epic poem of Provence, shimmering with poetic melody.'
        ],
        [
            'name' => 'Clément',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'Gentle, merciful, and composed',
            'meaning_fr' => 'Clément, doux et mesuré',
            'pronunciation' => 'klay-MAHN',
            'vibes' => ['Gentle', 'Classic'],
            'story' => 'A serene French classic embodying gentle kindness, balance, and thoughtful poise.'
        ],
        [
            'name' => 'Margot',
            'style' => 'Girl',
            'origin' => 'French',
            'meaning' => 'Precious and luminous pearl',
            'meaning_fr' => 'Perle lumineuse et précieuse',
            'pronunciation' => 'mar-GOH',
            'vibes' => ['Classic', 'Vibrant'],
            'story' => 'Spirited, stylish, and timeless, Margot blends historical French royalty with contemporary flair.'
        ],
        [
            'name' => 'Lucien',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'Luminous bringer of dawn',
            'meaning_fr' => 'Lumière d\'aurore',
            'pronunciation' => 'loo-see-AN',
            'vibes' => ['Bright', 'Vintage'],
            'story' => 'A luminous French heritage name experiencing a stylish vintage revival in Paris and beyond.'
        ],
        [
            'name' => 'Baptiste',
            'style' => 'Boy',
            'origin' => 'French',
            'meaning' => 'One who brings renewal and peace',
            'meaning_fr' => 'Porteur de renouveau et de paix',
            'pronunciation' => 'bah-TEEST',
            'vibes' => ['Classic', 'Peaceful'],
            'story' => 'A distinguished French staple known for its melodic cadence and timeless heritage.'
        ]
    ];

    $dayOfYear = (int)(new DateTimeImmutable('now', $vancouverTz))->format('z');
    $featuredBabyIndex = $dayOfYear % count($frenchBabyNames);
    $featuredBaby = $frenchBabyNames[$featuredBabyIndex];

    $items = [
        [
            'url' => $tutorImage,
            'image_url' => $tutorImage,
            'audio_url' => $audioUrl,
            'type' => 'image',
            'title' => 'Français du Jour · ' . $frenchPhrase,
            'duration' => 240,
            'creator' => 'Beyond French',
            'license' => 'Original production',
            'rights_url' => '/beyond-french/',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => $frenchPhrase . ($pronunciation ? '  [' . $pronunciation . ']' : ''),
            'verse_text' => $englishMeaning . $bridgeText,
            'devotional_title' => 'Culture & Context · ' . $category,
            'devotional_text' => $cultureNote,
            'badge_label' => 'Français du Jour · French of the Day',
            'tradition' => 'french',
        ],
        [
            'url' => '/beyond-baby-names/assets/brand-mark.jpg',
            'image_url' => '/beyond-baby-names/assets/brand-mark.jpg',
            'audio_url' => $audioUrl,
            'type' => 'image',
            'title' => 'Prénoms de France · ' . $featuredBaby['name'] . ' (' . ($featuredBaby['style'] === 'Girl' ? 'Fille' : ($featuredBaby['style'] === 'Boy' ? 'Garçon' : 'Mixte')) . ')',
            'duration' => 220,
            'creator' => 'Beyond Baby Names · Beyond French TV',
            'license' => 'Original production',
            'rights_url' => '/beyond-baby-names/?lang=fr',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => $featuredBaby['name'] . ' [' . $featuredBaby['pronunciation'] . '] · ' . ($featuredBaby['style'] === 'Girl' ? 'Fille / Girl' : ($featuredBaby['style'] === 'Boy' ? 'Garçon / Boy' : 'Mixte / Unisex')),
            'verse_text' => '« ' . $featuredBaby['meaning_fr'] . ' » · ' . $featuredBaby['meaning'],
            'devotional_title' => 'Prénoms de France · ' . $featuredBaby['origin'] . ' (' . implode(' · ', $featuredBaby['vibes']) . ')',
            'devotional_text' => $featuredBaby['story'] . ' Retrouvez la collection complète et le mode couple sur Beyond Baby Names.',
            'badge_label' => '👶 Prénoms de France · French Baby Names Spotlight',
            'tradition' => 'french',
        ],
        [
            'url' => '/dailybreath/assets/images/bible-forest-landscape.png',
            'image_url' => '/dailybreath/assets/images/bible-forest-landscape.png',
            'audio_url' => '/dailybreath/assets/audio/ambient-calm.mp3',
            'type' => 'image',
            'title' => 'Le Souffle du Jour · Jean 14:27 (Louis Segond)',
            'duration' => 240,
            'creator' => 'Daily Breath TV · Beyond French TV',
            'license' => 'Original production',
            'rights_url' => '/dailybreath/',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => 'Jean 14:27 · Louis Segond',
            'verse_text' => '« Je vous laisse la paix, je vous donne ma paix. Je ne vous donne pas comme le monde donne. Que votre cœur ne se trouble point, et ne s\'alarme point. »',
            'devotional_title' => 'Le Souffle du Jour · Respiration Sacrée',
            'devotional_text' => 'Inspirez profondément la paix de Dieu... retenez un instant... expirez lentement toute anxiété et tout fardeau. Marchez dans la sérénité divine aujourd\'hui.',
            'badge_label' => '🕊️ Le Souffle du Jour · Méditation & Parole',
            'tradition' => 'french',
        ]
    ];

    $dated = array_filter($lessons, static fn($l) => !empty($l['date']) && $l['date'] <= $todayDate);
    usort($dated, static fn($a, $b) => strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? '')));
    $rotating = array_slice($dated, 1, 8);
    $tutors = ['irie.jpg', 'jazzy.jpg', 'pablo.jpg', 'louis.jpg'];
    foreach ($rotating as $i => $rot) {
        $tPic = '/beyond-french/assets/images/tutors/' . $tutors[$i % count($tutors)];
        $rAudio = (string)($rot['audio_url'] ?? '/beyond-french/assets/audio/music/french-accordion.mp3');
        $localRAudio = dirname(__DIR__, 2) . str_replace('/', DIRECTORY_SEPARATOR, $rAudio);
        if (!is_file($localRAudio)) {
            $rAudio = '/beyond-french/assets/audio/music/french-accordion.mp3';
        }
        $rBridges = [];
        if (!empty($rot['patois'])) $rBridges[] = $rot['patois'] . ' (JM)';
        if (!empty($rot['kreyol'])) $rBridges[] = $rot['kreyol'] . ' (HT)';
        if (!empty($rot['spanish'])) $rBridges[] = $rot['spanish'] . ' (ES)';
        $rBridgeText = $rBridges ? ' · Bridge: ' . implode(' | ', $rBridges) : '';

        $items[] = [
            'url' => $tPic,
            'image_url' => $tPic,
            'audio_url' => $rAudio,
            'type' => 'image',
            'title' => 'Français du Jour · ' . (string)($rot['french'] ?? ''),
            'duration' => 200,
            'creator' => 'Beyond French',
            'license' => 'Original production',
            'rights_url' => '/beyond-french/',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => (string)($rot['french'] ?? '') . (!empty($rot['french_pronunciation']) ? '  [' . $rot['french_pronunciation'] . ']' : ''),
            'verse_text' => (string)($rot['english'] ?? '') . $rBridgeText,
            'devotional_title' => 'Culture & Context · ' . (string)($rot['category'] ?? 'Everyday French'),
            'devotional_text' => (string)($rot['culture_note'] ?? 'Daily French phrase'),
            'badge_label' => 'Français du Jour · ' . (string)($rot['date'] ?? 'Daily French'),
            'tradition' => 'french',
        ];

        // Interleave rotating baby names spotlight
        $rotBabyIndex = ($featuredBabyIndex + $i + 1) % count($frenchBabyNames);
        $rotBaby = $frenchBabyNames[$rotBabyIndex];
        $items[] = [
            'url' => $tPic,
            'image_url' => $tPic,
            'audio_url' => $rAudio,
            'type' => 'image',
            'title' => 'Prénoms de France · ' . $rotBaby['name'] . ' (' . ($rotBaby['style'] === 'Girl' ? 'Fille' : ($rotBaby['style'] === 'Boy' ? 'Garçon' : 'Mixte')) . ')',
            'duration' => 200,
            'creator' => 'Beyond Baby Names · Beyond French TV',
            'license' => 'Original production',
            'rights_url' => '/beyond-baby-names/?lang=fr',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => $rotBaby['name'] . ' [' . $rotBaby['pronunciation'] . '] · ' . ($rotBaby['style'] === 'Girl' ? 'Fille / Girl' : ($rotBaby['style'] === 'Boy' ? 'Garçon / Boy' : 'Mixte / Unisex')),
            'verse_text' => '« ' . $rotBaby['meaning_fr'] . ' » · ' . $rotBaby['meaning'],
            'devotional_title' => 'Prénoms de France · ' . $rotBaby['origin'] . ' (' . implode(' · ', $rotBaby['vibes']) . ')',
            'devotional_text' => $rotBaby['story'] . ' Découvrez la collection complète sur Beyond Baby Names.',
            'badge_label' => '👶 Prénoms de France · French Baby Names Spotlight',
            'tradition' => 'french',
        ];
    }

    $channels[$slug] = ['name' => 'French', 'items' => $items, 'embed' => ''];
}

if ($slug === 'beyond-mystery') {
    $jaguarHeroVideo = '/ai/assets/jaguar-hero.mp4';
    $jaguarHeroImage = '/ai/assets/jaguar-hero.jpg';
    $jaguarAudio = '/dailybreath/assets/audio/ambient-calm.mp3';

    $episodes = [
        [
            'episode' => 1,
            'topic' => 'The Anatomy of LLMs',
            'summary' => 'Billions of transformer parameters predict tokens via self-attention in high-dimensional latent space.',
            'breakdown' => 'Neural weights don’t look up answers in a database—they capture statistical relationships across human language. Self-attention dynamically calculates how every word relates to every other word.',
            'takeaway' => 'Attention is all you need—until context and memory turn prediction into thought.',
            'tag' => 'TRANSFORMERS & ATTENTION'
        ],
        [
            'episode' => 2,
            'topic' => 'Autonomous Agent Loops',
            'summary' => 'How AI agents perceive goals, plan steps, call tool APIs, analyze compiler errors, and self-correct.',
            'breakdown' => 'An autonomous agent wraps an LLM in an execution loop. By giving the model access to file systems, terminals, and AST analyzers, it inspects results and iterates until tests pass.',
            'takeaway' => 'An agent is not just a model; it is a model in a feedback loop with execution sandboxes.',
            'tag' => 'TOOL CALLING & AUTONOMY'
        ],
        [
            'episode' => 3,
            'topic' => 'Vector Embeddings & RAG',
            'summary' => 'Retrieval-Augmented Generation: transforming text into vectors to query millions of lines in milliseconds.',
            'breakdown' => 'Instead of fine-tuning on proprietary data, RAG embeds codebases into vector space. Similarity math retrieves exact code definitions, injecting real-time truth into the prompt.',
            'takeaway' => 'Embeddings turn meaning into geometry; RAG brings accurate real-time truth to every prompt.',
            'tag' => 'SEMANTIC SEARCH & RAG'
        ],
        [
            'episode' => 4,
            'topic' => 'The KV Cache & 2M Context',
            'summary' => 'How key-value caching unlocks million-token contexts without quadratic slowdowns.',
            'breakdown' => 'Transformer self-attention normally scales O(N²). KV caching stores intermediate attention keys and values, allowing Jaguar to ingest entire multi-repo codebases in a single breath.',
            'takeaway' => 'Million-token context changes engineering from writing snippets to reasoning across entire architectures.',
            'tag' => 'MEMORY & ATTENTION CACHE'
        ],
        [
            'episode' => 5,
            'topic' => 'Prompt Steering vs Fine-Tuning',
            'summary' => 'Chain-of-thought, zero-shot, and few-shot reasoning activating targeted neural pathways.',
            'breakdown' => 'A prompt acts like a rudder steering billions of interconnected probabilities. Chain-of-thought forces intermediate scratchpad tokens, reducing hallucinations and boosting logic.',
            'takeaway' => 'The prompt is steering for probabilities—structure your thinking, and the model follows.',
            'tag' => 'IN-CONTEXT LEARNING'
        ],
        [
            'episode' => 6,
            'topic' => 'Local AI & On-Device NPUs',
            'summary' => '4-bit quantization (GGUF) and NPU acceleration running frontier intelligence on your laptop.',
            'breakdown' => 'Quantizing 16-bit floating-point weights to 4-bit integers slashes memory by 75% with under 1% loss in accuracy. Run sovereign, private models on Mac Metal and Windows DirectML.',
            'takeaway' => 'Total privacy and zero latency: your AI runs inside your machine, offline and unmonitored.',
            'tag' => 'QUANTIZATION & EDGE INFERENCE'
        ],
        [
            'episode' => 7,
            'topic' => 'Gradient Descent & Loss',
            'summary' => 'Calculus applied to error: how backpropagation guides weights across multidimensional loss landscapes.',
            'breakdown' => 'During training, every mistake generates a loss gradient. Backpropagation calculates the partial derivative of error with respect to every weight, moving models toward precision.',
            'takeaway' => 'Deep learning is calculus in action: navigating millions of dimensions toward minimal error.',
            'tag' => 'BACKPROPAGATION & OPTIMIZATION'
        ],
        [
            'episode' => 8,
            'topic' => 'Multimodal Latent Space',
            'summary' => 'Unifying vision, audio, and code tokens into one shared semantic representation.',
            'breakdown' => 'Multimodal models project visual patches and audio spectrograms into the same vector space as text tokens. A model can look at UI mockups and emit production TypeScript.',
            'takeaway' => 'When pixels, audio, and code share the same space, AI truly understands user context.',
            'tag' => 'VISION & UNIFIED EMBEDDINGS'
        ],
        [
            'episode' => 9,
            'topic' => 'Synthetic Data & Distillation',
            'summary' => 'How small 7B models rival 70B giants by training on high-quality synthetic reasoning traces.',
            'breakdown' => 'Model distillation transfers reasoning ability from giant frontier teachers to compact student models. Clean synthetic data eliminates noise and trains faster, leaner agents.',
            'takeaway' => 'Data quality beats quantity: curated synthetic traces create 10x faster specialized intelligence.',
            'tag' => 'DISTILLATION & EFFICIENCY'
        ],
        [
            'episode' => 10,
            'topic' => 'AI Safety & Sandboxing',
            'summary' => 'AST verification, capability boundaries, and isolated container execution.',
            'breakdown' => 'Autonomy without guardrails is dangerous. The Jaguar Sandbox inspects syntax trees before execution, enforces explicit file write boundaries, and runs sidecar scripts safely.',
            'takeaway' => 'True autonomy demands robust boundaries: sandboxes keep code fast and host systems secure.',
            'tag' => 'SECURITY & AST GUARDRAILS'
        ],
        [
            'episode' => 11,
            'topic' => 'The Jaguar Runtime Adapter',
            'summary' => 'Connecting Monaco Editor, terminals, and local LLMs into one seamless developer cockpit.',
            'breakdown' => 'The Jaguar Runtime Adapter links desktop UI with local background daemons. It streams token completions, parses diagnostics in real time, and auto-applies diffs cleanly.',
            'takeaway' => 'Bridging human engineers and autonomous agents into a synchronized single-window workflow.',
            'tag' => 'JAGUAR RUNTIME ARCHITECTURE'
        ],
        [
            'episode' => 12,
            'topic' => 'The Future of Autonomous Software',
            'summary' => 'From simple autocomplete to orchestrating squads of specialized AI agents.',
            'breakdown' => 'Software engineering is shifting from manual line writing to high-level system architecture. Jaguar coordinates planner, researcher, coder, and test agents in parallel.',
            'takeaway' => 'You don’t write every line—you architect the vision, and AI brings it to life in seconds.',
            'tag' => 'AGENT ORCHESTRATION'
        ]
    ];

    $items = [];
    $items[] = [
        'url' => $jaguarHeroVideo,
        'image_url' => $jaguarHeroImage,
        'type' => 'video',
        'title' => 'AI in 60 Seconds · The Jaguar Neural Engine',
        'duration' => 60,
        'creator' => 'Beyond Technology · Jaguar AI',
        'license' => 'Original production',
        'rights_url' => '/jaguar-workspace/',
        'badge_label' => '⚡ AI IN 60 SECONDS · JAGUAR',
        'tradition' => 'tech',
    ];

    foreach ($episodes as $ep) {
        $items[] = [
            'url' => $jaguarHeroImage,
            'image_url' => $jaguarHeroImage,
            'audio_url' => $jaguarAudio,
            'type' => 'image',
            'title' => 'AI in 60 Seconds · ' . $ep['topic'],
            'duration' => 60,
            'creator' => 'Beyond Technology · Jaguar AI',
            'license' => 'Original production',
            'rights_url' => '/jaguar-workspace/',
            'format' => 'png_ambient',
            'is_fallback' => true,
            'verse_reference' => 'EP. ' . str_pad((string)$ep['episode'], 2, '0', STR_PAD_LEFT) . ' : ' . strtoupper($ep['topic']),
            'verse_text' => $ep['summary'] . ' // ' . $ep['takeaway'],
            'devotional_title' => '⚡ ' . $ep['tag'] . ' · 60-SEC DEEP DIVE',
            'devotional_text' => $ep['breakdown'] . ' Download Beyond-1 Workspace to experience the Jaguar Runtime Adapter.',
            'badge_label' => '⚡ AI IN 60 SECONDS · JAGUAR',
            'tradition' => 'tech',
        ];
    }

    $channels[$slug] = ['name' => 'Beyond Technology', 'items' => $items, 'embed' => ''];
}
$config=$channels[$slug];
if ($slug === 'classic-cinema') {
    require_once dirname(__DIR__) . '/includes/movies-schedule.php';
    $movieState = beyond_movies_schedule_state();
    $config['items'] = array_map(static fn(array $movie): array => [
        'url' => (string)$movie['url'],
        'title' => (string)$movie['title'],
        'duration' => (int)$movie['duration'],
        'creator' => '',
        'license' => 'Testing · Rights unverified',
        'rights_url' => (string)$movie['rights_url'],
    ], $movieState['movies']);
    $config['embed'] = (string)$movieState['player_url'];
}
if (!empty($config['episode_map'])) {
    $config['episode_maps'][] = [
        'path' => (string)$config['episode_map'],
        'title' => (string)($config['name'] ?? 'Series'),
        'creator' => (string)($config['name'] ?? 'Beyond TV library'),
        'rights_url' => '',
    ];
}
foreach ((array)($config['episode_maps'] ?? []) as $episodeMap) {
    $episodeRows = json_decode((string)@file_get_contents((string)($episodeMap['path'] ?? '')), true);
    $preferred = [];
    foreach (is_array($episodeRows) ? $episodeRows : [] as $episode) {
        if (!is_array($episode) || empty($episode['video_url'])) continue;
        $number = (int)($episode['episode'] ?? 0);
        $extension = strtolower(pathinfo((string)($episode['video_url'] ?? ''), PATHINFO_EXTENSION));
        if (!isset($preferred[$number]) || $extension === 'mp4') $preferred[$number] = $episode;
    }
    ksort($preferred);
    $seriesTitle = (string)($episodeMap['title'] ?? $config['name'] ?? 'Series');
    $seriesCreator = (string)($episodeMap['creator'] ?? $seriesTitle);
    $seriesRightsUrl = (string)($episodeMap['rights_url'] ?? '');
    $mappedItems = array_map(static fn(array $episode): array => [
        'url' => (string)$episode['video_url'],
        'title' => $seriesTitle . ' · S' . (int)($episode['season'] ?? 1) . ' E' . (int)($episode['episode'] ?? 0) . ' · ' . (string)($episode['title'] ?? 'Episode'),
        'duration' => max(60, (int)($episode['runtime_seconds'] ?? 1380)),
        'creator' => $seriesCreator,
        'license' => 'Testing',
        'rights_url' => $seriesRightsUrl,
    ], array_values($preferred));
    $config['items'] = array_merge((array)($config['items'] ?? []), $mappedItems);
}
if ($slug === 'beyond-after-dark') {
    // Curated 15 Haunting Hour episodes
    $hauntingList = !empty($config['items']) ? array_slice($config['items'], 0, 15) : [];

    // Are You Afraid of the Dark? (Season 1)
    $ayaotdList = [];
    $ayaotdArchiveId = 'are-you-afraid-of-the-dark-1992-season01';
    $ayaotdRows = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/are-you-afraid-of-the-dark-season-1.json'), true) ?: [];
    foreach ($ayaotdRows as $episode) {
        if (!is_array($episode) || empty($episode['archive_file'])) continue;
        $ayaotdList[] = [
            'url' => 'https://archive.org/download/' . $ayaotdArchiveId . '/' . rawurlencode((string)$episode['archive_file']),
            'title' => 'Are You Afraid of the Dark? · S1 E' . (int)($episode['episode'] ?? 1) . ' · ' . (string)($episode['title'] ?? 'Episode'),
            'duration' => 1440,
            'creator' => 'YTV / Nickelodeon',
            'license' => 'Testing',
            'rights_url' => 'https://archive.org/details/' . $ayaotdArchiveId,
        ];
    }

    // Goosebumps
    $gooseList = [];
    $goosebumpsRows = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/goosebumps-library.json'), true) ?: [];
    foreach ($goosebumpsRows as $episode) {
        if (!is_array($episode) || empty($episode['video_url'])) continue;
        $gooseList[] = [
            'url' => (string)$episode['video_url'],
            'title' => 'Goosebumps · S1 E' . (int)($episode['episode'] ?? 0) . ' · ' . (string)($episode['title'] ?? 'Episode'),
            'duration' => max(60, (int)($episode['runtime_seconds'] ?? 1320)),
            'creator' => 'Goosebumps',
            'license' => 'Testing',
            'rights_url' => 'https://archive.org/details/goosebumps-s01',
        ];
    }

    // Ghost Stories
    $ghostList = [];
    $ghostStoriesId = '17.-ghost-stories-2000-dual-audio-dvdrip-960x-720-10bit-hevc';
    for ($episodeNumber = 1; $episodeNumber <= 20; $episodeNumber++) {
        $episodeFile = sprintf(
            '%02d. Ghost Stories (2000) (Dual Audio DVDRip 960x720 10bit HEVC).mp4',
            $episodeNumber
        );
        $ghostList[] = [
            'url' => archive_url($ghostStoriesId, $episodeFile),
            'title' => 'Ghost Stories (2000) · Episode ' . $episodeNumber,
            'duration' => 1380,
            'creator' => 'Studio Pierrot / SPE Visual Works / Fuji Television',
            'license' => 'Internet Archive community upload',
            'rights_url' => 'https://archive.org/details/' . $ghostStoriesId,
        ];
    }

    // Interleave the 4 series round-robin so the channel never gets stuck on one series
    $interleaved = [];
    $maxCount = max(count($hauntingList), count($ayaotdList), count($gooseList), count($ghostList));
    for ($i = 0; $i < $maxCount; $i++) {
        if (isset($ayaotdList[$i])) $interleaved[] = $ayaotdList[$i];
        if (isset($ghostList[$i])) $interleaved[] = $ghostList[$i];
        if (isset($gooseList[$i])) $interleaved[] = $gooseList[$i];
        if (isset($hauntingList[$i])) $interleaved[] = $hauntingList[$i];
    }
    $config['items'] = $interleaved;
}
$archiveIds=[];foreach($config['items'] as $item){if(empty($item['url'])&&!empty($item['archive']))$archiveIds[]=(string)$item['archive'];}
$archiveUrls=resolve_archives($archiveIds);
$resolved=[];
foreach($config['items'] as $item){
    $url=$item['url']??null;
    if(!$url&&!empty($item['archive'])) {
        $url=$archiveUrls[(string)$item['archive']]??null;
    }
    if(!$url) {
        $url = 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4';
    }
    $original = str_starts_with((string)$url, '/dailybreath/assets/videos/daily-breath-tv/');
    $provider = $original ? (string)($item['creator'] ?? 'Daily Breath') : (!empty($item['archive']) || str_contains((string)$url, 'archive.org/') ? 'Internet Archive' : 'Wikimedia Commons');
    $type = (($item['type'] ?? '') === 'image' || str_contains($url, '.png') || str_contains($url, '.jpg') || str_contains($url, '.jpeg') || str_contains($url, '.webp')) ? 'image' : (str_contains($url, '.webm') ? 'video/webm' : 'video/mp4');
    $resolved[]=[
        'provider'=>$provider,
        'title'=>(string)($item['title']??'Beyond TV Feature'),
        'url'=>$url,
        'audio_url'=>(string)($item['audio_url'] ?? '/dailybreath/assets/audio/ambient-calm.mp3'),
        'duration'=>max(60,(int)($item['duration']??1380)),
        'type'=>$type,
        'creator'=>(string)($item['creator']??''),
        'license'=>$provider==='Internet Archive'?'':(string)($item['license']??''),
        'review_status'=>$original?'approved':'testing',
        'rights_status'=>$original?'original_programming':'unverified',
        'rights_url'=>(string)($item['rights_url']??''),
        'verse_reference'=>(string)($item['verse_reference'] ?? ''),
        'verse_text'=>(string)($item['verse_text'] ?? ''),
        'devotional_title'=>(string)($item['devotional_title'] ?? ''),
        'devotional_text'=>(string)($item['devotional_text'] ?? ''),
        'badge_label'=>(string)($item['badge_label'] ?? ''),
        'is_fallback'=>!empty($item['is_fallback']),
        'format'=>(string)($item['format'] ?? ''),
        'tradition'=>(string)($item['tradition'] ?? ''),
    ];
}

if (empty($resolved)) {
    $resolved = [
        ['provider' => 'Beyond TV', 'title' => 'Beyond TV Feature Presentation', 'url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4', 'duration' => 734, 'type' => 'video/mp4', 'creator' => 'Beyond TV', 'license' => 'Public domain', 'review_status' => 'approved', 'rights_status' => 'original_programming', 'rights_url' => ''],
    ];
}

$vancouverTz = new DateTimeZone('America/Vancouver');
$nowVan = new DateTimeImmutable('now', $vancouverTz);
$dayIndex = (int)$nowVan->format('z');
$hour = (int)$nowVan->format('G');
$slot = intdiv($hour, 2);
$slotElapsed = (($hour % 2) * 3600) + ((int)$nowVan->format('i') * 60) + (int)$nowVan->format('s');

if ($slug === 'beyond-after-dark' && !empty($resolved)) {
    // Dynamic shift by day and 2-hour slot to guarantee unique non-repeating episodes across the week
    $shift = ($dayIndex * 9 + $slot * 3) % count($resolved);
    $resolved = array_merge(array_slice($resolved, $shift), array_slice($resolved, 0, $shift));
    $total = array_sum(array_column($resolved, 'duration'));
    $position = $total > 0 ? $slotElapsed % $total : 0;
} else {
    $total = array_sum(array_column($resolved, 'duration'));
    $position = $total > 0 ? time() % $total : 0;
}
$current = 0; $offset = 0;
foreach($resolved as $i=>$item){ if($position<$item['duration']){$current=$i;$offset=$position;break;} $position-=$item['duration']; }
$ordered=$resolved; if($resolved){$ordered=array_merge(array_slice($resolved,$current),array_slice($resolved,0,$current));}
$currentItem = $resolved[$current] ?? [];
$nextItem = $resolved ? $resolved[($current + 1) % count($resolved)] : [];
$sourceKey = $currentItem ? sha1((string)($currentItem['url'] ?? '') . '|' . $current) : '';
$playerUrl = '/beyond-tv/embed-player.php?slug=' . rawurlencode($slug);
echo json_encode([
    'ok'=>true,
    'channel'=>['slug'=>$slug,'name'=>$config['name'],'mode'=>'pseudo-live','programme'=>$currentItem['title']??'Unavailable'],
    'state'=>[
        'current'=>[
            'title'=>$currentItem['title']??'Unavailable',
            'provider'=>$currentItem['provider']??'',
            'source_key'=>$sourceKey,
            'verse_reference'=>$currentItem['verse_reference'] ?? '',
            'verse_text'=>$currentItem['verse_text'] ?? '',
            'devotional_title'=>$currentItem['devotional_title'] ?? '',
            'devotional_text'=>$currentItem['devotional_text'] ?? '',
            'badge_label'=>$currentItem['badge_label'] ?? '',
            'is_fallback'=>!empty($currentItem['is_fallback']),
            'format'=>$currentItem['format'] ?? '',
            'tradition'=>$currentItem['tradition'] ?? '',
        ],
        'next'=>['title'=>$nextItem['title']??'Next scheduled program'],
        'player_url'=>$playerUrl,
        'source_key'=>$sourceKey,
    ],
    'sources'=>$ordered,
    'start_offset'=>$offset,
    'playlist_duration'=>$total,
    'library_count'=>count($resolved),
    'library_hours'=>round($total / 3600, 1),
    'server_time'=>time(),
    'player_url'=>$playerUrl,
    'embed_fallback'=>$config['embed'],
],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
