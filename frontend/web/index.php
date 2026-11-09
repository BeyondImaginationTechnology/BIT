<?php
declare(strict_types=1);
$reqHost = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? ''), '.'));
$reqUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
if (
    in_array($reqHost, [
        'beyondimaginationcotechnology.com',
        'www.beyondimaginationcotechnology.com',
        'beyondimaginationtechnology.com',
        'www.beyondimaginationtechnology.com',
        'beyondimaginationtechnology.ca',
        'www.beyondimaginationtechnology.ca',
        'beyondimaginationtechnology.info',
        'www.beyondimaginationtechnology.info',
        'beyondimaginationtechnology.icu',
        'www.beyondimaginationtechnology.icu',
        'beyondimagination.technology',
        'www.beyondimagination.technology',
        'www.beyondimagination.co.technology',
    ], true)
    && strpos($reqUri, '/.well-known/') !== 0
    && strpos($reqUri, '/clone-bit.php') !== 0
) {
    header('Location: https://beyondimagination.co.technology' . $reqUri, true, 301);
    exit;
}
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('CDN-Cache-Control: no-store');
header('Surrogate-Control: no-store');
header('Pragma: no-cache');
header('Expires: 0');
require_once __DIR__ . '/includes/ecosystem.php';
require_once __DIR__ . '/beyond-tv/includes/classic-schedule.php';
require_once __DIR__ . '/beyond-tv/includes/beyond-cartoons-schedule.php';
require_once __DIR__ . '/beyond-tv/includes/public-channel-catalog.php';
beyond_nav_bootstrap('Beyond Imagination Technology');
$signedIn = isset($_SESSION['user_id']);
$homeJaguarCsrf = csrf_token();
$homeTvRelease = json_decode((string)@file_get_contents(__DIR__ . '/beyond-tv/data/release.json'), true) ?: [];
$homeTvVersion = (string)($homeTvRelease['web']['version'] ?? $homeTvRelease['version'] ?? '1.0');
$homeTvBuild = (int)($homeTvRelease['web']['build'] ?? $homeTvRelease['build'] ?? 2001);

$homeVerse = [
    'text' => 'Be still, and know that I am God.',
    'reference' => 'Psalm 46:10',
    'book' => 'Psalms',
    'chapter' => 46,
    'verse' => 10,
];
try {
    require_once __DIR__ . '/dailybreath/includes/verse-of-day.php';
    $homeVerse = dailybreath_verse_of_day(beyond_db(), (string)($_SESSION['locale'] ?? 'en'));
} catch (Throwable $exception) {
    // The bundled verse remains available if a production database is temporarily unavailable.
}
$homeBibleUrl = '/dailybreath/bible.php?book=' . rawurlencode((string)($homeVerse['book'] ?? 'Psalms'))
    . '&chapter=' . max(1, (int)($homeVerse['chapter'] ?? 46))
    . '#verse-' . max(1, (int)($homeVerse['verse'] ?? 1));

$homeFrench = [
    'id' => 1,
    'english' => 'Keep going.',
    'french' => 'Continue.',
    'french_pronunciation' => 'Kohn-tee-new',
];
$frenchLessonsPath = __DIR__ . '/beyond-french/data/lessons.json';
if (is_file($frenchLessonsPath)) {
    $decodedLessons = json_decode((string)file_get_contents($frenchLessonsPath), true);
    if (is_array($decodedLessons) && $decodedLessons !== []) {
        $today = date('Y-m-d');
        $selectedLesson = null;
        foreach ($decodedLessons as $lesson) {
            if (is_array($lesson) && ($lesson['date'] ?? '') === $today) {
                $selectedLesson = $lesson;
                break;
            }
        }
        if ($selectedLesson === null) {
            $lessonIndex = (int)(abs(crc32($today)) % count($decodedLessons));
            $selectedLesson = is_array($decodedLessons[$lessonIndex] ?? null) ? $decodedLessons[$lessonIndex] : null;
        }
        if ($selectedLesson !== null) {
            $homeFrench = array_merge($homeFrench, $selectedLesson);
        }
    }
}

?>
<!doctype html>
<html lang="en" data-default-theme="fall" data-beyond-splash="off">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<script>
(function () {
  var root = document.documentElement;
  var themes = ['fall', 'winter', 'forest', 'ocean', 'sunset', 'dark', 'light'];
  var icons = { fall: '\uD83C\uDF42', winter: '\u2744\uFE0F', forest: '\uD83C\uDF32', ocean: '\uD83C\uDF0A', sunset: '\uD83C\uDF07', dark: '\uD83C\uDF19', light: '\u2600\uFE0F' };
  var labels = { fall: 'Fall', winter: 'Winter', forest: 'Forest', ocean: 'Ocean', sunset: 'Sunset', dark: 'Dark', light: 'Light' };
  var colors = { fall: '#24140d', winter: '#0e1d33', forest: '#101C16', ocean: '#071E2E', sunset: '#32113d', dark: '#050817', light: '#f4f6fc' };

  function themeForCurrentTime() {
    var now = new Date();
    var month = now.getMonth(); // 0 = Jan, 9 = Oct, 10 = Nov, 11 = Dec
    var date = now.getDate();
    // Default to Fall until November 1st, then Winter takes effect
    var isWinterEffective = (month >= 10 || month < 2);
    return isWinterEffective ? 'winter' : 'fall';
  }

  function updateTheme(theme) {
    root.dataset.theme = theme;
    root.dataset.defaultTheme = theme;
    var next = themes[(themes.indexOf(theme) + 1) % themes.length];
    var buttons = document.querySelectorAll('.theme-toggle');
    for (var index = 0; index < buttons.length; index += 1) {
      buttons[index].textContent = icons[theme];
      buttons[index].title = labels[theme] + ' theme - switch to ' + labels[next];
      buttons[index].setAttribute('aria-label', 'Current theme ' + labels[theme] + '. Switch to ' + labels[next] + ' theme');
    }
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', colors[theme]);
    if (window.renderThemeBgAnimations) window.renderThemeBgAnimations(theme);
  }

  var scheduledTheme = themeForCurrentTime();
  updateTheme(scheduledTheme);

  try {
    var currency = localStorage.getItem('beyond-currency');
    root.dataset.currency = ['BITS', 'USD', 'CAD'].indexOf(currency) !== -1 ? currency : 'BITS';
  } catch (error) {
    root.dataset.currency = 'BITS';
  }
})();
</script>
<meta name="theme-color" content="#24140d">
<link rel="icon" type="image/svg+xml" href="/assets/images/bos-logo-mark.svg?v=20261102-orbit-2">
<link rel="alternate icon" type="image/png" href="/assets/icons/beyond-os-transparent-192.png">
<link rel="apple-touch-icon" href="/assets/icons/beyond-os-transparent-192.png">
<title>Beyond Imagination Technology | Live. Learn. Earn. Explore. Protect.</title>
<meta name="description" content="Beyond Imagination Technology connects health, education, creator commerce, entertainment and protection through Beyond ID and BIT OS.">
<link rel="canonical" href="https://beyondimagination.co.technology/">
<meta property="og:site_name" content="Beyond Imagination Technology">
<meta property="og:type" content="website">
<meta property="og:title" content="Beyond Imagination Technology | Live. Learn. Earn. Explore. Protect.">
<meta property="og:description" content="Beyond Imagination Technology (BIT) connects health, education, creator commerce, entertainment, AI and digital protection through Beyond ID and BIT OS.">
<meta property="og:url" content="https://beyondimagination.co.technology/">
<meta property="og:image" content="https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@beyondimaginationtech">
<meta name="twitter:title" content="Beyond Imagination Technology | Live. Learn. Earn. Explore. Protect.">
<meta name="twitter:description" content="Beyond Imagination Technology (BIT) connects health, education, creator commerce, entertainment, AI and digital protection through Beyond ID and BIT OS.">
<meta name="twitter:image" content="https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg">
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://beyondimagination.co.technology/#organization",
      "name": "Beyond Imagination Technology",
      "legalName": "Beyond Imagination Technology",
      "alternateName": [
        "Beyond Imagination",
        "BIT",
        "Beyond Imagination Technology (BIT)",
        "BIT OS"
      ],
      "url": "https://beyondimagination.co.technology/",
      "logo": {
        "@type": "ImageObject",
        "url": "https://beyondimagination.co.technology/assets/images/bos-logo-mark.svg"
      },
      "description": "Beyond Imagination Technology (BIT) is a connected digital ecosystem for wellness, accredited skill education (Beyond Academy), creator commerce (Beyond Market), streaming entertainment (Beyond TV & Beyond Games), sovereign AI (Jaguar AI), and operating-system protection (BIT OS).",
      "sameAs": [
        "https://x.com/beyondimaginationtech",
        "https://github.com/BeyondImaginationTechnology",
        "https://www.instagram.com/beyondimaginationtech/",
        "https://www.youtube.com/@beyondimaginationtech",
        "https://www.snapchat.com/add/beyondapp",
        "https://beyondimaginationtechnology.com/",
        "https://beyondimaginationtechnology.ca/",
        "https://beyondimaginationtechnology.info/",
        "https://beyondimaginationcotechnology.com/"
      ]
    },
    {
      "@type": "WebSite",
      "@id": "https://beyondimagination.co.technology/#website",
      "url": "https://beyondimagination.co.technology/",
      "name": "Beyond Imagination Technology",
      "alternateName": "BIT Ecosystem",
      "publisher": {
        "@id": "https://beyondimagination.co.technology/#organization"
      }
    },
    {
      "@type": "ItemList",
      "name": "Beyond Imagination Technology Ecosystem Navigation",
      "itemListElement": [
        {
          "@type": "SiteNavigationElement",
          "position": 1,
          "name": "Beyond Academy",
          "description": "Verified skill certification pathways and interactive STEM, language, and coding campuses.",
          "url": "https://beyondimagination.co.technology/academy/"
        },
        {
          "@type": "SiteNavigationElement",
          "position": 2,
          "name": "Beyond TV",
          "description": "Free 24/7 live channels, primetime cinema, cartoons, and original series.",
          "url": "https://beyondimagination.co.technology/beyond-tv/"
        },
        {
          "@type": "SiteNavigationElement",
          "position": 3,
          "name": "Beyond Games",
          "description": "Original browser and mobile arcade, RPG, and simulation games.",
          "url": "https://beyondimagination.co.technology/beyond-games/"
        },
        {
          "@type": "SiteNavigationElement",
          "position": 4,
          "name": "Jaguar AI",
          "description": "Multi-turn reasoning chat, code studio, and autonomous workflow agents.",
          "url": "https://beyondimagination.co.technology/ai/"
        },
        {
          "@type": "SiteNavigationElement",
          "position": 5,
          "name": "BIT OS",
          "description": "Operating system editions for Home, Creator, Academy, Gaming, Cyber, and Sentinel.",
          "url": "https://os.beyondimagination.co.technology/"
        },
        {
          "@type": "SiteNavigationElement",
          "position": 6,
          "name": "VPS Cloud Desktop & VPN",
          "description": "1-Click cloud BIT OS workstations and encrypted Beyond VPN mesh.",
          "url": "https://host.beyondimagination.co.technology/"
        },
        {
          "@type": "SiteNavigationElement",
          "position": 7,
          "name": "Beyond Market",
          "description": "Creator marketplace for digital apps, 4K wallpapers, and BIT$ commerce.",
          "url": "https://beyondimagination.co.technology/beyond-market/"
        }
      ]
    }
  ]
}
</script>
<link rel="stylesheet" href="/assets/css/bit-fonts.css?v=1.2">
<link rel="stylesheet" href="/assets/css/stylesheet-1-31.css?v=20261102-orbit-2">
<link rel="stylesheet" href="/assets/css/bit-3d-glass.css?v=20261102-orbit-2">


<link rel="preload" href="/beyond-tv/assets/css/video-ads.css?v=1.0.0" as="style" onload="this.onload=null;this.rel='stylesheet'">

<noscript>
  <link rel="stylesheet" href="/beyond-tv/assets/css/video-ads.css?v=1.0.0">

</noscript>
<style>
:root{--bg:#030611;--panel:#09101f;--line:rgba(255,255,255,.13);--text:#f7f8ff;--muted:#b8bed2;--pink:#f2469d;--violet:#7057ff;--green:#51db78;--gold:#ffbf32;--blue:#448cff}
*{box-sizing:border-box}html{scroll-behavior:smooth;background:var(--bg)}body{margin:0;color:var(--text);font:17px/1.62 var(--font-ui);background:radial-gradient(circle at 75% 10%,rgba(73,54,204,.18),transparent 28%),linear-gradient(180deg,#050817,#02040d 72%);overflow-x:hidden}p{font-size:17px;line-height:1.62}a{color:inherit}.wrap{width:min(1180px,calc(100% - 32px));margin-inline:auto}.top{min-height:84px;display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{text-decoration:none;font-weight:1000;font-size:23px;letter-spacing:-.045em;font-family:var(--font-heading)}.brand span{background:linear-gradient(100deg,#7667ff,#ec4caa);background-clip:text;color:transparent}.brand small{display:block;margin-top:5px;font-size:9px;letter-spacing:.13em;color:#c7c9d5;font-weight:700}.nav{display:flex;align-items:center;gap:29px}.nav>a:not(.primary){text-decoration:none;font-size:13px;color:#f6f7ff;padding:12px 0;border-bottom:2px solid transparent}.nav a[href="#health"]{border-color:var(--green)}.nav a[href="#education"]{border-color:var(--gold)}.nav a[href="#finance"]{border-color:var(--blue)}.primary{display:inline-flex;align-items:center;justify-content:center;min-height:47px;padding:0 23px;border-radius:9px;text-decoration:none;font-weight:850;font-size:13px;background:linear-gradient(100deg,#586cff,#ef4897);box-shadow:0 12px 34px rgba(106,74,255,.28)}.menu{display:none;background:none;border:0;color:#fff;font-size:29px}.hero{min-height:600px;display:grid;grid-template-columns:.88fr 1.12fr;align-items:center;gap:45px;padding:46px 0 55px}.hero h1{font-family:var(--font-heading);font-size:clamp(58px,7.3vw,102px);line-height:.83;letter-spacing:-.075em;margin:0 0 26px}.hero h1 span{display:block}.hero .h{color:var(--green)}.hero .e{color:var(--gold)}.hero .f{color:var(--blue)}.hero .x{color:var(--pink)}.tagline{font-size:25px;font-weight:850;margin:0 0 20px;font-family:var(--font-heading)}.intro{max-width:430px;color:var(--muted);line-height:1.65;font-size:16px}.hero-actions{display:flex;gap:14px;flex-wrap:wrap;margin-top:30px}.ghost{display:inline-flex;align-items:center;justify-content:center;min-height:50px;padding:0 23px;border:1px solid rgba(255,255,255,.24);border-radius:12px;text-decoration:none;font-weight:800;background:rgba(255,255,255,.025)}.benefits{display:flex;gap:28px;flex-wrap:wrap;margin-top:26px;color:#c9cedd;font-size:12px}.benefits span{display:flex;align-items:center;gap:8px}.benefits b{font-size:16px;color:#fff}.orbit{position:relative;aspect-ratio:1.18/1;display:grid;place-items:center;isolation:isolate}.orbit:before{content:"";position:absolute;inset:5%;background:radial-gradient(circle,rgba(99,78,255,.22),transparent 50%);filter:blur(15px);z-index:-1}.ring{position:absolute;border:1px solid rgba(117,158,255,.42);border-radius:50%;width:70%;aspect-ratio:1}.ring.r2{width:91%;border-color:rgba(255,188,86,.34)}.core{width:170px;aspect-ratio:1;border-radius:50%;display:grid;place-items:center;font-size:74px;font-weight:1000;background:radial-gradient(circle at 40% 35%,#251b55,#090919 58%);border:2px solid #9a52ff;box-shadow:0 0 0 12px rgba(92,88,255,.09),0 0 55px #6c51ff88,inset 0 0 45px #2f225f}.core span{background:linear-gradient(145deg,#516fff,#e745a3);background-clip:text;color:transparent}.planet{position:absolute;width:112px;aspect-ratio:1;border-radius:50%;display:grid;place-items:center;text-align:center;font-weight:900;font-size:12px;border:1px solid currentColor;background:rgba(6,11,25,.9);box-shadow:0 0 33px currentColor}.planet i{font-style:normal;font-size:38px;display:block;line-height:1.1}.ph{left:13%;top:14%;color:var(--green)}.pe{right:8%;top:18%;color:var(--gold)}.pf{bottom:3%;left:24%;color:var(--blue)}.px{bottom:3%;right:8%;color:var(--pink)}.ps{right:0;top:43%;color:#a78bfa}.welcome{margin-bottom:18px;padding:20px 26px;border:1px solid rgba(255,255,255,.12);border-radius:17px;background:linear-gradient(100deg,rgba(82,52,217,.9),rgba(201,36,125,.86));display:flex;align-items:center;justify-content:space-between;gap:18px}.welcome-copy{display:flex;align-items:center;gap:17px}.gift{font-size:38px}.welcome strong{display:block;font-size:16px}.welcome p{margin:5px 0 0;color:#e6def4;font-size:13px}.welcome .primary{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.22);box-shadow:none}.world{--accent:var(--green);position:relative;margin:0 auto 18px;min-height:380px;border:1px solid color-mix(in srgb,var(--accent) 55%,transparent);border-radius:20px;overflow:hidden;background:#08121b}.world:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 72% 40%,color-mix(in srgb,var(--accent) 22%,transparent),transparent 38%),linear-gradient(90deg,rgba(2,7,14,.97) 0%,rgba(3,8,17,.78) 38%,rgba(3,8,17,.18) 75%,rgba(3,8,17,.65) 100%)}.world.health{--accent:var(--green);background:radial-gradient(ellipse at 72% 26%,#2bb6a055 0,transparent 28%),linear-gradient(130deg,#06170f,#052b30 55%,#06141d)}.world.education{--accent:var(--gold);background:radial-gradient(circle at 62% 32%,#7f3ad466 0,transparent 30%),linear-gradient(130deg,#1b0f08,#1d1030 56%,#2c1608)}.world.finance{--accent:var(--blue);background:radial-gradient(ellipse at 75% 30%,#2f62c555 0,transparent 34%),linear-gradient(130deg,#061328,#081d45 58%,#190c37)}.world-inner{position:relative;z-index:1;min-height:380px;padding:31px 31px 26px;display:grid;grid-template-columns:320px 1fr;align-items:end;gap:26px}.world-copy{align-self:start}.world-title{display:flex;align-items:center;gap:15px;color:var(--accent)}.world-icon{width:56px;height:56px;border-radius:15px;display:grid;place-items:center;font-size:28px;background:color-mix(in srgb,var(--accent) 18%,rgba(255,255,255,.04));border:1px solid color-mix(in srgb,var(--accent) 48%,transparent)}.world h2{font-size:32px;margin:0;letter-spacing:-.035em;font-family:var(--font-heading)}.world h3{font-size:17px;margin:22px 0 9px;font-family:var(--font-heading)}.world p{max-width:290px;color:#c0c6d4;line-height:1.5;font-size:14px}.explore{display:inline-flex;margin-top:8px;min-height:42px;padding:0 16px;border:1px solid color-mix(in srgb,var(--accent) 72%,transparent);border-radius:12px;align-items:center;text-decoration:none;color:var(--accent);font-weight:850;font-size:13px}.apps{display:grid;grid-template-columns:repeat(auto-fit,minmax(92px,1fr));gap:10px;align-self:end}.app{position:relative;min-height:104px;border:1px solid rgba(255,255,255,.14);border-radius:14px;background:rgba(5,10,22,.75);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;text-align:center;text-decoration:none;font-size:11px;font-weight:780;padding:8px;backdrop-filter:blur(10px);transition:.2s}.app:hover{transform:translateY(-4px);border-color:var(--accent)}.app b{font-size:25px;color:var(--accent)}.app-icon{width:48px;height:48px;border-radius:13px;object-fit:cover;border:1px solid rgba(255,255,255,.18);box-shadow:0 8px 22px rgba(0,0,0,.34)}.soon{position:absolute;right:6px;top:-8px;padding:3px 6px;border-radius:8px;background:#dedfe8;color:#202333;font-size:8px}.all{border-style:dashed}.identity{margin:18px auto 0;padding:24px 30px;border:1px solid rgba(207,107,255,.32);border-radius:18px;background:linear-gradient(100deg,rgba(61,30,151,.76),rgba(192,35,123,.72));display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:24px}.shield{width:74px;height:74px;border-radius:22px;display:grid;place-items:center;font-size:38px;overflow:hidden;background:linear-gradient(145deg,#6a57ff,#ed47a2);box-shadow:0 0 35px #8a50ff66}.shield img{width:100%;height:100%;object-fit:cover}.identity h2{font-size:24px;line-height:1.05;margin:0 0 8px;font-family:var(--font-heading)}.identity p{margin:0;color:#d7d2e6;font-size:13px;line-height:1.5}.id-action{text-align:center}.id-action small{display:block;margin-top:10px;color:#ece8f4}.footer{margin-top:25px;padding:36px 0 50px;border-top:1px solid rgba(255,255,255,.09);display:grid;grid-template-columns:1.4fr repeat(4,1fr);gap:28px;color:#8f96aa;font-size:12px}.footer h4{margin:0 0 12px;color:#d7dbe8;font-size:11px;letter-spacing:.08em;font-family:var(--font-heading)}.footer a{display:block;text-decoration:none;margin:7px 0}.footer .brand{color:#fff;font-size:18px}.copyright{margin-top:15px}.mobile-links{display:none}
@media(max-width:850px){.nav>a:not(.primary){display:none}.hero{display:flex;flex-direction:column;padding-top:34px;gap:20px}.hero-actions{display:flex;flex-direction:column;gap:18px}.orbit{order:2!important;max-width:590px;width:100%;margin:16px auto!important}.home-jaguar{order:3!important;width:100%}.hero h1{font-size:clamp(58px,15vw,88px)}.world-inner{grid-template-columns:1fr;padding:25px 20px}.apps{grid-template-columns:repeat(3,1fr)}.identity{grid-template-columns:auto 1fr}.id-action{grid-column:1/-1}.id-action .primary{width:100%}.footer{grid-template-columns:1fr 1fr 1fr}.footer>div:first-child{grid-column:1/-1}}@media(max-width:560px){.wrap{width:min(100% - 22px,1180px)}.top{min-height:72px}.brand{font-size:19px}.brand small{display:none}.nav .primary{padding:0 14px;min-height:42px}.hero{gap:20px;min-height:auto;padding:35px 0}.tagline{font-size:21px}.intro{font-size:15px}.hero-actions>*{width:100%}.benefits{gap:12px 18px}.orbit{aspect-ratio:1;transform:scale(.96)}.core{width:116px;font-size:50px}.planet{width:78px;font-size:9px}.planet i{font-size:27px}.ph{left:3%}.pe{right:1%}.pf{bottom:0;left:10%}.px{bottom:0;right:1%}.welcome{padding:17px;align-items:flex-start}.welcome .primary{display:none}.world{min-height:500px}.world-inner{min-height:500px;display:flex;flex-direction:column;align-items:stretch}.world-copy{width:100%}.apps{margin-top:auto;grid-template-columns:repeat(3,1fr)}.app{min-height:94px;font-size:10px}.identity{padding:22px;grid-template-columns:1fr;text-align:left}.shield{width:60px;height:60px}.footer{grid-template-columns:1fr 1fr}.footer>div:first-child{grid-column:1/-1}}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;transition:none!important}}
@media(max-width:560px){.planet{overflow:hidden}.planet span{display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.05;font-size:8px}.planet .label{display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.05;font-size:8px}.planet .label i{margin-bottom:2px}.planet{width:82px;height:82px}.planet .label br{display:block}.planet.px span{font-size:6.8px;letter-spacing:-.03em}}


/* Beyond OS 2.1 vector hero: additive overrides preserve the existing page CSS. */
.ecosystem-svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible;z-index:0;pointer-events:none}.orbit>.planet,.orbit>.orbit-copy{z-index:2}.svg-orbits use{vector-effect:non-scaling-stroke}.svg-gateway{transform-box:fill-box;transform-origin:center;animation:gateway-breathe 6.8s ease-in-out infinite}.svg-atom{transform-box:fill-box;transform-origin:center;animation:atom-drift 14s linear infinite}.svg-sheen{animation:sheen-pulse 5.8s ease-in-out infinite}.svg-connections path{stroke-dasharray:7 13;animation:connection-glow 5s ease-in-out infinite alternate}.svg-connections path:nth-child(2){animation-delay:-1.2s}.svg-connections path:nth-child(3){animation-delay:-2.4s}.svg-connections path:nth-child(4){animation-delay:-3.6s}.svg-connections path:nth-child(5){animation-delay:-4.8s}@keyframes gateway-breathe{0%,100%{opacity:.92}50%{opacity:1}}@keyframes atom-drift{to{transform:rotate(360deg)}}@keyframes sheen-pulse{0%,65%,100%{opacity:.13}78%{opacity:.34}}@keyframes connection-glow{0%{opacity:.22}100%{opacity:.78}}.svg-orbit-track{transform-box:view-box;transform-origin:360px 306px;will-change:transform}.track-1{animation:orbit-spin-1 14s linear infinite}.track-2{animation:orbit-spin-2 18s linear infinite reverse}.track-3{animation:orbit-spin-3 22s linear infinite}.track-4{animation:orbit-spin-4 26s linear infinite reverse}@keyframes orbit-spin-1{to{transform:rotate(360deg)}}@keyframes orbit-spin-2{to{transform:rotate(-360deg)}}@keyframes orbit-spin-3{to{transform:rotate(360deg)}}@keyframes orbit-spin-4{to{transform:rotate(-360deg)}}html[data-theme="light"] .ecosystem-svg #gatewaySurface stop:first-child{stop-color:#ffffff}html[data-theme="light"] .ecosystem-svg #gatewaySurface stop:nth-child(2){stop-color:#eceefe}html[data-theme="light"] .ecosystem-svg #gatewaySurface stop:last-child{stop-color:#dfe3f7}html[data-theme="light"] .svg-ambient circle{opacity:.05}html[data-theme="light"] .svg-nucleus{animation:nucleusPulse 4s ease-in-out infinite;transform-origin:center}.svg-nucleus circle{filter:drop-shadow(0 0 10px rgba(168,85,247,.55))}html[data-theme="light"] .svg-nucleus circle{filter:drop-shadow(0 0 6px rgba(124,58,237,.35))}@keyframes nucleusPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.08)}}@media(prefers-reduced-motion:reduce){.svg-gateway,.svg-atom,.svg-sheen,.svg-connections path,.svg-orbit-track{animation:none!important}.svg-particles{display:none}}@media(max-width:560px){.ecosystem-svg{inset:2% -2% -2%;width:104%;height:100%}.svg-connections path{animation:none!important;opacity:.65}.svg-particles{display:block!important}.theme-bg-particle{filter:none!important}}
.root-live-guide{display:grid;grid-template-columns:repeat(2,minmax(0,1fr)) auto;gap:10px;align-items:stretch;margin:10px 0 4px}.root-live-guide>div,.root-live-guide>a{display:flex;flex-direction:column;justify-content:center;min-height:82px;padding:13px 15px;border-radius:14px;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.055);text-decoration:none;color:#fff}.root-live-guide b{font-size:12px}.root-live-guide span{margin-top:5px;font-weight:850}.root-live-guide small{margin-top:3px;color:#aeb4c7}.root-live-guide>a{font-weight:850;color:#d7caff}@media(max-width:760px){.root-live-guide{grid-template-columns:1fr}.root-live-guide>a{min-height:52px}}

/* 2.2 hero scale refinement */
@media(min-width:851px){.hero{min-height:640px;grid-template-columns:1fr 1fr;gap:48px;padding:52px 0 64px}.orbit{width:100%;max-width:580px;margin:0 auto}.hero h1{font-size:clamp(46px,5.4vw,76px);line-height:.95;max-width:100%;overflow-wrap:break-word}.core{width:170px}.planet{width:116px}}


html[data-theme="sunset"]{background:#1a0d24}html[data-theme="sunset"] body{color:#fff7f2;background:radial-gradient(circle at 76% 8%,rgba(255,111,97,.30),transparent 30%),radial-gradient(circle at 20% 34%,rgba(255,179,71,.18),transparent 35%),linear-gradient(180deg,#32113d 0%,#1d102b 46%,#0d1021 100%)}html[data-theme="sunset"] .brand small,html[data-theme="sunset"] .intro,html[data-theme="sunset"] .world p,html[data-theme="sunset"] .identity p{color:#f2c9c1}html[data-theme="sunset"] .login-btn,html[data-theme="sunset"] .ghost,html[data-theme="sunset"] .theme-toggle{border-color:rgba(255,220,190,.28);background:rgba(83,34,66,.48)}html[data-theme="sunset"] .core{background:radial-gradient(circle at 40% 35%,#fff0c6,#ff8a72 58%,#8f3b73);box-shadow:0 0 0 12px rgba(255,151,98,.09),0 0 52px rgba(255,96,108,.55),inset 0 0 35px rgba(255,222,170,.55)}html[data-theme="sunset"] .planet{background:rgba(70,25,60,.92);border-color:rgba(255,190,160,.30)}html[data-theme="sunset"] .world:before{background:linear-gradient(90deg,rgba(39,12,35,.95),rgba(54,17,46,.72) 42%,rgba(255,126,84,.12) 78%,rgba(36,14,44,.68))}html[data-theme="sunset"] .app{background:rgba(45,18,47,.78);border-color:rgba(255,207,176,.18)}html[data-theme="sunset"] .footer{border-color:rgba(255,210,183,.14);color:#d5aeb0}html[data-theme="sunset"] .footer h4{color:#ffe6dc}

</style>
<style>
.login-btn{display:inline-flex!important;align-items:center;justify-content:center;min-height:47px;padding:0 21px!important;border:1px solid rgba(255,255,255,.28)!important;border-radius:9px;text-decoration:none!important;font-weight:850!important;font-size:13px!important;background:rgba(255,255,255,.04);transition:.2s}
.login-btn:hover{border-color:#a99cff!important;background:rgba(112,87,255,.14)}
.hero .s{color:#a78bfa}.product-card.protection{--card-accent:#a78bfa}
.core{font-size:0}.core .atom{position:relative;display:block;width:104px;height:104px;background:none;color:inherit}.core .atom i{position:absolute;display:block;inset:28px 4px;border:5px solid #7f6dff;border-radius:50%;transform:rotate(0deg)}.core .atom i:nth-child(2){transform:rotate(60deg);border-color:#3f91ff}.core .atom i:nth-child(3){transform:rotate(120deg);border-color:#35d69b}.core .atom b{position:absolute;left:50%;top:50%;width:62px;height:62px;border-radius:18px;transform:translate(-50%,-50%);background:#090519 url('assets/img/keyhole-hero.webp') center 72%/180% auto no-repeat;border:2px solid rgba(212,141,255,.82);box-shadow:0 0 0 5px rgba(90,70,255,.12),0 0 28px #8a61ff;z-index:2}
@media(max-width:560px){.nav{gap:8px}.nav .login-btn,.nav .primary{min-height:42px;padding:0 12px!important}.nav .login-btn{display:inline-flex!important}}
</style>
<style>
.theme-toggle{width:43px;height:43px;flex:0 0 43px;border:1px solid rgba(255,255,255,.22);border-radius:50%;display:grid;place-items:center;background:rgba(255,255,255,.05);color:inherit;font-size:18px;cursor:pointer}.theme-toggle:hover{background:rgba(112,87,255,.15)}
.core .atom b{top:43%;width:46px;height:46px;border-radius:50%;background:#0b0620 url('assets/img/keyhole-hero.webp') center 67%/235% auto no-repeat;border:2px solid rgba(230,186,255,.9);box-shadow:0 0 0 6px rgba(90,70,255,.12),0 0 30px #8a61ff}.core .atom b:after{content:"";position:absolute;left:50%;top:29px;width:31px;height:40px;transform:translateX(-50%);clip-path:polygon(33% 0,67% 0,100% 100%,0 100%);background:#0b0620 url('assets/img/keyhole-hero.webp') center 79%/300% auto no-repeat;border-bottom:2px solid rgba(230,186,255,.85);filter:drop-shadow(0 8px 8px rgba(91,70,255,.42));z-index:-1}.core{overflow:visible}.core .atom{filter:drop-shadow(0 0 10px rgba(104,81,255,.35))}
.benefits{display:none}.division-icon{display:block;width:40px;height:40px;margin:0 auto 4px}.division-icon svg,.world-icon svg{display:block;width:100%;height:100%;fill:none;stroke:currentColor;stroke-width:2.35;stroke-linecap:round;stroke-linejoin:round}.world-icon svg{width:34px;height:34px}.orbit-copy{position:absolute;top:0.5%;left:50%;transform:translateX(-50%);width:auto;max-width:360px;text-align:center;z-index:3;pointer-events:none}.orbit-copy strong{display:block;font-size:12px;letter-spacing:.08em;color:#dce1f2}.orbit-copy span{display:block;margin-top:5px;color:#a99cff;font-size:11px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.ring{opacity:.7;aspect-ratio:1.68/1;animation:ring-orbit 46s linear infinite}.ring.r2{opacity:.66;animation-duration:62s;animation-direction:reverse}.planet{transition:background .25s ease,box-shadow .25s ease}.planet:hover,.planet:focus-visible{background:rgba(13,18,35,.97);box-shadow:0 0 46px currentColor;z-index:5}.planet em{display:block;max-height:0;opacity:0;overflow:hidden;font-size:10px;font-style:normal;letter-spacing:.08em;transition:max-height .25s ease,opacity .25s ease,margin .25s ease}.planet:hover em,.planet:focus-visible em{max-height:18px;opacity:1;margin-top:3px}.welcome{box-shadow:0 18px 50px rgba(42,21,105,.32),inset 0 1px rgba(255,255,255,.12)}.welcome-bits,.id-action small{color:#ffe17a!important;font-weight:900}.core .atom{animation:atom-float 7s ease-in-out infinite}.core .atom b{animation:keyhole-pulse 5.8s ease-in-out infinite}@keyframes ring-orbit{to{transform:rotate(360deg)}}@keyframes atom-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}@keyframes removed-keyhole-pulse{0%,72%,100%{box-shadow:0 0 0 6px rgba(90,70,255,.12),0 0 30px #8a61ff}84%{box-shadow:0 0 0 9px rgba(90,70,255,.16),0 0 48px #b174ff}}@media(prefers-reduced-motion:reduce){.ring,.core .atom,.core .atom b{animation:none!important}}@media(max-width:560px){.orbit-copy{top:0}.orbit-copy strong{font-size:10px}.orbit-copy span{font-size:9px}.division-icon{width:28px;height:28px}.planet em{display:none}}
html[data-theme="light"]{background:#f4f6fc}html[data-theme="light"] body{color:#15182a;background:radial-gradient(circle at 75% 10%,rgba(112,87,255,.13),transparent 30%),linear-gradient(180deg,#fbfcff,#eef2fb 72%)}html[data-theme="light"] .brand small,html[data-theme="light"] .intro,html[data-theme="light"] .world p,html[data-theme="light"] .identity p{color:#596077}html[data-theme="light"] .nav>a:not(.primary),html[data-theme="light"] .login-btn{color:#171a2e}html[data-theme="light"] .login-btn,html[data-theme="light"] .ghost,html[data-theme="light"] .theme-toggle{border-color:rgba(23,26,46,.2);background:rgba(255,255,255,.62)}html[data-theme="light"] .benefits{color:#4d546a}html[data-theme="light"] .benefits b{color:#20243a}html[data-theme="light"] .orbit-copy strong{color:#1e293b!important}html[data-theme="light"] .orbit-copy span{color:#4338ca!important}html[data-theme="light"] .root-live-guide>div,html[data-theme="light"] .root-live-guide>a{background:rgba(255,255,255,.88)!important;border-color:rgba(30,41,59,.15)!important;color:#0f172a!important}html[data-theme="light"] .root-live-guide small{color:#475569!important}html[data-theme="light"] .root-live-guide>a{color:#4338ca!important}html[data-theme="light"] .home-shortcuts strong{color:#0f172a!important}html[data-theme="light"] .home-live-stage h2{color:#0f172a!important}html[data-theme="light"] .home-live-stage__top p{color:#334155!important}html[data-theme="light"] .orbit:before{background:radial-gradient(circle,rgba(99,78,255,.18),transparent 54%)}html[data-theme="light"] .core{background:radial-gradient(circle at 40% 35%,#fff,#e8eafd 62%);box-shadow:0 0 0 12px rgba(92,88,255,.07),0 0 45px #6c51ff55,inset 0 0 35px #d8d9f2}html[data-theme="light"] .planet{background:rgba(255,255,255,.92)}html[data-theme="light"] .world:before{background:linear-gradient(90deg,rgba(255,255,255,.94),rgba(255,255,255,.74) 42%,rgba(255,255,255,.18) 78%,rgba(255,255,255,.58))}html[data-theme="light"] .world.health{background:linear-gradient(130deg,#ecfff4,#dff8f6 55%,#eaf5fb)}html[data-theme="light"] .world.education{background:linear-gradient(130deg,#fff8e8,#f2eaff 56%,#fff2dc)}html[data-theme="light"] .world.finance{background:linear-gradient(130deg,#eef5ff,#e2ecff 58%,#f2e9ff)}html[data-theme="light"] .world p{color:#565e73}html[data-theme="light"] .app{color:#22263a;background:rgba(255,255,255,.78);border-color:rgba(35,40,65,.14)}html[data-theme="light"] .identity{color:#fff}html[data-theme="light"] .identity p{color:#eee8f7}html[data-theme="light"] .footer{border-color:rgba(23,26,46,.12);color:#626a80}html[data-theme="light"] .footer h4{color:#30364b}html[data-theme="light"] .footer .brand{color:#171a2e}@media(max-width:560px){.theme-toggle{width:40px;height:40px;flex-basis:40px}.nav{gap:6px}}
</style>
<style>
.nav a[href="#entertainment"]{border-color:var(--pink)}.nav-tools{display:flex;align-items:center;gap:8px}.visually-hidden{position:absolute!important;width:1px!important;height:1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important}.locale-picker{position:relative;width:43px;height:43px;flex:0 0 43px;color:#c4b5fd;display:inline-grid;place-items:center}.locale-picker:before{content:"";position:absolute;inset:0;margin:auto;width:20px;height:20px;pointer-events:none;background-color:currentColor;-webkit-mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18'/%3E%3C/svg%3E") no-repeat center/contain;mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18'/%3E%3C/svg%3E") no-repeat center/contain;z-index:2;transition:background-color .2s ease}.locale-picker select{position:absolute;inset:0;width:100%;height:100%;border:1px solid rgba(255,255,255,.22);border-radius:50%;background:rgba(255,255,255,.05);color:transparent!important;text-indent:-9999px!important;font-size:0!important;line-height:0!important;cursor:pointer;appearance:none;z-index:1}.locale-picker select:focus-visible{outline:2px solid #a99cff;outline-offset:2px}.locale-picker option{color:#111!important;background:#fff!important;font-size:14px!important;line-height:1.5!important;text-indent:0!important}.world.entertainment{--accent:var(--pink);background:radial-gradient(circle at 72% 28%,#f2469d55 0,transparent 31%),linear-gradient(130deg,#19071b,#2a0b2f 54%,#101438)}.daily-demos{display:grid;gap:14px;margin:0 auto 24px}.daily-demo{position:relative;overflow:hidden;display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:20px;padding:24px 26px;border:1px solid rgba(255,255,255,.14);border-radius:21px;text-decoration:none;background:linear-gradient(135deg,rgba(18,22,48,.94),rgba(54,28,79,.86));box-shadow:0 16px 44px rgba(0,0,0,.25)}.daily-demo.french{border-color:rgba(78,137,255,.42);background:linear-gradient(135deg,rgba(8,35,75,.95),rgba(52,24,91,.9))}.daily-demo.verse{border-color:rgba(81,219,120,.36);background:linear-gradient(135deg,rgba(10,50,35,.96),rgba(26,68,49,.88))}.daily-demo-icon{font-size:34px}.daily-demo-kicker{display:block;margin-bottom:6px;color:#aaa0ff;font-size:10px;font-weight:950;letter-spacing:.15em;text-transform:uppercase}.daily-demo.verse .daily-demo-kicker{color:#8ce5a8}.daily-demo h2{margin:0 0 5px;font-size:clamp(21px,3vw,29px)}.daily-demo p{margin:0;color:#c5cada;line-height:1.5}.daily-demo-action{font-size:13px;font-weight:900;white-space:nowrap}.demo-badge{position:absolute;right:13px;top:10px;color:#b8bed2;font-size:8px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}html[data-theme="light"] .locale-picker{color:#3b28b6!important}html[data-theme="light"] .locale-picker:before{background-color:#3b28b6!important}html[data-theme="light"] .locale-picker select{border-color:rgba(59,40,182,.32)!important;background:rgba(255,255,255,.94)!important;box-shadow:inset 0 1px 1px #ffffff,0 2px 8px rgba(59,40,182,.12)!important}html[data-theme="light"] .locale-picker:hover select,html[data-theme="light"] .locale-picker select:focus-visible{border-color:#3b28b6!important;box-shadow:inset 0 1px 1px #ffffff,0 0 0 3px rgba(59,40,182,.25)!important}html[data-theme="light"] .locale-picker:hover:before{background-color:#1e1b4b!important}html[data-theme="light"] .daily-demo{color:#0f172a!important;background:linear-gradient(135deg,rgba(255,255,255,.94),rgba(246,243,255,.94))!important;border-color:rgba(110,80,220,.26)!important;box-shadow:0 12px 32px rgba(50,40,120,.08)!important}html[data-theme="light"] .daily-demo h2{color:#0f172a!important}html[data-theme="light"] .daily-demo p{color:#475569!important}html[data-theme="light"] .daily-demo-kicker{color:#4338ca!important}html[data-theme="light"] .daily-demo.verse .daily-demo-kicker{color:#15803d!important}html[data-theme="light"] .daily-demo-action{color:#4338ca!important}html[data-theme="light"] .demo-badge{color:#475569!important;background:rgba(15,23,42,.06)!important}@media(max-width:650px){.daily-demo{grid-template-columns:auto 1fr;padding:21px 18px}.daily-demo-action{grid-column:2}.nav-tools{gap:5px}.locale-picker,.theme-toggle{width:40px;height:40px;flex-basis:40px}}
</style>
<style>
/* ==========================================================================
   FEATURED BANNER CAROUSEL, ORBIT PLANETS & THEME ATOM SYNC
   ========================================================================== */

/* Orbit Planet High-End 3D Spheres & Underline Removal */
.orbit a,
.orbit a:hover,
.orbit a:focus,
.orbit a:visited,
a.planet,
a.planet:hover,
a.planet:focus,
a.planet:visited,
.orbit .planet,
.orbit .planet:hover,
.orbit .planet:focus,
.orbit .planet:focus-visible,
.orbit .planet:active,
.orbit .planet:visited,
.orbit .planet *,
.orbit .planet span,
.orbit .planet .label,
.orbit .planet em,
.orbit .planet i,
.orbit .planet .division-icon,
.orbit .planet svg {
  text-decoration: none !important;
  text-decoration-line: none !important;
  text-decoration-style: none !important;
  border-bottom: none !important;
}

.orbit .planet {
  user-select: none;
  -webkit-user-select: none;
  backdrop-filter: blur(18px) saturate(190%);
  -webkit-backdrop-filter: blur(18px) saturate(190%);
  background: radial-gradient(circle at 35% 28%, rgba(255, 255, 255, 0.16), rgba(13, 20, 38, 0.92) 55%, rgba(6, 10, 24, 0.98) 95%) !important;
  border: 1.5px solid color-mix(in srgb, currentColor 65%, rgba(255, 255, 255, 0.22)) !important;
  border-top: 2px solid rgba(255, 255, 255, 0.8) !important;
  box-shadow:
    inset 0 2px 3px 0 rgba(255, 255, 255, 0.6),
    inset 0 -4px 6px 0 rgba(0, 0, 0, 0.65),
    inset 0 0 16px 0 color-mix(in srgb, currentColor 25%, transparent),
    0 16px 36px -6px rgba(0, 0, 0, 0.7),
    0 0 28px -3px currentColor !important;
  transition: transform 0.32s cubic-bezier(0.34, 1.56, 0.64, 1),
              box-shadow 0.28s ease,
              background 0.28s ease,
              border-color 0.28s ease !important;
}

.orbit .planet.ph { color: #51db78 !important; }
.orbit .planet.pe { color: #ffbe38 !important; }
.orbit .planet.pf { color: #4da2ff !important; }
.orbit .planet.px { color: #ff5c98 !important; }
.orbit .planet.ps { color: #b89eff !important; }

.orbit .planet:hover,
.orbit .planet:focus-visible {
  transform: translate(-50%, -50%) translateY(-7px) scale(1.1) !important;
  background: radial-gradient(circle at 35% 25%, rgba(255, 255, 255, 0.24), rgba(20, 30, 56, 0.94) 55%, rgba(10, 16, 36, 0.98) 95%) !important;
  box-shadow:
    inset 0 3px 4px 0 #ffffff,
    inset 0 -4px 6px 0 rgba(0, 0, 0, 0.5),
    inset 0 0 22px 0 color-mix(in srgb, currentColor 40%, transparent),
    0 24px 54px -8px rgba(0, 0, 0, 0.8),
    0 0 46px 2px currentColor !important;
  z-index: 10;
}

.orbit .planet:active {
  transform: translate(-50%, -50%) translateY(-2px) scale(1.04) !important;
}

.orbit .planet span,
.orbit .planet .label {
  display: flex !important;
  flex-direction: column !important;
  align-items: center !important;
  justify-content: center !important;
  text-decoration: none !important;
  color: #ffffff !important;
  font-family: var(--font-heading, "Space Grotesk", Inter, sans-serif) !important;
  font-weight: 850 !important;
  font-size: 11px !important;
  letter-spacing: 0.1em !important;
  text-transform: uppercase !important;
  text-shadow: 0 1px 3px rgba(0, 0, 0, 0.9), 0 0 10px currentColor !important;
}

.orbit .planet .division-icon {
  display: block !important;
  width: 36px !important;
  height: 36px !important;
  margin: 0 auto 4px !important;
  filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.75)) drop-shadow(0 0 8px currentColor) !important;
  transition: transform 0.28s ease;
}

.orbit .planet:hover .division-icon {
  transform: scale(1.1);
}

.orbit .planet em {
  display: inline-block !important;
  max-height: 0 !important;
  opacity: 0 !important;
  overflow: hidden !important;
  font-style: normal !important;
  font-size: 8.5px !important;
  font-weight: 850 !important;
  letter-spacing: 0.14em !important;
  text-transform: uppercase !important;
  color: #ffffff !important;
  background: color-mix(in srgb, currentColor 28%, rgba(255, 255, 255, 0.12)) !important;
  border: 1px solid color-mix(in srgb, currentColor 55%, rgba(255, 255, 255, 0.3)) !important;
  border-radius: 999px !important;
  padding: 0 7px !important;
  text-decoration: none !important;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8) !important;
  transition: max-height 0.28s ease, opacity 0.28s ease, margin 0.28s ease, padding 0.28s ease !important;
}

.orbit .planet:hover em,
.orbit .planet:focus-visible em {
  max-height: 20px !important;
  opacity: 1 !important;
  margin-top: 5px !important;
  padding: 1.5px 8px !important;
}

/* Theme Brand Atom Sync (Top Shell & Page Header) */
html[data-theme="winter"] .brand-atom img,
html[data-theme="winter"] #beyond-os-shell .bos-logo-mark img { filter: saturate(1.5) hue-rotate(-65deg) brightness(1.1) drop-shadow(0 0 8px rgba(56,189,248,.75)) !important; }

html[data-theme="forest"] .brand-atom img,
html[data-theme="forest"] #beyond-os-shell .bos-logo-mark img { filter: saturate(1.6) hue-rotate(-130deg) brightness(1.05) drop-shadow(0 0 8px rgba(52,211,153,.7)) !important; }

html[data-theme="ocean"] .brand-atom img,
html[data-theme="ocean"] #beyond-os-shell .bos-logo-mark img { filter: saturate(1.55) hue-rotate(-85deg) brightness(1.05) drop-shadow(0 0 8px rgba(35,181,211,.7)) !important; }

html[data-theme="sunset"] .brand-atom img,
html[data-theme="sunset"] #beyond-os-shell .bos-logo-mark img { filter: saturate(1.65) hue-rotate(65deg) brightness(1.05) drop-shadow(0 0 8px rgba(255,111,97,.7)) !important; }

html[data-theme="dark"] .brand-atom img,
html[data-theme="dark"] #beyond-os-shell .bos-logo-mark img { filter: saturate(1.35) hue-rotate(0deg) drop-shadow(0 0 8px rgba(139,92,246,.7)) !important; }

html[data-theme="light"] .brand-atom img,
html[data-theme="light"] #beyond-os-shell .bos-logo-mark img { filter: saturate(1.35) hue-rotate(-15deg) drop-shadow(0 0 6px rgba(99,78,255,.5)) !important; }

html[data-theme="fall"] .brand-atom img,
html[data-theme="fall"] #beyond-os-shell .bos-logo-mark img { filter: sepia(.7) saturate(1.8) hue-rotate(330deg) brightness(1.1) drop-shadow(0 0 8px rgba(255,150,50,.7)) !important; }

/* Center Hero SVG Atom & Nucleus for All 7 Themes */
html[data-theme="winter"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeWinter) !important; filter: drop-shadow(0 0 10px rgba(56, 189, 248, 0.75)) !important; }
html[data-theme="winter"] .ecosystem-svg .svg-nucleus path { stroke: #bae6fd !important; filter: drop-shadow(0 0 8px rgba(186, 230, 253, 0.6)) !important; }
html[data-theme="winter"] .ecosystem-svg .svg-ambient circle:first-child { fill: #38bdf8 !important; opacity: .14 !important; }
html[data-theme="winter"] .ecosystem-svg .svg-ambient circle:nth-child(2) { fill: #bae6fd !important; opacity: .10 !important; }

html[data-theme="forest"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeForest) !important; filter: drop-shadow(0 0 10px rgba(34, 197, 94, 0.75)) !important; }
html[data-theme="forest"] .ecosystem-svg .svg-nucleus path { stroke: #86efac !important; filter: drop-shadow(0 0 8px rgba(134, 239, 172, 0.6)) !important; }
html[data-theme="forest"] .ecosystem-svg .svg-ambient circle:first-child { fill: #22c55e !important; opacity: .14 !important; }
html[data-theme="forest"] .ecosystem-svg .svg-ambient circle:nth-child(2) { fill: #e3b764 !important; opacity: .09 !important; }

html[data-theme="ocean"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeOcean) !important; filter: drop-shadow(0 0 10px rgba(35, 181, 211, 0.75)) !important; }
html[data-theme="ocean"] .ecosystem-svg .svg-nucleus path { stroke: #7be7d0 !important; filter: drop-shadow(0 0 8px rgba(123, 231, 208, 0.6)) !important; }
html[data-theme="ocean"] .ecosystem-svg .svg-ambient circle:first-child { fill: #23b5d3 !important; opacity: .14 !important; }
html[data-theme="ocean"] .ecosystem-svg .svg-ambient circle:nth-child(2) { fill: #7be7d0 !important; opacity: .10 !important; }

html[data-theme="sunset"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeSunset) !important; filter: drop-shadow(0 0 10px rgba(251, 113, 133, 0.75)) !important; }
html[data-theme="sunset"] .ecosystem-svg .svg-nucleus path { stroke: #fde047 !important; filter: drop-shadow(0 0 8px rgba(253, 224, 71, 0.6)) !important; }
html[data-theme="sunset"] .ecosystem-svg .svg-ambient circle:first-child { fill: #fb7185 !important; opacity: .14 !important; }
html[data-theme="sunset"] .ecosystem-svg .svg-ambient circle:nth-child(2) { fill: #fde047 !important; opacity: .10 !important; }

html[data-theme="dark"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeDark) !important; filter: drop-shadow(0 0 10px rgba(192, 132, 252, 0.75)) !important; }
html[data-theme="dark"] .ecosystem-svg .svg-nucleus path { stroke: #e0e7ff !important; filter: drop-shadow(0 0 8px rgba(224, 231, 255, 0.6)) !important; }
html[data-theme="dark"] .ecosystem-svg .svg-ambient circle:first-child { fill: #8b5cf6 !important; opacity: .12 !important; }
html[data-theme="dark"] .ecosystem-svg .svg-ambient circle:nth-child(2) { fill: #ec4899 !important; opacity: .08 !important; }

html[data-theme="light"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeLight) !important; filter: drop-shadow(0 0 8px rgba(79, 70, 229, 0.55)) !important; }
html[data-theme="light"] .ecosystem-svg .svg-nucleus path { stroke: #4338ca !important; filter: drop-shadow(0 0 8px rgba(67, 56, 202, 0.45)) !important; }
html[data-theme="light"] .ecosystem-svg .svg-ambient circle:first-child { fill: #6366f1 !important; opacity: .10 !important; }
html[data-theme="light"] .ecosystem-svg .svg-ambient circle:nth-child(2) { fill: #db2777 !important; opacity: .06 !important; }

html[data-theme="fall"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeFall) !important; filter: drop-shadow(0 0 9px rgba(233, 120, 36, 0.78)) !important; }
html[data-theme="fall"] .ecosystem-svg .svg-nucleus path { stroke: #ffe0a0 !important; filter: drop-shadow(0 0 8px rgba(255, 224, 160, 0.6)) !important; }

/* Featured Banner Carousel */
.home-featured-carousel {
  width: min(1200px, calc(100% - 32px));
  margin: 32px auto 44px;
  position: relative;
  border-radius: 26px;
  overflow: hidden;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.52);
}
.featured-carousel-viewport {
  position: relative;
  width: 100%;
  min-height: 165px;
  overflow: hidden;
  border-radius: 26px;
}
.featured-carousel-track {
  display: flex;
  transition: transform 0.45s cubic-bezier(0.25, 1, 0.5, 1);
  width: 100%;
}
.featured-slide {
  flex: 0 0 100%;
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 28px;
  padding: 30px 42px;
  min-height: 165px;
  position: relative;
  text-decoration: none;
  color: #fff;
  border-radius: 26px;
  border: 1px solid rgba(255, 255, 255, 0.18);
  backdrop-filter: blur(22px) saturate(190%);
  -webkit-backdrop-filter: blur(22px) saturate(190%);
  box-sizing: border-box;
}
.featured-slide-dailybreath {
  background: radial-gradient(circle at 85% 20%, rgba(52, 211, 153, 0.32), transparent 45%),
              linear-gradient(135deg, rgba(12, 34, 25, 0.95) 0%, rgba(6, 20, 15, 0.98) 100%);
  border-color: rgba(52, 211, 153, 0.38);
}
.featured-slide-french {
  background: radial-gradient(circle at 85% 20%, rgba(59, 130, 246, 0.32), transparent 45%),
              linear-gradient(135deg, rgba(14, 28, 54, 0.95) 0%, rgba(8, 16, 36, 0.98) 100%);
  border-color: rgba(96, 165, 250, 0.38);
}
.featured-slide-babynames {
  background: radial-gradient(circle at 85% 20%, rgba(244, 114, 182, 0.32), transparent 45%),
              linear-gradient(135deg, rgba(46, 18, 38, 0.95) 0%, rgba(24, 10, 22, 0.98) 100%);
  border-color: rgba(244, 114, 182, 0.38);
}
.featured-slide-tryos {
  background: radial-gradient(circle at 85% 20%, rgba(168, 85, 247, 0.34), transparent 45%),
              linear-gradient(135deg, rgba(32, 16, 56, 0.95) 0%, rgba(14, 8, 30, 0.98) 100%);
  border-color: rgba(192, 132, 252, 0.42);
}
.featured-slide-vpn {
  background: radial-gradient(circle at 85% 20%, rgba(14, 165, 233, 0.32), transparent 45%),
              linear-gradient(135deg, rgba(10, 26, 48, 0.95) 0%, rgba(6, 14, 30, 0.98) 100%);
  border-color: rgba(56, 189, 248, 0.38);
}
.featured-slide-academy {
  background: radial-gradient(circle at 85% 20%, rgba(255, 191, 50, 0.34), transparent 45%),
              linear-gradient(135deg, rgba(38, 26, 10, 0.95) 0%, rgba(18, 12, 4, 0.98) 100%);
  border-color: rgba(255, 191, 50, 0.42);
}
.featured-slide__content {
  display: flex;
  align-items: center;
  gap: 24px;
  z-index: 2;
}
.featured-slide__icon {
  width: 66px;
  height: 66px;
  flex: 0 0 66px;
  border-radius: 18px;
  display: grid;
  place-items: center;
  font-size: 32px;
  border: 1px solid rgba(255, 255, 255, 0.24);
  box-shadow: inset 0 1px 2px rgba(255,255,255,0.45), 0 10px 24px rgba(0,0,0,0.45);
}
.featured-slide-dailybreath .featured-slide__icon { background: linear-gradient(135deg, #10b981, #059669); color: #fff; }
.featured-slide-french .featured-slide__icon { background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: #fff; }
.featured-slide-babynames .featured-slide__icon { background: linear-gradient(135deg, #ec4899, #be185d); color: #fff; }
.featured-slide-tryos .featured-slide__icon { background: linear-gradient(135deg, #8b5cf6, #6d28d9); color: #fff; }
.featured-slide-vpn .featured-slide__icon { background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; }
.featured-slide-academy .featured-slide__icon { background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; }
.featured-slide__info {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.featured-slide__badges {
  display: flex;
  align-items: center;
  gap: 7px;
  flex-wrap: wrap;
}
.featured-badge {
  font-size: 10.5px;
  font-weight: 850;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  padding: 3px 9px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.14);
  border: 1px solid rgba(255, 255, 255, 0.22);
  color: #fff;
}
.featured-badge-accent {
  background: rgba(255, 255, 255, 0.24);
  font-weight: 900;
}
.featured-slide__title {
  margin: 0;
  font-family: var(--font-heading, "Space Grotesk", Inter, sans-serif);
  font-size: clamp(20px, 2.3vw, 27px);
  font-weight: 850;
  letter-spacing: -0.02em;
  color: #fff;
}
.featured-slide__desc {
  margin: 0;
  color: rgba(255, 255, 255, 0.85);
  font-size: clamp(13.5px, 1.45vw, 15px);
  max-width: 680px;
  line-height: 1.48;
}
.featured-slide__action {
  z-index: 2;
  white-space: nowrap;
}
.featured-slide-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 13px 26px;
  border-radius: 14px;
  font-family: var(--font-heading, "Space Grotesk", Inter, sans-serif);
  font-size: 14px;
  font-weight: 850;
  letter-spacing: 0.02em;
  color: #fff;
  border: 1px solid rgba(255, 255, 255, 0.34);
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.26), rgba(255, 255, 255, 0.10));
  box-shadow: inset 0 1px 2px rgba(255,255,255,0.45), 0 10px 26px rgba(0,0,0,0.4);
  transition: transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
}
.featured-slide-btn:hover {
  transform: translateY(-2px) scale(1.03);
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.36), rgba(255, 255, 255, 0.16));
  box-shadow: inset 0 1px 3px rgba(255,255,255,0.6), 0 14px 34px rgba(0,0,0,0.5);
}
.featured-carousel-nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 42px;
  height: 42px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.25);
  background: rgba(10, 16, 32, 0.75);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  color: #fff;
  font-size: 20px;
  display: grid;
  place-items: center;
  cursor: pointer;
  z-index: 5;
  transition: background 0.2s, transform 0.2s, border-color 0.2s;
}
.featured-carousel-nav:hover {
  background: rgba(255, 255, 255, 0.25);
  border-color: #fff;
  transform: translateY(-50%) scale(1.1);
}
}
.featured-carousel-prev { left: 10px; }
.featured-carousel-next { right: 10px; }
.featured-carousel-dots {
  position: absolute;
  bottom: 8px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 7px;
  z-index: 5;
}
.featured-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.32);
  border: none;
  padding: 0;
  cursor: pointer;
  transition: width 0.25s ease, background 0.25s ease;
}
.featured-dot.active {
  width: 22px;
  background: #ffffff;
  box-shadow: 0 0 8px rgba(255, 255, 255, 0.8);
}
@media (max-width: 768px) {
  .featured-slide {
    flex-direction: column;
    align-items: flex-start;
    padding: 18px 20px 24px;
    gap: 14px;
  }
  .featured-slide__action {
    width: 100%;
  }
  .featured-slide-btn {
    width: 100%;
    justify-content: center;
  }
  .featured-carousel-nav {
    display: none;
  }
}

.nav a[href="#wallet"]{border-color:var(--blue)}
.world.wallet{--accent:var(--blue);background:radial-gradient(ellipse at 75% 30%,#2f62c555 0,transparent 34%),linear-gradient(130deg,#061328,#081d45 58%,#190c37)}
html[data-theme="light"] .world.wallet{background:linear-gradient(130deg,#eef5ff,#e2ecff 58%,#f2e9ff)}
#beyond-os-shell .locale-picker,#beyond-os-shell .theme-toggle{width:38px;height:38px;flex:0 0 38px}
@media(max-width:650px){#beyond-os-shell .bos-actions{gap:6px}}
.brand-atom{display:inline-grid;width:38px;height:38px;place-items:center;vertical-align:middle;margin-right:9px;border:none!important;background:transparent!important;box-shadow:none!important}
.brand-atom img{display:block;width:34px;height:34px;filter:drop-shadow(0 0 8px rgba(143,100,255,.32))}
.nav>a[href="/academy/"]{border-color:var(--gold)}.nav>a[href="/beyond-tv/"]{border-color:var(--pink)}.nav>a[href="/beyond-games/"]{border-color:#a855f7}.nav>a[href="/beyond-market/"]{border-color:var(--blue)}.nav>a[href="/release-notes.php"]{border-color:#51db78}
.nav>a[href="/academy/"]:hover,.nav>a[href="/academy/"]:focus-visible{color:#ffd16b}.nav>a[href="/beyond-tv/"]:hover,.nav>a[href="/beyond-tv/"]:focus-visible{color:#ff73ba}.nav>a[href="/beyond-games/"]:hover,.nav>a[href="/beyond-games/"]:focus-visible{color:#c69cff}.nav>a[href="/beyond-market/"]:hover,.nav>a[href="/beyond-market/"]:focus-visible{color:#70a7ff}.nav>a[href="/release-notes.php"]:hover,.nav>a[href="/release-notes.php"]:focus-visible{color:#74e798}
.currency-picker{position:relative;display:flex;align-items:center;opacity:0.9;min-width:84px;height:43px;border:1px solid rgba(255,255,255,.2);border-radius:999px;background:rgba(255,255,255,.055);overflow:hidden}.currency-picker:focus-within{outline:2px solid #a99cff;outline-offset:2px}.currency-picker>span[aria-hidden="true"]{display:none}.currency-picker>span.visually-hidden{position:absolute!important}.currency-picker select,#homeCurrency{position:relative;width:100%;height:100%;padding:0 25px 0 12px;border:0;outline:0;color:#fff;background:transparent;background-color:black!important;font:900 11px/1 inherit;cursor:pointer;appearance:none}.currency-picker:after{content:"⌄";position:absolute;right:10px;top:11px;color:#aeb4ca;font-size:12px;pointer-events:none}.currency-picker option{color:#111;background:#fff}html[data-theme="light"] .currency-picker{border-color:rgba(23,26,46,.2);background:rgba(255,255,255,.62)}html[data-theme="light"] .currency-picker select{color:#fff}@media(max-width:560px){.currency-picker{min-width:78px;height:40px}.currency-picker select{padding-left:10px;padding-right:20px;font-size:10px}.currency-picker:after{right:7px}}
.brand,.nav,.primary,.ghost,.home-live-button{font-family:"Space Grotesk",Inter,system-ui,sans-serif}.brand{font-weight:700;letter-spacing:-.055em}.nav>a:not(.primary){font-weight:600;letter-spacing:-.015em}
.primary, .hero-action-buttons .ghost, .jaguar-banner .ghost, .home-jaguar__send {
  position: relative;
  border-radius: 16px;
  border: 1px solid rgba(255,255,255,.32);
  background: linear-gradient(155deg, #b89bff 0%, #7c52ff 50%, #4820c7 100%);
  color: #fff;
  font-weight: 800;
  letter-spacing: -0.01em;
  box-shadow: inset 0 2px 4px rgba(255,255,255,.45), inset 0 -3px 6px rgba(0,0,0,.4), 0 12px 30px rgba(105,72,255,.38);
  transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  cursor: pointer;
}
.primary:hover, .hero-action-buttons .ghost:hover, .jaguar-banner .ghost:hover, .home-jaguar__send:hover {
  transform: translateY(-2px);
  box-shadow: inset 0 2px 5px rgba(255,255,255,.5), inset 0 -2px 4px rgba(0,0,0,.3), 0 16px 36px rgba(112,87,255,.48);
}
.primary:active, .hero-action-buttons .ghost:active, .jaguar-banner .ghost:active, .home-jaguar__send:active {
  transform: translateY(1px);
  box-shadow: inset 0 3px 6px rgba(0,0,0,.4), 0 4px 12px rgba(95,73,255,.3);
}

/* Shared tactile treatment for every action on the BIT home experience. */
.home-page :is(.login-btn,.explore,.home-live-button,.home-jaguar__chip,.theme-toggle,.menu-toggle,.drawer-close) {
  position:relative;
  isolation:isolate;
  border-color:rgba(255,255,255,.34)!important;
  background-image:linear-gradient(165deg,rgba(255,255,255,.18),rgba(255,255,255,.035) 42%,rgba(0,0,0,.2))!important;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.36),inset 0 -3px 5px rgba(0,0,0,.34),0 8px 0 rgba(4,6,18,.32),0 15px 30px rgba(0,0,0,.24)!important;
  transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease,filter .18s ease;
}
.home-page :is(.login-btn,.explore,.home-live-button,.home-jaguar__chip,.theme-toggle,.menu-toggle,.drawer-close):before {
  content:"";
  position:absolute;
  z-index:-1;
  inset:1px 2px auto;
  height:42%;
  border-radius:inherit;
  background:linear-gradient(180deg,rgba(255,255,255,.18),transparent);
  pointer-events:none;
}
.home-page :is(.login-btn,.explore,.home-live-button,.home-jaguar__chip,.theme-toggle,.menu-toggle,.drawer-close):hover {
  transform:translateY(-2px);
  border-color:rgba(203,189,255,.72)!important;
  filter:brightness(1.12);
  box-shadow:inset 0 1px 0 rgba(255,255,255,.45),inset 0 -2px 4px rgba(0,0,0,.27),0 10px 0 rgba(4,6,18,.27),0 21px 35px rgba(81,62,196,.3)!important;
}
.home-page :is(.login-btn,.explore,.home-live-button,.home-jaguar__chip,.theme-toggle,.menu-toggle,.drawer-close):active {
  transform:translateY(5px);
  filter:brightness(.96);
  box-shadow:inset 0 3px 7px rgba(0,0,0,.42),0 3px 0 rgba(4,6,18,.3),0 7px 14px rgba(0,0,0,.2)!important;
}
.home-page :is(.login-btn,.explore,.home-live-button,.home-jaguar__chip,.theme-toggle,.menu-toggle,.drawer-close):focus-visible {
  outline:2px solid #fff;
  outline-offset:3px;
}
html[data-theme="light"] .home-page :is(.login-btn,.explore,.home-jaguar__chip,.theme-toggle,.menu-toggle,.drawer-close) {
  border-color:rgba(63,50,151,.26)!important;
  background-color:rgba(248,248,255,.92)!important;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.86),inset 0 -3px 5px rgba(54,48,92,.12),0 8px 0 rgba(47,54,92,.16),0 15px 28px rgba(59,66,112,.16)!important;
}
@media (prefers-reduced-motion:reduce) {
  .home-page :is(.login-btn,.explore,.home-live-button,.home-jaguar__chip,.theme-toggle,.menu-toggle,.drawer-close) { transition:none; }
}
</style>
<style>
.hero-kicker,.platform-kicker{display:inline-flex;align-items:center;gap:9px;color:#b9adff;font-size:11px;font-weight:850;letter-spacing:.16em;text-transform:uppercase}.hero-kicker:before,.platform-kicker:before{content:"";width:7px;height:7px;border-radius:50%;background:#7f67ff;box-shadow:0 0 14px #7f67ff}.hero .intro{max-width:500px;font-size:17px}.hero-actions .primary{min-height:50px;padding-inline:24px}.jaguar-banner{margin:0 auto 54px;padding:36px 42px;border:1px solid rgba(255,191,50,.45);border-radius:26px;background:radial-gradient(circle at 87% 16%,rgba(255,191,50,.18),transparent 27%),radial-gradient(circle at 70% 100%,rgba(112,87,255,.22),transparent 43%),linear-gradient(120deg,rgba(30,27,72,.96),rgba(56,23,66,.92));display:flex;flex-direction:column;gap:24px}.jaguar-banner__top{display:grid;grid-template-columns:1fr auto;align-items:center;gap:32px;padding-bottom:24px;border-bottom:1px solid rgba(255,255,255,.1)}.jaguar-banner__top .platform-kicker{color:#ffe0a0}.jaguar-banner__top h2{margin:12px 0 8px;font-size:clamp(31px,4.2vw,49px);line-height:1;letter-spacing:-.055em}.jaguar-banner__top p{max-width:700px;margin:0;color:#d6d9e9;line-height:1.65}.jaguar-banner .ghost{border-color:rgba(255,221,139,.55);color:#fff;background:rgba(255,255,255,.06)}.platform-proof{position:relative;padding:84px 0 96px}.platform-proof:before{content:"";position:absolute;inset:8% 0 auto;height:360px;background:radial-gradient(circle at 30% 40%,rgba(81,219,120,.08),transparent 34%),radial-gradient(circle at 72% 32%,rgba(112,87,255,.12),transparent 38%);pointer-events:none}.platform-head{position:relative;display:grid;grid-template-columns:1.2fr .8fr;align-items:end;gap:50px;margin-bottom:34px}.platform-head h2{max-width:760px;margin:16px 0 0;font-size:clamp(42px,6vw,74px);line-height:.95;letter-spacing:-.06em}.platform-head p{margin:0;color:var(--muted);font-size:17px;line-height:1.65}.proof-strip{position:relative;display:grid;grid-template-columns:repeat(3,1fr);margin-bottom:18px;border:1px solid var(--line);border-radius:22px;background:rgba(255,255,255,.035);overflow:hidden;box-shadow:0 28px 80px rgba(0,0,0,.22)}.proof-stat{min-height:132px;padding:27px 30px;border-right:1px solid var(--line)}.proof-stat:last-child{border-right:0}.proof-stat strong{display:block;font-size:clamp(31px,4vw,49px);line-height:1;letter-spacing:-.055em}.proof-stat span{display:block;margin-top:10px;color:#aeb5c9;font-size:12px;line-height:1.45}.product-grid{position:relative;display:grid;grid-template-columns:repeat(5,1fr);gap:12px}.product-card{--card-accent:#7057ff;position:relative;min-height:280px;padding:24px;border:1px solid color-mix(in srgb,var(--card-accent) 42%,rgba(255,255,255,.08));border-radius:22px;display:flex;flex-direction:column;text-decoration:none;overflow:hidden;background:radial-gradient(circle at 90% 5%,color-mix(in srgb,var(--card-accent) 20%,transparent),transparent 38%),linear-gradient(150deg,rgba(17,23,45,.94),rgba(7,10,23,.98));transition:transform .2s,border-color .2s}.product-card:hover,.product-card:focus-visible{transform:translateY(-5px);border-color:var(--card-accent)}.product-card.health{--card-accent:var(--green)}.product-card.education{--card-accent:var(--gold)}.product-card.wallet{--card-accent:var(--blue)}.product-card.entertainment{--card-accent:var(--pink)}.product-number{color:var(--card-accent);font-size:11px;font-weight:900;letter-spacing:.14em}.product-card h3{margin:22px 0 10px;font-size:28px;letter-spacing:-.045em}.product-card p{margin:0;color:#afb6ca;font-size:14px;line-height:1.6}.product-link{margin-top:auto;padding-top:26px;color:#fff;font-size:13px;font-weight:800}.platform-loop{position:relative;margin-top:18px;padding:34px;border:1px solid rgba(112,87,255,.34);border-radius:24px;background:linear-gradient(120deg,rgba(37,32,92,.72),rgba(56,20,71,.66));display:grid;grid-template-columns:.85fr 1.15fr;gap:50px;align-items:center}.platform-loop h3{margin:10px 0 0;font-size:clamp(29px,4vw,45px);line-height:1;letter-spacing:-.05em}.loop-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}.loop-step{padding:17px 12px;border:1px solid rgba(255,255,255,.12);border-radius:15px;background:rgba(255,255,255,.045);text-align:center}.loop-step b{display:block;font-size:13px}.loop-step span{display:block;margin-top:5px;color:#b8bed2;font-size:10px;line-height:1.35}.investor-banner{margin:0;padding:24px 0 0;border:0;border-top:1px solid rgba(255,255,255,.1);border-radius:0;background:transparent;display:flex;align-items:center;justify-content:space-between;gap:32px}.jaguar-banner .investor-banner{margin:0!important;padding:24px 0 0!important;border:0!important;border-top:1px solid rgba(255,255,255,.1)!important;border-radius:0!important;background:transparent!important;box-shadow:none!important;backdrop-filter:none!important;-webkit-backdrop-filter:none!important}.investor-banner .platform-kicker{color:#d0c7ff!important}.investor-banner h2{margin:12px 0 8px;font-size:clamp(26px,3.5vw,38px);line-height:1.05;letter-spacing:-.05em}.investor-banner p{max-width:650px;margin:0;color:#c8cede;line-height:1.6}.investor-banner .primary{flex:0 0 auto;min-height:52px;padding-inline:24px}.nav>a[href="/investors.php"]{border-color:#8f72ff!important;color:#d5ceff!important}html[data-theme="light"] .proof-strip,html[data-theme="light"] .product-card{background:rgba(255,255,255,.92)}html[data-theme="light"] .product-card p,html[data-theme="light"] .proof-stat span{color:#4d546b}html[data-theme="light"] .product-link{color:#1c2034}html[data-theme="light"] .platform-loop,html[data-theme="light"] .investor-banner,html[data-theme="light"] .jaguar-banner{color:#15182a}
html[data-theme="light"] .hero-kicker,html[data-theme="light"] .platform-kicker{color:#482ea0!important}
html[data-theme="light"] .hero-kicker:before,html[data-theme="light"] .platform-kicker:before{background:#5633c8;box-shadow:0 0 10px rgba(86,51,200,.4)}
html[data-theme="light"] .tagline{color:#0e1124!important;font-weight:900!important}
html[data-theme="light"] .intro{color:#4b5268!important}
html[data-theme="light"] .home-jaguar{background:linear-gradient(145deg,rgba(246,243,255,.97),rgba(238,242,255,.97))!important;border-color:rgba(110,80,220,.32)!important;box-shadow:0 18px 45px rgba(50,40,120,.1)!important}
html[data-theme="light"] .home-jaguar__heading{color:#15182a!important}
html[data-theme="light"] .home-jaguar__field{color:#3f2a9d!important}
html[data-theme="light"] .home-jaguar__field select{border-color:rgba(45,35,120,.24)!important;background:rgba(255,255,255,.9)!important;color:#15182a!important}
html[data-theme="light"] .home-jaguar__prompt{border-color:rgba(45,35,120,.22)!important;background:rgba(255,255,255,.92)!important;color:#15182a!important}
html[data-theme="light"] .home-jaguar__prompt::placeholder{color:#656d88!important}
html[data-theme="light"] .home-jaguar__chip{color:#2b1875!important;font-weight:850!important;background-color:#e5dbff!important;border-color:rgba(90,55,200,.38)!important}
html[data-theme="light"] .home-jaguar__chip:hover{color:#170757!important;background-color:#d7c7ff!important;border-color:rgba(90,55,200,.55)!important}
html[data-theme="light"] .hero-action-buttons .ghost,html[data-theme="light"] .jaguar-banner .ghost{color:#1a0d52!important;font-weight:850!important;background:linear-gradient(155deg,#ffffff 0%,#ece5ff 100%)!important;border-color:rgba(95,65,210,.38)!important;box-shadow:inset 0 1px 0 #ffffff,inset 0 -3px 5px rgba(50,30,120,.16),0 8px 22px rgba(50,30,120,.14)!important}
html[data-theme="light"] .hero-action-buttons .ghost:hover,html[data-theme="light"] .jaguar-banner .ghost:hover{color:#0b0238!important;background:linear-gradient(155deg,#ffffff 0%,#ded3ff 100%)!important;border-color:rgba(95,65,210,.55)!important;box-shadow:inset 0 1px 0 #ffffff,inset 0 -2px 4px rgba(50,30,120,.22),0 12px 28px rgba(70,45,180,.22)!important}
html[data-theme="light"] .home-live-switch button{color:#15182a!important;background:linear-gradient(155deg,rgba(255,255,255,.96),rgba(238,233,255,.94))!important;border-color:rgba(80,55,180,.28)!important;box-shadow:inset 0 1px rgba(255,255,255,.9),0 8px 20px rgba(40,30,100,.14)!important}
html[data-theme="light"] .home-live-switch__label{color:#15182a!important;font-weight:850!important}
html[data-theme="light"] .home-live-switch__number{color:#4a526b!important;font-weight:900!important}
html[data-theme="light"] .home-live-switch button.active{border-color:#6848e0!important;background:linear-gradient(150deg,#ede6ff 0%,#d5c8ff 100%)!important;box-shadow:0 10px 25px rgba(95,70,220,.32),inset 0 1px #ffffff!important}
html[data-theme="light"] .home-live-switch button.active .home-live-switch__label{color:#170954!important;font-weight:900!important}
html[data-theme="light"] .home-jaguar__note{color:#4e566d!important}
html[data-theme="light"] .home-jaguar__toolbar{border-bottom-color:rgba(45,35,120,.12)!important}
html[data-theme="light"] .home-jaguar__modes{background:rgba(215,205,245,.5)!important;border-color:rgba(110,80,220,.25)!important}
html[data-theme="light"] .home-jaguar__mode-btn{color:#3f2a9d!important}
html[data-theme="light"] .home-jaguar__mode-btn:hover{color:#1a0860!important;background:rgba(255,255,255,.6)!important}
html[data-theme="light"] .home-jaguar__mode-btn.active{color:#fff!important;background:linear-gradient(135deg,#6548e3,#c53295)!important}
html[data-theme="light"] .home-jaguar__model select{border-color:rgba(45,35,120,.24)!important;background:rgba(255,255,255,.98)!important;color:#15182a!important}
html[data-theme="light"] .home-jaguar__links a{color:#542db7!important}
html[data-theme="light"] .home-jaguar__response{background:rgba(255,255,255,.95)!important;color:#15182a!important;border-color:rgba(45,35,120,.22)!important}
html[data-theme="light"] .product-card.health .product-number{color:#106f42!important}
html[data-theme="light"] .product-card.education .product-number{color:#a37200!important}
html[data-theme="light"] .product-card.wallet .product-number{color:#1450c7!important}
html[data-theme="light"] .product-card.entertainment .product-number{color:#bf1768!important}
html[data-theme="light"] .platform-head h2{color:#15182a!important}
html[data-theme="light"] .platform-head p{color:#4d546b!important}
html[data-theme="light"] .proof-strip{background:rgba(255,255,255,.88)!important;border-color:rgba(35,40,75,.16)!important}
html[data-theme="light"] .proof-stat strong{color:#15182a!important}
html[data-theme="light"] .platform-loop{background:linear-gradient(120deg,rgba(242,240,255,.96),rgba(248,244,255,.96))!important;border-color:rgba(102,78,220,.3)!important}
html[data-theme="light"] .loop-step{background:rgba(255,255,255,.88)!important;border-color:rgba(62,50,150,.18)!important}
html[data-theme="light"] .loop-step b{color:#15182a!important}
html[data-theme="light"] .loop-step span{color:#525a72!important}
html[data-theme="light"] .jaguar-banner{background:linear-gradient(120deg,rgba(243,239,255,.97),rgba(250,240,255,.95))!important;border-color:rgba(180,120,30,.4)!important}
html[data-theme="light"] .jaguar-banner__top{border-bottom-color:rgba(45,35,120,.12)!important}
html[data-theme="light"] .jaguar-banner__top .platform-kicker{color:#8e5d00!important}
html[data-theme="light"] .jaguar-banner__top h2{color:#15182a!important}
html[data-theme="light"] .jaguar-banner__top p{color:#4b5269!important}
html[data-theme="light"] .jaguar-banner .investor-banner{background:transparent!important;border:0!important;border-top:1px solid rgba(45,35,120,.12)!important;color:#15182a!important}
html[data-theme="light"] .investor-banner .platform-kicker{color:#4b30a5!important}
html[data-theme="light"] .investor-banner h2{color:#15182a!important}
html[data-theme="light"] .investor-banner p{color:#4b5269!important}@media(max-width:980px){.product-grid{grid-template-columns:repeat(2,1fr)}.platform-loop{grid-template-columns:1fr}.nav>a[href="/release-notes.php"]{display:none!important}}@media(max-width:760px){.jaguar-banner{padding:30px}.jaguar-banner__top{grid-template-columns:1fr;gap:20px}.platform-proof{padding:58px 0 70px}.platform-head{grid-template-columns:1fr;gap:18px}.proof-strip{grid-template-columns:1fr}.proof-stat{min-height:auto;border-right:0;border-bottom:1px solid var(--line)}.proof-stat:last-child{border-bottom:0}.loop-steps{grid-template-columns:repeat(2,1fr)}.investor-banner{align-items:flex-start;flex-direction:column;padding:24px 0 0!important}.investor-banner .primary,.jaguar-banner .ghost{width:100%}}@media(max-width:560px){.hero-kicker{margin-bottom:14px}.platform-head h2{font-size:42px}.product-grid{grid-template-columns:1fr}.product-card{min-height:230px}.platform-loop{padding:25px 20px}.nav>a[href="/investors.php"]{display:none!important}}
@media(max-width:560px){body.home-page>.top{display:none}.footer a{display:flex;align-items:center;min-height:44px;margin:0}.footer h4{margin-bottom:8px}}
.site-header{position:relative;z-index:30;min-height:76px;width:calc(100% - 32px);max-width:none;margin:auto;box-sizing:border-box}@media(min-width:1081px){.site-header .nav{gap:8px!important;display:flex!important;align-items:center!important}}
.nav-dropdown,.vps-dropdown{position:relative;display:inline-flex;align-items:center}
/* Clean transparent nav links with vibrant brand-colored underlines */
.nav-dropdown .nav-trigger,
.vps-dropdown .vps-nav-link,
.site-header .nav > a:not(.primary) {
  display: inline-flex !important;
  align-items: center !important;
  gap: 5px !important;
  background: transparent !important;
  color: #ffffff !important;
  border: 0 !important;
  border-bottom: 2.5px solid transparent !important;
  outline: 0 !important;
  box-shadow: none !important;
  font-weight: 750 !important;
  font-size: 13.5px !important;
  border-radius: 6px 6px 2px 2px !important;
  padding: 6px 10px 4px 10px !important;
  text-decoration: none !important;
  white-space: nowrap !important;
  cursor: pointer !important;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.35) !important;
  transition: opacity .18s ease, transform .18s ease, color .18s ease, border-color .18s ease, box-shadow .18s ease !important;
  line-height: 1.2 !important;
}
.nav-dropdown:hover .nav-trigger,
.nav-dropdown:focus-within .nav-trigger,
.nav-dropdown .nav-trigger:hover,
.nav-dropdown .nav-trigger:focus-visible,
.vps-dropdown:hover .vps-nav-link,
.vps-dropdown:focus-within .vps-nav-link,
.site-header .nav > a:not(.primary):hover,
.site-header .nav > a:not(.primary):focus-visible {
  background: transparent !important;
  border-top: 0 !important;
  border-left: 0 !important;
  border-right: 0 !important;
  outline: 0 !important;
  transform: translateY(-1px) !important;
  color: #fff3e0 !important;
  text-shadow: 0 2px 8px rgba(0, 0, 0, 0.45), 0 0 12px rgba(255, 255, 255, 0.35) !important;
}

/* Color underlined primary navigation links */
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/academy/"] { border-bottom-color: #ffd16b !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/beyond-tv/"] { border-bottom-color: #f2469d !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/beyond-games/"] { border-bottom-color: #a855f7 !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="host.beyondimagination"] { border-bottom-color: #86e9ca !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/ai/"] { border-bottom-color: #fbbf24 !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="os.beyondimagination"] { border-bottom-color: #83a7ff !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/beyond-market/"] { border-bottom-color: #448cff !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="release-notes.php"] { border-bottom-color: #51db78 !important; }

:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="/academy/"]:hover { box-shadow: 0 3px 8px rgba(255, 209, 107, 0.4) !important; }
:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="/beyond-tv/"]:hover { box-shadow: 0 3px 8px rgba(242, 70, 157, 0.4) !important; }
:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="/beyond-games/"]:hover { box-shadow: 0 3px 8px rgba(168, 85, 247, 0.4) !important; }
:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="host.beyondimagination"]:hover { box-shadow: 0 3px 8px rgba(134, 233, 202, 0.4) !important; }
:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="/ai/"]:hover { box-shadow: 0 3px 8px rgba(251, 191, 36, 0.4) !important; }
:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="os.beyondimagination"]:hover { box-shadow: 0 3px 8px rgba(131, 167, 255, 0.4) !important; }
:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="/beyond-market/"]:hover { box-shadow: 0 3px 8px rgba(68, 140, 255, 0.4) !important; }
:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="release-notes.php"]:hover { box-shadow: 0 3px 8px rgba(81, 219, 120, 0.4) !important; }
.nav-arrow,.vps-dropdown-arrow{font-size:9px;line-height:1;display:inline-block;transition:transform .2s ease;opacity:.9;color:#fff!important}
.nav-dropdown:hover .nav-arrow,.nav-dropdown:focus-within .nav-arrow,.vps-dropdown:hover .vps-dropdown-arrow,.vps-dropdown:focus-within .vps-dropdown-arrow{transform:rotate(180deg)}
html[data-theme="light"] .nav-dropdown .nav-trigger,html[data-theme="light"] .vps-dropdown .vps-nav-link,html[data-theme="light"] .site-header .nav>a:not(.primary),html[data-theme="light"] .nav-arrow,html[data-theme="light"] .vps-dropdown-arrow{color:#171a2e!important;text-shadow:none!important}
html[data-theme="light"] .nav-dropdown:hover .nav-trigger,html[data-theme="light"] .nav-dropdown:focus-within .nav-trigger,html[data-theme="light"] .vps-dropdown:hover .vps-nav-link,html[data-theme="light"] .vps-dropdown:focus-within .vps-nav-link,html[data-theme="light"] .site-header .nav>a:not(.primary):hover,html[data-theme="light"] .site-header .nav>a:not(.primary):focus-visible{color:#4f46e5!important;text-shadow:none!important}
.nav-dropdown-menu,.vps-dropdown-menu{position:absolute;top:calc(100% + 10px);left:50%;transform:translateX(-50%) translateY(6px);min-width:270px;max-height:calc(100vh - 110px);overflow-y:auto;background:#fff;border:1px solid #e7ded5;border-radius:14px;box-shadow:0 18px 45px rgba(28,25,23,.18),0 2px 10px rgba(0,0,0,.06);padding:7px;display:flex;flex-direction:column;gap:3px;opacity:0;visibility:hidden;pointer-events:none;transition:opacity .18s ease,transform .18s ease,visibility .18s ease;z-index:1000}
.nav-dropdown.align-left .nav-dropdown-menu{left:0;transform:translateY(6px)}
.nav-dropdown.align-right .nav-dropdown-menu{left:auto;right:0;transform:translateY(6px)}
.nav-dropdown-menu::before,.vps-dropdown-menu::before{content:'';position:absolute;top:-6px;left:50%;transform:translateX(-50%) rotate(45deg);width:10px;height:10px;background:#fff;border-left:1px solid #e7ded5;border-top:1px solid #e7ded5}
.nav-dropdown.align-left .nav-dropdown-menu::before{left:24px;transform:rotate(45deg)}
.nav-dropdown.align-right .nav-dropdown-menu::before{left:auto;right:24px;transform:rotate(45deg)}
.nav-dropdown:hover .nav-dropdown-menu,.nav-dropdown:focus-within .nav-dropdown-menu,.vps-dropdown:hover .vps-dropdown-menu,.vps-dropdown:focus-within .vps-dropdown-menu{opacity:1;visibility:visible;pointer-events:auto;transform:translateX(-50%) translateY(0)}
.nav-dropdown.align-left:hover .nav-dropdown-menu,.nav-dropdown.align-left:focus-within .nav-dropdown-menu{transform:translateY(0)}
.nav-dropdown.align-right:hover .nav-dropdown-menu,.nav-dropdown.align-right:focus-within .nav-dropdown-menu{transform:translateY(0)}
.nav-dropdown-item,.vps-dropdown-item{display:flex!important;align-items:center;gap:11px;padding:8px 10px!important;border-radius:9px;text-decoration:none;border:1px solid transparent!important;transition:all .15s ease}
.nav-dropdown-item:hover,.nav-dropdown-item:focus,.vps-dropdown-item:hover,.vps-dropdown-item:focus{background:#fff8f3!important;border-color:#fbd38d!important;transform:translateX(2px)}
.nav-item-icon,.vps-item-icon{font-size:16px;line-height:1;display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;background:#fdf2e9;flex-shrink:0}
.nav-item-text,.vps-item-text{display:flex;flex-direction:column;gap:2px;text-align:left}
.nav-item-text strong,.vps-item-text strong{font-size:12.5px;color:#1c1917!important;font-weight:700;line-height:1.2}
.nav-item-text small,.vps-item-text small{font-size:11px;color:#78716c!important;line-height:1.2}
html[data-theme="dark"] .nav-dropdown-menu,html[data-theme="dark"] .vps-dropdown-menu{background:#1c1917;border-color:#443428;box-shadow:0 18px 45px rgba(0,0,0,.65)}
html[data-theme="dark"] .nav-dropdown-menu::before,html[data-theme="dark"] .vps-dropdown-menu::before{background:#1c1917;border-color:#443428}
html[data-theme="dark"] .nav-dropdown-item:hover,html[data-theme="dark"] .vps-dropdown-item:hover{background:rgba(192,86,33,.18)!important;border-color:#c05621!important}
html[data-theme="dark"] .nav-item-icon,html[data-theme="dark"] .vps-item-icon{background:#2a1f17}
html[data-theme="dark"] .nav-item-text strong,html[data-theme="dark"] .vps-item-text strong{color:#f5f5f4!important}
html[data-theme="dark"] .nav-item-text small,html[data-theme="dark"] .vps-item-text small{color:#a8a29e!important}.nav-quick-actions{display:flex;align-items:center;gap:7px}.nav-3d-button,.nav-language{min-height:38px;display:inline-flex;align-items:center;justify-content:center;padding:0 11px;border:1px solid rgba(255,255,255,.28);border-radius:11px;background:linear-gradient(155deg,rgba(255,255,255,.17),rgba(71,53,148,.65));box-shadow:inset 0 1px rgba(255,255,255,.38),inset 0 -3px 5px rgba(3,4,18,.35),0 5px 0 rgba(3,4,18,.28),0 10px 20px rgba(0,0,0,.2);color:#fff;text-decoration:none;font:800 10px/1 "Space Grotesk",Inter,sans-serif;white-space:nowrap;transition:transform .18s ease,box-shadow .18s ease}.nav-3d-button:hover,.nav-language:hover{transform:translateY(-2px);box-shadow:inset 0 1px rgba(255,255,255,.5),inset 0 -2px 4px rgba(3,4,18,.25),0 7px 0 rgba(3,4,18,.22),0 16px 26px rgba(97,75,220,.33)}.nav-3d-button:active{transform:translateY(3px);box-shadow:inset 0 3px 5px rgba(3,4,18,.4),0 2px 0 rgba(3,4,18,.25)}.nav-language{gap:5px}.nav-language select{width:26px;border:0;outline:0;background:transparent;color:inherit;font:inherit;cursor:pointer}.nav-language option{color:#111}.nav-id{background:linear-gradient(155deg,rgba(126,225,190,.45),rgba(22,105,95,.78))}.menu-toggle{display:none;width:44px;height:44px;padding:0;border:1px solid rgba(255,255,255,.2);border-radius:12px;background:rgba(255,255,255,.06);color:inherit;cursor:pointer}.menu-toggle svg{width:22px;height:22px}.mobile-drawer,.mobile-drawer-backdrop{display:none}.mobile-currency{display:none}
@media(max-width:1080px){html,body{overflow-x:hidden!important;max-width:100vw!important}.site-header .nav,.site-header .nav-dropdown,.site-header .vps-dropdown{display:none!important}.menu-toggle{display:grid!important;place-items:center!important}.mobile-drawer-backdrop{position:fixed;inset:0;z-index:999;background:rgba(2,4,13,.7);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}.mobile-drawer{position:fixed;top:0;right:0;z-index:1000;width:min(390px,calc(100% - 24px));height:100dvh;padding:22px;overflow:auto;flex-direction:column;background:linear-gradient(160deg,#171334,#070b1b 58%);border-left:1px solid rgba(255,255,255,.16);box-shadow:-24px 0 70px rgba(0,0,0,.6);color:#fff}.mobile-drawer.is-open,.mobile-drawer-backdrop.is-open{display:flex}.mobile-drawer-backdrop.is-open{display:block}.mobile-drawer-head{display:flex;align-items:center;justify-content:space-between;gap:16px;padding-bottom:19px;border-bottom:1px solid rgba(255,255,255,.13)}.mobile-drawer-head strong{font-size:15px;letter-spacing:.04em;color:#fff}.drawer-close{width:42px;height:42px;padding:0;border:1px solid rgba(255,255,255,.2);border-radius:12px;background:rgba(255,255,255,.08);color:#fff;font-size:27px;cursor:pointer}.mobile-drawer nav{display:grid;gap:6px;padding:18px 0}.mobile-drawer nav a{min-height:48px;display:flex;align-items:center;padding:0 15px;border-radius:12px;text-decoration:none;font-weight:750;font-size:16px;color:#fff;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12)}.mobile-drawer nav a:hover,.mobile-drawer nav a:focus-visible{background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.3);color:#fff}.mobile-drawer .primary{width:100%;min-height:52px;margin-top:auto}.mobile-currency{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:22px;padding-top:20px;border-top:1px solid rgba(255,255,255,.13);font-size:12px;font-weight:800;color:#fff}.mobile-currency .currency-picker{display:flex}.site-header .brand{font-size:21px}body.home-page>.top.site-header{display:flex!important;width:calc(100% - 32px)!important;max-width:none!important;box-sizing:border-box!important}}
html[data-theme="light"] .menu-toggle,html[data-theme="light"] .drawer-close{border-color:rgba(23,26,46,.2);background:rgba(255,255,255,.72);color:#171a2e}html[data-theme="light"] .mobile-drawer{color:#171a2e;background:linear-gradient(160deg,#fbfcff,#e9edfb)}html[data-theme="light"] .mobile-drawer-head,html[data-theme="light"] .mobile-currency{border-color:rgba(23,26,46,.13)}
@media(max-width:560px){.site-header{min-height:68px}.site-header .brand{font-size:18px}.site-header .brand-atom{width:34px;height:34px;margin-right:6px}.site-header .brand-atom img{width:30px;height:30px}.menu-toggle{width:42px;height:42px}.mobile-drawer{width:calc(100% - 20px);padding:19px}}
</style>
<style>
.planet{transform:translate(-50%,-50%);width:clamp(100px,8.5vw,116px);aspect-ratio:1}
.planet.ph{left:17%;top:25%;right:auto;bottom:auto}
.planet.pe{left:77%;top:21%;right:auto;bottom:auto}
.planet.pf{left:24%;top:80%;right:auto;bottom:auto}
.planet.px{left:64%;top:83%;right:auto;bottom:auto}
.planet.ps{left:90%;top:54%;right:auto;bottom:auto}
@media(max-width:560px){.planet{width:88px!important}.planet.ph{left:17%;top:25%}.planet.pe{left:77%;top:21%}.planet.ps{left:90%;top:54%}.planet.px{left:64%;top:83%}.planet.pf{left:24%;top:80%}}
</style>
<style>
.hero-actions{display:grid;gap:14px;margin-top:30px}
.hero-action-buttons{display:flex;flex-wrap:wrap;gap:14px;align-items:center}
.home-jaguar{width:min(1180px,calc(100% - 32px));max-width:1180px;padding:34px 40px;border:1px solid rgba(179,92,255,.36);border-radius:26px;background:radial-gradient(circle at 87% 16%,rgba(255,191,50,.16),transparent 27%),radial-gradient(circle at 70% 100%,rgba(112,87,255,.22),transparent 43%),linear-gradient(145deg,rgba(24,14,43,.94),rgba(8,10,24,.94));box-shadow:0 18px 45px rgba(0,0,0,.22)}
.home-jaguar__console{display:flex;flex-direction:column}
.home-jaguar__header{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px}
.home-jaguar__heading{display:flex;align-items:center;gap:9px;margin:0;color:#f4eaff;font-size:13px;font-weight:900;letter-spacing:.02em}
.home-jaguar__heading i{width:9px;height:9px;border-radius:50%;background:#83efa8;box-shadow:0 0 12px #83efa8}
.home-jaguar__status{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;background:rgba(131,239,168,.12);border:1px solid rgba(131,239,168,.3);color:#83efa8}
.home-jaguar__toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid rgba(255,255,255,.08)}
.home-jaguar__modes{display:inline-flex;gap:4px;background:rgba(0,0,0,.35);padding:3px;border-radius:10px;border:1px solid rgba(255,255,255,.1)}
.home-jaguar__mode-btn{padding:5px 12px;border:0;border-radius:7px;background:transparent;color:#b3a8c7;font:inherit;font-size:11px;font-weight:700;cursor:pointer;transition:all .2s ease}
.home-jaguar__mode-btn:hover{color:#fff;background:rgba(255,255,255,.06)}
.home-jaguar__mode-btn.active{background:linear-gradient(135deg,#7359ee,#dc43a7);color:#fff;box-shadow:0 4px 12px rgba(115,89,238,.35)}
.home-jaguar__model{display:flex;align-items:center;gap:10px;color:#bdb3ca;font-size:11px}
.home-jaguar__model strong{color:#f4eaff;font-size:11px}
.home-jaguar__model details{position:relative}
.home-jaguar__model summary{color:#cfa6ff;cursor:pointer;list-style:none;white-space:nowrap;font-weight:700}
.home-jaguar__model summary::-webkit-details-marker{display:none}
.home-jaguar__model summary::after{content:' ⌄';margin-left:4px}
.home-jaguar__model details[open] summary::after{content:' ⌃'}
.home-jaguar__model select{position:absolute;z-index:20;right:0;top:24px;min-width:230px;padding:9px;border:1px solid rgba(179,92,255,.45);border-radius:10px;background:#141128;color:#fff;font:inherit;font-size:11px;box-shadow:0 12px 30px rgba(0,0,0,.5)}
.home-jaguar__chips{display:flex;flex-wrap:wrap;gap:7px;margin-bottom:12px}
.home-jaguar__chip{padding:5px 11px;border:1px solid rgba(179,92,255,.3);border-radius:20px;background:rgba(179,92,255,.12);color:#e2d4ff;font-size:11px;font-weight:700;cursor:pointer;transition:background .2s,border-color .2s}
.home-jaguar__chip:hover{background:rgba(179,92,255,.28);border-color:rgba(179,92,255,.6)}
.home-jaguar__composer{display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end}
.home-jaguar__prompt{min-height:54px;max-height:140px;padding:12px 14px;border:1px solid rgba(255,255,255,.16);border-radius:12px;resize:vertical;color:#fff;background:rgba(4,6,17,.72);font:inherit;font-size:13px;line-height:1.5}
.home-jaguar__prompt:focus{outline:2px solid rgba(179,92,255,.6);outline-offset:1px}
.home-jaguar__prompt::placeholder{color:#aaa2b9}
.home-jaguar__send{min-height:48px;padding:0 20px;border:0;border-radius:12px;color:#fff;background:linear-gradient(100deg,#7359ee,#dc43a7);font:inherit;font-size:12px;font-weight:900;letter-spacing:.03em;cursor:pointer;box-shadow:0 6px 18px rgba(115,89,238,.35);transition:transform .15s ease}
.home-jaguar__send:hover:not(:disabled){transform:translateY(-1px)}
.home-jaguar__send:disabled{opacity:.55;cursor:wait}
.home-jaguar__response{margin:14px 0 0;padding:16px;border:1px solid rgba(255,255,255,.11);border-radius:14px;color:#f0eafa;background:rgba(4,6,17,.55);font-size:12.5px;line-height:1.6;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;white-space:pre-wrap;box-shadow:inset 0 1px 0 rgba(255,255,255,.05)}
.home-jaguar__response:empty{display:none}
.home-jaguar__response[data-state="loading"]{color:#cfa6ff;animation:pulse 1.4s infinite}
.home-jaguar__response[data-state="error"]{color:#ffc2d3;border-color:rgba(255,100,150,.32)}
.home-jaguar__meta{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-top:10px}
.home-jaguar__note{margin:0;color:#a9a1b9;font-size:11px;line-height:1.45}
.home-jaguar__links{display:inline-flex;align-items:center;gap:12px;font-size:11px}
.home-jaguar__links a{color:#cfa6ff;font-weight:750;text-decoration:none}
.home-jaguar__links a:hover{text-decoration:underline}
@media(max-width:680px){.home-jaguar{padding:20px}.home-jaguar__toolbar{flex-direction:column;align-items:flex-start}.home-jaguar__composer{grid-template-columns:1fr}.home-jaguar__send{width:100%}.home-jaguar__meta{flex-direction:column;align-items:flex-start}}
</style>
<style>
.loop-steps{perspective:1000px;gap:12px}.loop-step{position:relative;min-height:116px;padding:19px 12px;border-color:rgba(198,184,255,.3);background:linear-gradient(145deg,rgba(255,255,255,.16),rgba(255,255,255,.035) 43%,rgba(5,7,20,.24));box-shadow:inset 0 1px rgba(255,255,255,.2),inset 0 -12px 20px rgba(3,5,18,.18),0 10px 0 rgba(5,5,20,.22),0 22px 30px rgba(4,2,20,.2);transform:rotateX(7deg);transform-style:preserve-3d;transition:transform .24s ease,box-shadow .24s ease,border-color .24s ease}.loop-step b{transform:translateZ(20px)}.loop-step span{color:#d2cde3;transform:translateZ(14px)}.loop-step:hover{transform:rotateX(0) translateY(-7px) scale(1.025);border-color:rgba(221,210,255,.68);box-shadow:inset 0 1px rgba(255,255,255,.28),0 16px 0 rgba(5,5,20,.2),0 31px 36px rgba(4,2,20,.3)}
@media(max-width:1080px){.nav-quick-actions{display:none}}
@media(prefers-reduced-motion:reduce){.loop-step{transition:none}.loop-step:hover{transform:none}}

/* Winter Theme Base Styling */
html[data-theme="winter"] { background: #081222; }
html[data-theme="winter"] body {
  color: #f0f7ff;
  background: radial-gradient(circle at 75% 10%, rgba(56, 189, 248, 0.25), transparent 32%),
              radial-gradient(circle at 20% 40%, rgba(14, 165, 233, 0.15), transparent 35%),
              linear-gradient(180deg, #0e1d33 0%, #081222 52%, #040914 100%);
}
html[data-theme="winter"] .brand small,
html[data-theme="winter"] .intro,
html[data-theme="winter"] .world p,
html[data-theme="winter"] .identity p { color: #bae6fd; }
html[data-theme="winter"] .login-btn,
html[data-theme="winter"] .ghost,
html[data-theme="winter"] .theme-toggle {
  border-color: rgba(186, 230, 253, 0.28);
  background: rgba(14, 45, 80, 0.52);
}
html[data-theme="winter"] .core {
  background: radial-gradient(circle at 40% 35%, #f0f9ff, #38bdf8 58%, #0284c7);
  box-shadow: 0 0 0 12px rgba(56, 189, 248, 0.12), 0 0 52px rgba(56, 189, 248, 0.55), inset 0 0 35px rgba(224, 242, 254, 0.55);
}
html[data-theme="winter"] .planet {
  background: rgba(12, 35, 65, 0.92);
  border-color: rgba(186, 230, 253, 0.35);
}
html[data-theme="winter"] .world:before {
  background: linear-gradient(90deg, rgba(8, 25, 48, 0.95), rgba(14, 42, 75, 0.72) 42%, rgba(56, 189, 248, 0.12) 78%, rgba(8, 25, 48, 0.68));
}
html[data-theme="winter"] .app {
  background: rgba(12, 35, 65, 0.78);
  border-color: rgba(186, 230, 253, 0.18);
}
html[data-theme="winter"] .footer {
  border-color: rgba(186, 230, 253, 0.14);
  color: #93c5fd;
}
html[data-theme="winter"] .footer h4 { color: #e0f2fe; }

/* Animated Homepage Backgrounds for All 7 Themes */
.theme-animated-bg {
  position: fixed;
  inset: 0;
  pointer-events: none;
  overflow: hidden;
  z-index: 0;
  user-select: none;
}
.theme-bg-particle {
  position: absolute;
  pointer-events: none;
  will-change: transform, opacity;
}

/* 1. Fall Theme: Falling Leaves */
html[data-theme="fall"] .bg-particle-fall {
  font-size: clamp(16px, 2.2vw, 30px);
  animation: fall-leaf-anim var(--dur, 10s) ease-in-out infinite var(--delay, 0s);
  filter: drop-shadow(0 2px 6px rgba(180, 80, 20, 0.45));
}
@keyframes fall-leaf-anim {
  0% { transform: translateY(-10vh) rotate(0deg) translateX(0); opacity: 0; }
  12% { opacity: 0.85; }
  88% { opacity: 0.85; }
  100% { transform: translateY(108vh) rotate(420deg) translateX(90px); opacity: 0; }
}

/* 2. Winter Theme: Snowfall */
html[data-theme="winter"] .bg-particle-winter {
  font-size: clamp(14px, 1.9vw, 26px);
  color: #e0f2fe;
  animation: winter-snow-anim var(--dur, 8s) linear infinite var(--delay, 0s);
  filter: drop-shadow(0 0 8px rgba(186, 230, 253, 0.7));
}
@keyframes winter-snow-anim {
  0% { transform: translateY(-8vh) translateX(0) scale(0.7); opacity: 0; }
  15% { opacity: 0.9; }
  85% { opacity: 0.9; }
  100% { transform: translateY(108vh) translateX(-40px) scale(1.1); opacity: 0; }
}

/* 3. Forest Theme: Swaying Pine Trees & Spores */
html[data-theme="forest"] .bg-particle-forest-tree {
  bottom: -4px;
  font-size: clamp(42px, 6.5vw, 82px);
  transform-origin: bottom center;
  animation: forest-tree-sway-anim var(--dur, 6s) ease-in-out infinite var(--delay, 0s);
  filter: drop-shadow(0 0 14px rgba(34, 197, 94, 0.3));
  opacity: 0.88;
}
html[data-theme="forest"] .bg-particle-forest-spore {
  font-size: clamp(12px, 1.5vw, 20px);
  animation: forest-spore-anim var(--dur, 9s) ease-in-out infinite var(--delay, 0s);
  filter: drop-shadow(0 0 10px rgba(74, 222, 128, 0.65));
}
@keyframes forest-tree-sway-anim {
  0%, 100% { transform: rotate(0deg) skewX(0deg); }
  50% { transform: rotate(4deg) skewX(1.8deg); }
}
@keyframes forest-spore-anim {
  0% { transform: translateY(105vh) translateX(0) scale(0.5); opacity: 0; }
  20% { opacity: 0.85; }
  80% { opacity: 0.85; }
  100% { transform: translateY(-10vh) translateX(55px) scale(1.2); opacity: 0; }
}

/* 4. Ocean Theme: Rising Bubbles */
html[data-theme="ocean"] .bg-particle-ocean {
  font-size: clamp(14px, 2vw, 28px);
  animation: ocean-bubble-anim var(--dur, 7s) ease-in-out infinite var(--delay, 0s);
  filter: drop-shadow(0 0 10px rgba(56, 189, 248, 0.65));
}
@keyframes ocean-bubble-anim {
  0% { transform: translateY(105vh) translateX(0) scale(0.5); opacity: 0; }
  15% { opacity: 0.85; }
  85% { opacity: 0.85; }
  100% { transform: translateY(-10vh) translateX(-38px) scale(1.25); opacity: 0; }
}

/* 5. Sunset Theme: Floating Embers */
html[data-theme="sunset"] .bg-particle-sunset {
  font-size: clamp(12px, 1.6vw, 22px);
  animation: sunset-ember-anim var(--dur, 8s) ease-in-out infinite var(--delay, 0s);
  filter: drop-shadow(0 0 12px rgba(251, 146, 60, 0.85));
}
@keyframes sunset-ember-anim {
  0% { transform: translateY(105vh) translateX(0) scale(0.6); opacity: 0; }
  20% { opacity: 0.9; }
  80% { opacity: 0.9; }
  100% { transform: translateY(-10vh) translateX(-45px) scale(1.3); opacity: 0; }
}

/* 6. Dark Theme: Twinkling Stars */
html[data-theme="dark"] .bg-particle-dark {
  font-size: clamp(12px, 1.8vw, 24px);
  animation: dark-star-anim var(--dur, 4s) ease-in-out infinite var(--delay, 0s);
  filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.85));
}
@keyframes dark-star-anim {
  0%, 100% { transform: scale(0.7); opacity: 0.2; }
  50% { transform: scale(1.35); opacity: 1; filter: drop-shadow(0 0 12px rgba(168, 85, 247, 0.9)); }
}

/* 7. Light Theme: Floating Clouds */
html[data-theme="light"] .bg-particle-light {
  font-size: clamp(28px, 4vw, 55px);
  animation: light-cloud-anim var(--dur, 22s) linear infinite var(--delay, 0s);
  filter: drop-shadow(0 4px 14px rgba(100, 116, 139, 0.15));
  opacity: 0.75;
}
@keyframes light-cloud-anim {
  0% { transform: translateX(-25vw); opacity: 0; }
  10% { opacity: 0.75; }
  90% { opacity: 0.75; }
  100% { transform: translateX(115vw); opacity: 0; }
}

@media (prefers-reduced-motion: reduce) {
  .theme-animated-bg { display: none !important; }
}
</style>
</head>
<body class="home-page">
<div id="theme-animated-bg" class="theme-animated-bg" aria-hidden="true"></div>
<header class="top wrap site-header">
    <a class="brand" href="./"><b class="brand-atom" aria-hidden="true"><img src="/assets/images/bos-logo-mark.svg?v=20261102-orbit-2" alt="" width="34" height="34"></b>BEYOND <span>IMAGINATION</span><small>TECHNOLOGY · BIT</small></a>
    <nav class="nav" aria-label="Primary navigation">
          <!-- 1. Academy -->
          <div class="nav-dropdown align-left">
            <a href="/academy/" class="nav-trigger" aria-haspopup="true">Academy <span class="nav-arrow" aria-hidden="true">▾</span></a>
            <div class="nav-dropdown-menu" role="menu">
              <a href="/academy/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🎓</span><span class="nav-item-text"><strong>Beyond Academy</strong><small>Overview & accredited pathways</small></span></a>
              <a href="/academy/verify.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">📜</span><span class="nav-item-text"><strong>Verify Certificate</strong><small>Validate cryptographic credentials</small></span></a>
              <a href="/academy/dashboard.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">📊</span><span class="nav-item-text"><strong>Learner Dashboard</strong><small>Enrolled tracks, courses & badges</small></span></a>
              <a href="/beyond-math/academy.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">📐</span><span class="nav-item-text"><strong>Beyond Math Academy</strong><small>Calculus, Linear Algebra & MPT</small></span></a>
              <a href="/coding-school/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">💻</span><span class="nav-item-text"><strong>Beyond Coding School</strong><small>Web, Rust, game engines & AI</small></span></a>
              <a href="/beyond-french/academy.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🇫🇷</span><span class="nav-item-text"><strong>Beyond French Academy</strong><small>Audio lessons & 4-language guides</small></span></a>
              <a href="/beyond-space/academy.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🌌</span><span class="nav-item-text"><strong>Beyond Space Academy</strong><small>50 astronomy modules & missions</small></span></a>
              <a href="/beyond-ancient/academy.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🏛️</span><span class="nav-item-text"><strong>Beyond Ancient Academy</strong><small>Archaeology, Nile & antiquity</small></span></a>
              <a href="/dailybreath/academy.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">📖</span><span class="nav-item-text"><strong>DailyBreath Scripture Academy</strong><small>Tanakh, Bible & Quran tracks</small></span></a>
            </div>
          </div>

          <!-- 2. TV -->
          <div class="nav-dropdown align-left">
            <a href="/beyond-tv/" class="nav-trigger" aria-haspopup="true">TV <span class="nav-arrow" aria-hidden="true">▾</span></a>
            <div class="nav-dropdown-menu" role="menu">
              <a href="/beyond-tv/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">📺</span><span class="nav-item-text"><strong>Beyond TV Home</strong><small>Continuous stream & program guide</small></span></a>
              <a href="/beyond-tv/live-tv.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🔴</span><span class="nav-item-text"><strong>Live TV Channels</strong><small>Streaming channels & live feeds</small></span></a>
              <a href="/beyond-tv/browse.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🎬</span><span class="nav-item-text"><strong>Browse Shows & Originals</strong><small>Documentaries, series & films</small></span></a>
              <a href="/beyond-tv/movie-player.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🍿</span><span class="nav-item-text"><strong>Movie Player</strong><small>Cinema stream & on-demand</small></span></a>
            </div>
          </div>

          <!-- 3. Games -->
          <div class="nav-dropdown">
            <a href="/beyond-games/" class="nav-trigger" aria-haspopup="true">Games <span class="nav-arrow" aria-hidden="true">▾</span></a>
            <div class="nav-dropdown-menu" role="menu">
              <a href="/beyond-games/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🕹️</span><span class="nav-item-text"><strong>All Games Catalogue</strong><small>Connected gaming universe</small></span></a>
              <a href="/beyond-games/bit-runner.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🏃</span><span class="nav-item-text"><strong>Bit Runner</strong><small>High-speed cyberpunk runner</small></span></a>
              <a href="/beyond-games/beyond-hoop.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🏀</span><span class="nav-item-text"><strong>Beyond Hoop</strong><small>Physics arcade basketball</small></span></a>
              <a href="/beyond-games/french-quest.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">⚔️</span><span class="nav-item-text"><strong>French Quest RPG</strong><small>Language adventure RPG</small></span></a>
              <a href="/beyond-games/zaks-kitchen-rush.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🍳</span><span class="nav-item-text"><strong>Zak's Kitchen Rush</strong><small>Fast-paced culinary management</small></span></a>
              <a href="/beyond-games/tattoo-master.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🖋️</span><span class="nav-item-text"><strong>Tattoo Master</strong><small>Precision creative studio</small></span></a>
            </div>
          </div>

          <!-- 4. VPS (Terracotta Pill) -->
          <div class="nav-dropdown">
            <a href="https://host.beyondimagination.co.technology/" class="nav-trigger" aria-haspopup="true">VPS <span class="nav-arrow" aria-hidden="true">▾</span></a>
            <div class="nav-dropdown-menu" role="menu">
              <a href="https://host.beyondimagination.co.technology/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">☁️</span><span class="nav-item-text"><strong>VPS Cloud Desktop</strong><small>1-Click BIT OS workstations</small></span></a>
              <a href="https://host.beyondimagination.co.technology/vpn.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🛡️</span><span class="nav-item-text"><strong>Beyond VPN (1-Click SaaS)</strong><small>In-browser surfer & mesh tunnel</small></span></a>
              <a href="https://host.beyondimagination.co.technology/#bot-agent" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">⚡</span><span class="nav-item-text"><strong>AI Agents</strong><small>Jaguar Automate tax setup</small></span></a>
            </div>
          </div>

          <!-- 5. AI -->
          <div class="nav-dropdown">
            <a href="/ai/" class="nav-trigger" aria-haspopup="true">AI <span class="nav-arrow" aria-hidden="true">▾</span></a>
            <div class="nav-dropdown-menu" role="menu">
              <a href="/ai/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">⚡</span><span class="nav-item-text"><strong>Jaguar AI Platform</strong><small>Runtime adapter & LLM engine</small></span></a>
              <a href="/ai/chat.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">💬</span><span class="nav-item-text"><strong>Jaguar Chat</strong><small>Multi-turn thinking models</small></span></a>
              <a href="/ai/code.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">💻</span><span class="nav-item-text"><strong>Jaguar Code Studio</strong><small>Interactive coding & tests</small></span></a>
              <a href="https://host.beyondimagination.co.technology/#bot-agent" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🤖</span><span class="nav-item-text"><strong>Buy a Bot Agent</strong><small>Jaguar Automate agent</small></span></a>
            </div>
          </div>

          <!-- 6. OS -->
          <div class="nav-dropdown">
            <a href="https://os.beyondimagination.co.technology/" class="nav-trigger" aria-haspopup="true">OS <span class="nav-arrow" aria-hidden="true">▾</span></a>
            <div class="nav-dropdown-menu" role="menu">
              <a href="https://os.beyondimagination.co.technology/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">💿</span><span class="nav-item-text"><strong>All OS Editions</strong><small>ISO downloads & system guide</small></span></a>
              <a href="https://os.beyondimagination.co.technology/#home" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🏠</span><span class="nav-item-text"><strong>Home Edition</strong><small>Familiar everyday personal desktop</small></span></a>
              <a href="https://os.beyondimagination.co.technology/#core" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">💻</span><span class="nav-item-text"><strong>Core Edition</strong><small>Lean foundation for VMs & systems</small></span></a>
              <a href="https://os.beyondimagination.co.technology/#creator" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🎨</span><span class="nav-item-text"><strong>Creator Edition</strong><small>Design, 3D, code, music & media</small></span></a>
              <a href="https://os.beyondimagination.co.technology/#academy" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🎓</span><span class="nav-item-text"><strong>Academy Edition</strong><small>Dedicated educational OS</small></span></a>
              <a href="https://os.beyondimagination.co.technology/#cyber" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🛡️</span><span class="nav-item-text"><strong>Cyber Edition</strong><small>Defensive security & audit tools</small></span></a>
              <a href="https://os.beyondimagination.co.technology/#gaming" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🎮</span><span class="nav-item-text"><strong>Gaming Edition</strong><small>Performance controller desktop</small></span></a>
              <a href="https://os.beyondimagination.co.technology/#sentinel" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🏛️</span><span class="nav-item-text"><strong>Sentinel Edition</strong><small>Fleet policy & sovereign governance</small></span></a>
            </div>
          </div>

          <!-- 7. Market -->
          <div class="nav-dropdown align-right">
            <a href="/beyond-market/" class="nav-trigger" aria-haspopup="true">Market <span class="nav-arrow" aria-hidden="true">▾</span></a>
            <div class="nav-dropdown-menu" role="menu">
              <a href="/beyond-market/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🛍️</span><span class="nav-item-text"><strong>Marketplace Home</strong><small>Apps, extensions & tech gear</small></span></a>
              <a href="/beyond-tattoo/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">✒️</span><span class="nav-item-text"><strong>Beyond Tattoo</strong><small>AR camera, 125+ stencils & healing</small></span></a>
              <a href="https://design.beyondimagination.co.technology/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🎨</span><span class="nav-item-text"><strong>Beyond Design</strong><small>3D, Illustrator, stencils & fonts</small></span></a>
              <a href="/beyond-market/#wallpapers" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🎨</span><span class="nav-item-text"><strong>Digital Art & Wallpapers</strong><small>Ultra-HD 4K wallpaper gallery</small></span></a>
              <a href="/beyond-market/sell.php" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">💼</span><span class="nav-item-text"><strong>Creator Seller Portal</strong><small>Publish products & earn BIT$</small></span></a>
            </div>
          </div>

          <!-- 8. What's New (Direct link, no dropdown) -->
          <a href="/release-notes.php">What’s New</a>

    </nav>
    <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-controls="mobileNavigation" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
</header>
<div class="mobile-drawer-backdrop" aria-hidden="true"></div>
<aside class="mobile-drawer" id="mobileNavigation" aria-label="Mobile navigation" aria-hidden="true">
    <div class="mobile-drawer-head"><strong>BEYOND IMAGINATION</strong><button class="drawer-close" type="button" aria-label="Close navigation menu">×</button></div>
    <nav aria-label="Primary navigation">
      <a href="/academy/">Academy</a>
      <a href="/academy/verify.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">📜 Verify Certificate</a>
      <a href="/beyond-math/academy.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">📐 Beyond Math Academy</a>
      <a href="/coding-school/" style="padding-left:26px;font-size:13.5px;opacity:0.9;">💻 Beyond Coding School</a>
      <a href="/beyond-french/academy.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🇫🇷 Beyond French Academy</a>
      <a href="/beyond-space/academy.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🌌 Beyond Space Academy</a>
      <a href="/beyond-ancient/academy.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🏛️ Beyond Ancient Academy</a>
      <a href="/dailybreath/academy.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">📖 DailyBreath Scripture Academy</a>

      <a href="/beyond-tv/">TV</a>
      <a href="/beyond-tv/live-tv.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🔴 Live TV Channels</a>
      <a href="/beyond-tv/browse.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🎬 Browse Shows</a>

      <a href="/beyond-games/">Games</a>
      <a href="/beyond-games/bit-runner.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🏃 Bit Runner</a>
      <a href="/beyond-games/beyond-hoop.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🏀 Beyond Hoop</a>
      <a href="/beyond-games/french-quest.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">⚔️ French Quest RPG</a>

      <a href="https://host.beyondimagination.co.technology/" style="background:linear-gradient(135deg,#c05621,#9c4215);color:#fff;border:0;">VPS Cloud Desktop ▾</a>
      <a href="https://host.beyondimagination.co.technology/#vpn" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🛡️ Beyond VPN</a>
      <a href="https://host.beyondimagination.co.technology/#bot-agent" style="padding-left:26px;font-size:13.5px;opacity:0.9;">⚡ AI Agents (Jaguar)</a>

      <a href="/ai/">AI Platform</a>
      <a href="/ai/chat.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">💬 Jaguar Chat</a>
      <a href="/ai/code.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">💻 Jaguar Code Studio</a>

      <a href="https://os.beyondimagination.co.technology/">BIT OS</a>
      <a href="https://os.beyondimagination.co.technology/#home" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🏠 Home Edition</a>
      <a href="https://os.beyondimagination.co.technology/#creator" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🎨 Creator Edition</a>
      <a href="https://os.beyondimagination.co.technology/#gaming" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🎮 Gaming Edition</a>

      <a href="/beyond-tattoo/">Beyond Tattoo</a>
      <a href="/beyond-tattoo/stencils.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">📐 125+ Stencils</a>
      <a href="/beyond-tattoo/ar-preview.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">📷 AR Camera</a>
      <a href="https://design.beyondimagination.co.technology/" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🎨 Beyond Design Portfolio</a>

      <a href="/beyond-market/">Market</a>
      <a href="/beyond-market/#wallpapers" style="padding-left:26px;font-size:13.5px;opacity:0.9;">🎨 Digital Wallpapers</a>
      <a href="/beyond-market/sell.php" style="padding-left:26px;font-size:13.5px;opacity:0.9;">💼 Creator Seller Portal</a>

      <a href="/release-notes.php">What’s New</a>
    </nav>
    <a class="primary" href="/beyond-apps/">Open Beyond Apps</a>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:12px;">
      <label class="mobile-currency" style="margin:0;">Display currency <span class="currency-picker"><span aria-hidden="true">BIT$</span><select id="mobileCurrency" aria-label="Display currency"><option value="BITS">BIT$</option><option value="USD">USD</option><option value="CAD">CAD</option></select></span></label>
    </div>
</aside>
<main>
<section class="hero wrap">
    <div>
        <span class="hero-kicker">Connected apps · BIT OS in development</span>
        <h1><span class="h">Health.</span><span class="e">Education.</span><span class="f">Wallet.</span><span class="x">Entertainment.</span><span class="s">Protection.</span></h1>
        <p class="tagline">Live. Learn. Earn. Explore. Protect.</p>
        <p class="intro">Useful apps for wellness, learning, creator commerce, entertainment and digital protection—connected through Beyond ID. BIT OS is the planned operating-environment layer for home, learning, creating and organizational work.</p>
        <div class="hero-actions">
            <div class="hero-action-buttons">
                <a class="primary" href="https://host.beyondimagination.co.technology/">Open Desktop &nbsp;→</a>
                <a class="ghost" href="/beyond-tv/">Watch TV ▶</a>
            </div>
        </div>
        <div class="benefits"><span><b>∞</b> Every possibility, connected</span></div>
    </div>
    <div class="orbit" aria-label="Health, education, wallet, entertainment and protection orbit Beyond Imagination Technology">
        <svg class="ecosystem-svg" viewBox="0 0 720 610" role="img" aria-labelledby="ecosystemTitle ecosystemDesc">
            <title id="ecosystemTitle">The Beyond Imagination Technology connected ecosystem</title>
            <desc id="ecosystemDesc">Health, education, wallet, entertainment and protection connect in one ecosystem.</desc>
            <defs>
                <radialGradient id="gatewaySurface" cx="38%" cy="30%" r="76%">
                    <stop offset="0" stop-color="#342466"/><stop offset=".58" stop-color="#0b0b1d"/><stop offset="1" stop-color="#050713"/>
                </radialGradient>
                <radialGradient id="gatewaySurfaceFall" cx="38%" cy="30%" r="76%">
                    <stop offset="0" stop-color="#8f4926"/><stop offset=".58" stop-color="#351b13"/><stop offset="1" stop-color="#160d09"/>
                </radialGradient>
                <!-- Center Hero Atom Gradients for All 7 Themes -->
                <linearGradient id="atomStroke" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#4f8cff"/><stop offset=".5" stop-color="#8d58ff"/><stop offset="1" stop-color="#4ee097"/>
                </linearGradient>
                <linearGradient id="atomStrokeFall" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ffd166"/><stop offset=".52" stop-color="#e97824"/><stop offset="1" stop-color="#b94e35"/>
                </linearGradient>
                <linearGradient id="atomStrokeWinter" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#e0f2fe"/><stop offset=".48" stop-color="#38bdf8"/><stop offset="1" stop-color="#0284c7"/>
                </linearGradient>
                <linearGradient id="atomStrokeForest" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#86efac"/><stop offset=".5" stop-color="#22c55e"/><stop offset="1" stop-color="#e3b764"/>
                </linearGradient>
                <linearGradient id="atomStrokeOcean" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#7be7d0"/><stop offset=".5" stop-color="#23b5d3"/><stop offset="1" stop-color="#0284c7"/>
                </linearGradient>
                <linearGradient id="atomStrokeSunset" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#fde047"/><stop offset=".5" stop-color="#fb7185"/><stop offset="1" stop-color="#f43f5e"/>
                </linearGradient>
                <linearGradient id="atomStrokeDark" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#c084fc"/><stop offset=".5" stop-color="#818cf8"/><stop offset="1" stop-color="#f472b6"/>
                </linearGradient>
                <linearGradient id="atomStrokeLight" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#4f46e5"/><stop offset=".5" stop-color="#7c3aed"/><stop offset="1" stop-color="#db2777"/>
                </linearGradient>
                <filter id="gatewayGlow" x="-80%" y="-80%" width="260%" height="260%">
                    <feGaussianBlur stdDeviation="13" result="blur"/><feFlood flood-color="#7657ff" flood-opacity=".78"/><feComposite in2="blur" operator="in"/><feMerge><feMergeNode/><feMergeNode in="SourceGraphic"/></feMerge>
                </filter>
                <filter id="particleGlow" x="-300%" y="-300%" width="700%" height="700%"><feGaussianBlur stdDeviation="4" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
                <path id="orbitA" d="M86 304 C92 126 628 110 638 304 C648 496 99 487 86 304Z"/>
                <path id="orbitB" d="M151 128 C324 56 594 179 566 345 C541 500 252 573 121 416 C18 292 42 174 151 128Z"/>
                <path id="orbitC" d="M122 418 C58 273 237 109 430 122 C608 134 681 309 564 435 C451 558 188 567 122 418Z"/>
                <path id="orbitD" d="M105 228 C214 76 518 70 625 226 C729 378 557 548 357 544 C160 541 3 374 105 228Z"/>
                <path id="heroAtomTrack" d="M -72,0 a 72,31 0 1,0 144,0 a 72,31 0 1,0 -144,0 Z"/>
            </defs>
            <g class="svg-ambient" aria-hidden="true">
                <circle cx="360" cy="306" r="150" fill="#775cff" opacity=".08"/>
                <circle cx="360" cy="306" r="112" fill="#4b8cff" opacity=".06"/>
            </g>
            <g class="svg-orbits" fill="none" aria-hidden="true">
                <use href="#orbitA" stroke="#5792ff" stroke-opacity=".36"/>
                <use href="#orbitB" stroke="#ffbd49" stroke-opacity=".27"/>
                <use href="#orbitC" stroke="#54df83" stroke-opacity=".26"/>
                <use href="#orbitD" stroke="#f2469d" stroke-opacity=".30"/>
            </g>
            <g class="svg-particles" aria-hidden="true">
                <g class="svg-orbit-track track-1"><circle cx="100" cy="304" r="8" fill="#70a7ff" opacity=".9" filter="url(#particleGlow)"/><circle cx="100" cy="304" r="3.5" fill="#fff"/></g>
                <g class="svg-orbit-track track-2"><circle cx="566" cy="240" r="7.5" fill="#ffd16b" opacity=".9" filter="url(#particleGlow)"/><circle cx="566" cy="240" r="3" fill="#fff"/></g>
                <g class="svg-orbit-track track-3"><circle cx="180" cy="220" r="8" fill="#70e99a" opacity=".9" filter="url(#particleGlow)"/><circle cx="180" cy="220" r="3.5" fill="#fff"/></g>
                <g class="svg-orbit-track track-4"><circle cx="540" cy="390" r="8" fill="#ff6fba" opacity=".9" filter="url(#particleGlow)"/><circle cx="540" cy="390" r="3.5" fill="#fff"/></g>
            </g>
            <g class="svg-connections" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M313 267 C255 215 185 180 122 152" stroke="#51db78" stroke-opacity=".32"/>
                <path d="M407 267 C460 215 510 165 554 128" stroke="#ffbf32" stroke-opacity=".30"/>
                <path d="M335 372 C285 415 225 455 173 488" stroke="#448cff" stroke-opacity=".34"/>
                <path d="M389 370 C410 420 440 465 461 506" stroke="#f2469d" stroke-opacity=".34"/>
                <path d="M414 306 C490 310 565 320 648 329" stroke="#a78bfa" stroke-opacity=".38"/>
            </g>
            <g class="svg-gateway" transform="translate(360 306)" filter="url(#gatewayGlow)">
                <g class="svg-atom" fill="none" stroke="url(#atomStroke)" stroke-width="8" stroke-linecap="round">
                    <ellipse rx="72" ry="31" transform="rotate(0)"/>
                    <ellipse rx="72" ry="31" transform="rotate(60)"/>
                    <ellipse rx="72" ry="31" transform="rotate(120)"/>
                </g>
                <g class="svg-atom-particles" aria-hidden="true">
                    <g>
                        <circle r="7.5" fill="#93c5fd" opacity=".95" filter="url(#particleGlow)"/>
                        <circle r="3.5" fill="#ffffff"/>
                        <animateMotion dur="5.5s" repeatCount="indefinite">
                            <mpath href="#heroAtomTrack"/>
                        </animateMotion>
                    </g>
                    <g transform="rotate(60)">
                        <circle r="7.5" fill="#f472b6" opacity=".95" filter="url(#particleGlow)"/>
                        <circle r="3.5" fill="#ffffff"/>
                        <animateMotion dur="7s" begin="-2.3s" repeatCount="indefinite">
                            <mpath href="#heroAtomTrack"/>
                        </animateMotion>
                    </g>
                    <g transform="rotate(120)">
                        <circle r="7.5" fill="#fef08a" opacity=".95" filter="url(#particleGlow)"/>
                        <circle r="3.5" fill="#ffffff"/>
                        <animateMotion dur="6.2s" begin="-4.1s" repeatCount="indefinite">
                            <mpath href="#heroAtomTrack"/>
                        </animateMotion>
                    </g>
                </g>
                <g class="svg-nucleus" transform="scale(.7)">
                    <path d="M0-25A17 17 0 0 0-9.5 6L-17 32H17L9.5 6A17 17 0 0 0 0-25Z" fill="none" stroke="#d7d1ff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" style="filter:drop-shadow(0 0 7px rgba(181,172,255,.46))"/>
                </g>
                <circle class="svg-sheen" cx="-22" cy="-36" r="10" fill="#fff" opacity=".18"/>
            </g>
        </svg>
        <a class="planet ph" href="beyond-apps/#featured"><span><i>♥</i>HEALTH</span></a>
        <a class="planet pe" href="beyond-apps/#learn"><span><i>🏫</i>EDUCATION</span></a>
            <a class="planet pf" href="beyond-id/dashboard/wallet.php"><span><i>👛</i>WALLET</span></a>
        <a class="planet px" href="beyond-tv/"><span class="label"><i>▶</i>ENTERTAIN<br>MENT</span></a>
        <a class="planet ps" href="beyond-id/" aria-label="Protection: Beyond ID"><span><i>♢</i>PROTECTION</span></a>
    </div>
</section>
<?php
$classicSchedule = beyond_classic_schedule_state();
$classicCurrent = $classicSchedule['current'];
$classicNext = $classicSchedule['next'];
$cartoonSchedule = beyond_cartoons_schedule_state();
$cartoonCurrent = $cartoonSchedule['current'];
$cartoonNext = $cartoonSchedule['next'];
$homeLiveCatalogue = json_decode((string)@file_get_contents(__DIR__ . '/beyond-tv/data/channels.json'), true) ?: [];
$homeLiveFeatured = json_decode((string)@file_get_contents(__DIR__ . '/beyond-tv/data/featured-channels.json'), true) ?: [];
$homeLiveChannels = beyond_tv_public_channels($homeLiveCatalogue, $homeLiveFeatured);
$homeLiveControls = [
    // Playback details belong here; button names always come from channels.json.
    // That makes a lineup rename visible on the homepage without a second edit.
    'beyond-after-dark' => ['theme'=>'after-dark','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=beyond-after-dark','embed'=>'/beyond-tv/embed-player.php?slug=beyond-after-dark','icon'=>'moon-star','now'=>'Loading the live program...','next'=>'Live schedule connecting'],
    'beyond-cartoons' => ['theme'=>'cartoons','endpoint'=>'/beyond-tv/api/beyond-cartoons-live.php','icon'=>'tv'],
    'yugioh-tv' => ['theme'=>'anime','endpoint'=>'/beyond-tv/api/anime-live.php','icon'=>'zap'],
    'classic-cinema' => ['theme'=>'cinema','endpoint'=>'/beyond-tv/api/movies-live.php','embed'=>'/beyond-tv/movie-player.php','icon'=>'clapperboard','now'=>'Loading the live feature...','next'=>'Next movie loading','sync'=>'7200000'],
    'beyond-comedy' => ['theme'=>'comedy','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=beyond-comedy','embed'=>'/beyond-tv/embed-player.php?slug=beyond-comedy','icon'=>'laugh','now'=>'Loading the live program...','next'=>'Live schedule connecting'],
    'beyond-family' => ['theme'=>'family','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=beyond-family','embed'=>'/beyond-tv/embed-player.php?slug=beyond-family','icon'=>'sparkles','now'=>'Loading the live program...','next'=>'Live schedule connecting'],
    'bubble-guppies' => ['theme'=>'preschool','endpoint'=>'/beyond-tv/api/bluey-live.php','icon'=>'paw-print','now'=>'Loading the preschool schedule...','next'=>'Next preschool program loading'],
    'preschool-francais' => ['theme'=>'preschool-fr','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=preschool-francais','embed'=>'/beyond-tv/embed-player.php?slug=preschool-francais','icon'=>'languages','now'=>'Caillou en francais','next'=>'Histoires educatives en francais'],
    'space-tv' => ['theme'=>'space','endpoint'=>'/beyond-tv/api/space-live.php','icon'=>'satellite','now'=>'NASA space programming','next'=>'See the daily schedule'],
    'beyond-health' => ['theme'=>'health','endpoint'=>'/beyond-tv/api/schedule-live.php?slug=beyond-health','icon'=>'heart-pulse'],
    'mrbeast-tv' => ['theme'=>'daily-breath','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=mrbeast-tv','icon'=>'leaf'],
    'daily-breath-torah' => ['theme'=>'daily-breath','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=daily-breath-torah','icon'=>'book-open'],
    'daily-breath-quran' => ['theme'=>'daily-breath','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=daily-breath-quran','icon'=>'book-open'],
    'redbull-tv' => ['theme'=>'tattoo','endpoint'=>'/beyond-tv/api/schedule-live.php?slug=redbull-tv','icon'=>'pen-tool'],
    'beyond-mystery' => ['theme'=>'technology','endpoint'=>'/beyond-tv/api/schedule-live.php?slug=beyond-mystery','icon'=>'cpu'],
    'beyond-french' => ['theme'=>'french','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=beyond-french','icon'=>'languages','now'=>'Français du Jour · Daily French of the Day','next'=>'Pronunciation Lab & Francophone Culture'],
    'global-news' => ['theme'=>'news','endpoint'=>'/beyond-tv/api/schedule-live.php?slug=global-news','embed'=>'https://www.youtube-nocookie.com/embed/live_stream?channel=UChLtXXpo4Ge1ReTEboVvTDg&autoplay=1&mute=1&playsinline=1','icon'=>'newspaper','now'=>'Global News Morning · Live & Rotating Coverage','next'=>'Global National & Regional Broadcasts'],
];
$homeChannelIcons = [
    'newspaper' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>',
    'moon-star' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9"/><path d="M20 3v4"/><path d="M22 5h-4"/></svg>',
    'tv' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="15" x="2" y="7" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/></svg>',
    'zap' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/></svg>',
    'clapperboard' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.2 6 3 11l-.9-2.4c-.3-1.1.3-2.2 1.3-2.5l13.5-4c1.1-.3 2.2.3 2.5 1.3Z"/><path d="m6.2 5.3 3.1 3.9"/><path d="m12.4 3.4 3.1 4"/><path d="M3 11h18v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg>',
    'laugh' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M18 13a6 6 0 0 1-6 5 6 6 0 0 1-6-5h12Z"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg>',
    'sparkles' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/></svg>',
    'paw-print' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/></svg>',
    'languages' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/></svg>',
    'satellite' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 7 9 3 5 7l4 4"/><path d="m17 11 4 4-4 4-4-4"/><path d="m8 12 4 4 6-6-4-4Z"/><path d="m16 8 3-3"/><path d="M9 21a6 6 0 0 0-6-6"/></svg>',
    'heart-pulse' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/><path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/></svg>',
    'leaf' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>',
    'book-open' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/></svg>',
    'pen-tool' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.707 21.293a1 1 0 0 1-1.414 0l-1.586-1.586a1 1 0 0 1 0-1.414l5.586-5.586a1 1 0 0 1 1.414 0l1.586 1.586a1 1 0 0 1 0 1.414z"/><path d="m18 13-1.375-6.874a1 1 0 0 0-.746-.776L3.235 2.028a1 1 0 0 0-1.207 1.207L5.35 15.879a1 1 0 0 0 .776.746L13 18"/><path d="m2.3 2.3 7.286 7.286"/><circle cx="11" cy="11" r="2"/></svg>',
    'cpu' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/></svg>',
];

?>

<section class="home-live-stage" data-channel-theme="after-dark" data-sync-owner="page" data-tv-version="<?=htmlspecialchars($homeTvVersion)?>" data-tv-build="<?=$homeTvBuild?>" aria-labelledby="homeLiveHeading">
  <div class="home-live-stage__background" aria-hidden="true"></div>
  <div class="home-live-stage__inner">
    <header class="home-live-stage__top">
      <div>
        <span class="home-live-kicker" id="homeLiveKicker"><i></i> Beyond TV <?=htmlspecialchars($homeTvVersion)?> Demo · Channel 1 live</span>
        <h2 id="homeLiveHeading">Beyond After Dark is playing now.</h2>
        <p id="homeLiveDescription"><strong>🌙 Connecting to the live program…</strong> · Synchronized premium channel preview · Vancouver time</p>
      </div>
      <div class="home-live-actions">
        <a class="home-live-button secondary" href="/beyond-tv/#guide">TV Guide</a>
        <a class="home-live-button" href="/beyond-tv/channel.php?slug=beyond-after-dark" id="homeLiveOpen">Watch full channel →</a>
      </div>
    </header>

    <div class="home-live-player">
      <iframe id="homeBeyondTvPlayer" src="/beyond-tv/embed-player.php?slug=beyond-after-dark" title="Beyond After Dark live on Beyond TV" allow="autoplay; fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen loading="lazy"></iframe>
      <img id="homeBeyondTvImage" style="display:none;width:100%;height:100%;object-fit:cover;" alt="Daily Breath TV artwork">
      <div id="homeBeyondTvFallbackSlate" class="home-fallback-slate" hidden aria-live="polite">
        <div class="fallback-slate-card">
          <span class="fallback-badge" id="fallbackBadge">Verse of the Day</span>
          <h3 class="fallback-reference" id="fallbackReference">Proverbs 18:10</h3>
          <blockquote class="fallback-verse" id="fallbackVerse">“The LORD’s name is a strong tower: the righteous run to him, and are safe.”</blockquote>
          <div class="fallback-divider" aria-hidden="true"></div>
          <h4 class="fallback-devotional-title" id="fallbackDevotionalTitle">A Strong Tower</h4>
          <p class="fallback-devotional-text" id="fallbackDevotionalText">A tower does not make the storm imaginary. It offers shelter while the storm is real. Faith can be like that: not denial, but a trusted place to bring fear, grief, and uncertainty.</p>
          <div class="fallback-source" id="fallbackSource">Daily Breath TV · Original broadcast fallback</div>
        </div>
      </div>
      <video id="homeBeyondTvVideo" controls autoplay muted playsinline preload="metadata" hidden></video>
      <div id="homeLivePlayerStatus" role="status" hidden style="position:absolute;inset:0;display:grid;place-items:center;padding:24px;text-align:center;background:#090b16;color:#fff;font-weight:700">Connecting to the live program…</div>
    </div>

    <div class="home-live-meta">
      <div><span class="live-dot"></span><b id="homeLiveChannelName">Beyond After Dark</b><span id="homeLiveNow">Loading live schedule…</span></div>
      <span class="home-live-clock">Live schedule · America/Vancouver</span>
    </div>

    <div class="home-live-switch" role="group" aria-label="Choose a Beyond TV channel">
      <?php foreach ($homeLiveChannels as $homeLiveIndex => $homeLiveChannel):
        $homeLiveSlug = (string)($homeLiveChannel['slug'] ?? '');
        $homeLiveControl = $homeLiveControls[$homeLiveSlug] ?? [
            'theme' => $homeLiveSlug,
            'endpoint' => '/beyond-tv/api/schedule-live.php?slug=' . rawurlencode($homeLiveSlug),
            // Replace the current player even when a newly listed channel has
            // no active source yet; never leave the previous channel playing.
            'embed' => '/beyond-tv/embed-player.php?slug=' . rawurlencode($homeLiveSlug),
            'icon' => 'tv',
        ];
        $homeLiveLabel = (string)($homeLiveChannel['short_name'] ?? $homeLiveChannel['name'] ?? 'Channel');
        $homeIconSlug = (string)($homeLiveControl['icon'] ?? 'tv');
      ?>
      <button type="button"<?=$homeLiveIndex === 0 ? ' class="active"' : ''?> data-home-channel="<?=htmlspecialchars((string)$homeLiveControl['theme'])?>" data-channel-slug="<?=htmlspecialchars($homeLiveSlug)?>" data-channel-number="<?=htmlspecialchars((string)($homeLiveChannel['display_number'] ?? ($homeLiveIndex + 1)))?>" data-channel-name="<?=htmlspecialchars((string)($homeLiveChannel['name'] ?? 'Beyond TV'))?>" data-endpoint="<?=htmlspecialchars((string)$homeLiveControl['endpoint'])?>"<?php if (!empty($homeLiveControl['embed'])): ?> data-embed="<?=htmlspecialchars((string)$homeLiveControl['embed'])?>"<?php endif; ?><?php if (!empty($homeLiveControl['sync'])): ?> data-sync-ms="<?=htmlspecialchars((string)$homeLiveControl['sync'])?>"<?php endif; ?> data-now="<?=htmlspecialchars((string)($homeLiveControl['now'] ?? $homeLiveChannel['now'] ?? 'Loading the live program...'))?>" data-next="<?=htmlspecialchars((string)($homeLiveControl['next'] ?? $homeLiveChannel['up_next'] ?? 'Live schedule connecting'))?>" data-icon-name="<?=htmlspecialchars($homeIconSlug)?>" data-open="/beyond-tv/channel.php?slug=<?=urlencode($homeLiveSlug)?>"><span class="home-live-switch__icon" aria-hidden="true"><?=$homeChannelIcons[$homeIconSlug] ?? '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="20" height="15" x="2" y="7" rx="2"/></svg>'?></span><span class="home-live-switch__number"><?=str_pad((string)($homeLiveChannel['display_number'] ?? ($homeLiveIndex + 1)), 2, '0', STR_PAD_LEFT)?></span><span class="home-live-switch__label"><?=htmlspecialchars($homeLiveLabel)?></span></button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="home-featured-carousel" id="homeFeaturedCarousel" aria-label="Featured Beyond Ecosystem Highlights">
  <div class="featured-carousel-viewport">
    <div class="featured-carousel-track" id="featuredCarouselTrack">
      <!-- 1. Daily Breath -->
      <a class="featured-slide featured-slide-dailybreath" href="/dailybreath/">
        <div class="featured-slide__content">
          <div class="featured-slide__icon" aria-hidden="true">🌿</div>
          <div class="featured-slide__info">
            <div class="featured-slide__badges">
              <span class="featured-badge featured-badge-accent">Health &amp; Wellness</span>
              <span class="featured-badge">Android</span>
              <span class="featured-badge">iOS</span>
              <span class="featured-badge">Web</span>
            </div>
            <h3 class="featured-slide__title">Daily Breath · Available on Android, iOS &amp; Web</h3>
            <p class="featured-slide__desc">Faith-rooted wellness, multi-faith scripture reflections, guided breathing timers, and daily tranquility.</p>
          </div>
        </div>
        <div class="featured-slide__action">
          <span class="featured-slide-btn">Open Daily Breath &rarr;</span>
        </div>
      </a>

      <!-- 2. Beyond French -->
      <a class="featured-slide featured-slide-french" href="/beyond-french/">
        <div class="featured-slide__content">
          <div class="featured-slide__icon" aria-hidden="true">🇫🇷</div>
          <div class="featured-slide__info">
            <div class="featured-slide__badges">
              <span class="featured-badge featured-badge-accent">Language Academy</span>
              <span class="featured-badge">Android</span>
              <span class="featured-badge">Web</span>
            </div>
            <h3 class="featured-slide__title">Beyond French · Available on Android &amp; Web</h3>
            <p class="featured-slide__desc">Interactive pronunciation labs, cultural immersion audio, daily vocabulary exercises, and 24/7 TV streaming.</p>
          </div>
        </div>
        <div class="featured-slide__action">
          <span class="featured-slide-btn">Start Learning &rarr;</span>
        </div>
      </a>

      <!-- 3. Beyond Baby Names -->
      <a class="featured-slide featured-slide-babynames" href="/beyond-baby-names/">
        <div class="featured-slide__content">
          <div class="featured-slide__icon" aria-hidden="true">👶</div>
          <div class="featured-slide__info">
            <div class="featured-slide__badges">
              <span class="featured-badge featured-badge-accent">Coming Soon</span>
              <span class="featured-badge">Couple Mode</span>
              <span class="featured-badge">Global Origins</span>
            </div>
            <h3 class="featured-slide__title">Beyond Baby Names · Coming Soon</h3>
            <p class="featured-slide__desc">Discover thousands of meaningful names, origins, historical context, and real-time private partner shortlist matching.</p>
          </div>
        </div>
        <div class="featured-slide__action">
          <span class="featured-slide-btn">Preview Baby Names &rarr;</span>
        </div>
      </a>

      <!-- 4. Try Beyond OS -->
      <a class="featured-slide featured-slide-tryos" href="https://host.beyondimagination.co.technology/" target="_blank" rel="noopener noreferrer">
        <div class="featured-slide__content">
          <div class="featured-slide__icon" aria-hidden="true">⚡</div>
          <div class="featured-slide__info">
            <div class="featured-slide__badges">
              <span class="featured-badge featured-badge-accent">Cloud Desktop</span>
              <span class="featured-badge">1-Click Launch</span>
              <span class="featured-badge">Zero Install</span>
            </div>
            <h3 class="featured-slide__title">Try Beyond OS · Spatial Cloud Workstation</h3>
            <p class="featured-slide__desc">Full desktop multitasking in your web browser with Jaguar AI studio, integrated creator apps, and private cloud storage.</p>
          </div>
        </div>
        <div class="featured-slide__action">
          <span class="featured-slide-btn">Launch Cloud Desktop &nearr;</span>
        </div>
      </a>

      <!-- 5. Protect Yourself with Beyond VPN -->
      <a class="featured-slide featured-slide-vpn" href="https://host.beyondimagination.co.technology/" target="_blank" rel="noopener noreferrer">
        <div class="featured-slide__content">
          <div class="featured-slide__icon" aria-hidden="true">🛡️</div>
          <div class="featured-slide__info">
            <div class="featured-slide__badges">
              <span class="featured-badge featured-badge-accent">Cyber Defense</span>
              <span class="featured-badge">WireGuard Mesh</span>
              <span class="featured-badge">Zero Logs</span>
            </div>
            <h3 class="featured-slide__title">Protect Yourself with Beyond VPN</h3>
            <p class="featured-slide__desc">Hardware-accelerated military-grade encrypted mesh network, private decentralized DNS, and leak-proof digital shielding.</p>
          </div>
        </div>
        <div class="featured-slide__action">
          <span class="featured-slide-btn">Get Protected &rarr;</span>
        </div>
      </a>
      <!-- 6. Beyond Academy -->
      <a class="featured-slide featured-slide-academy" href="/academy/">
        <div class="featured-slide__content">
          <div class="featured-slide__icon" aria-hidden="true">🎓</div>
          <div class="featured-slide__info">
            <div class="featured-slide__badges">
              <span class="featured-badge featured-badge-accent">Verified Certification</span>
              <span class="featured-badge">STEM &amp; Code</span>
              <span class="featured-badge">Cryptographic Proof</span>
            </div>
            <h3 class="featured-slide__title">Beyond Academy · Knowledge Campus &amp; Skills</h3>
            <p class="featured-slide__desc">Earn verifiable Beyond ID cryptographic certificates in Essential Math, Web Development, and Personal Finance, across 6 dedicated subject campuses.</p>
          </div>
        </div>
        <div class="featured-slide__action">
          <span class="featured-slide-btn">Explore Academy &rarr;</span>
        </div>
      </a>
    </div>

    <!-- Navigation Chevrons -->
    <button type="button" class="featured-carousel-nav featured-carousel-prev" id="featuredCarouselPrev" aria-label="Previous slide">&#8249;</button>
    <button type="button" class="featured-carousel-nav featured-carousel-next" id="featuredCarouselNext" aria-label="Next slide">&#8250;</button>

    <!-- Pagination Dots -->
    <div class="featured-carousel-dots" id="featuredCarouselDots" role="tablist" aria-label="Featured slides">
      <button type="button" class="featured-dot active" data-index="0" role="tab" aria-selected="true" aria-label="Slide 1"></button>
      <button type="button" class="featured-dot" data-index="1" role="tab" aria-selected="false" aria-label="Slide 2"></button>
      <button type="button" class="featured-dot" data-index="2" role="tab" aria-selected="false" aria-label="Slide 3"></button>
      <button type="button" class="featured-dot" data-index="3" role="tab" aria-selected="false" aria-label="Slide 4"></button>
      <button type="button" class="featured-dot" data-index="4" role="tab" aria-selected="false" aria-label="Slide 5"></button>
      <button type="button" class="featured-dot" data-index="5" role="tab" aria-selected="false" aria-label="Slide 6"></button>
    </div>
  </div>
</section>

<section class="jaguar-banner home-jaguar wrap" id="jaguar" aria-labelledby="jaguar-title">
    <div class="jaguar-banner__top">
        <div><span class="platform-kicker">Jaguar Runtime</span><h2 id="jaguar-title">Fast AI runtime. Built for builders.</h2><p>Jaguar Runtime connects your applications and developer tools to local GPUs, Ollama, LM Studio, and cloud AI models with instant response times and zero friction.</p></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a class="ghost" href="/ai/">Explore AI Architecture →</a>
            <a class="primary" href="/ai/chat.php" style="min-height:46px;padding:0 18px;display:inline-flex;align-items:center;border-radius:12px;font-size:12px;font-weight:900;text-decoration:none;color:#fff;background:linear-gradient(100deg,#6857ff,#e946a0);box-shadow:0 10px 25px rgba(95,73,255,.3);">Open Jaguar Chat →</a>
        </div>
    </div>

    <div class="home-jaguar__console" role="region" aria-label="Jaguar Runtime prompt demo">
        <div class="home-jaguar__header">
            <h2 class="home-jaguar__heading"><i aria-hidden="true"></i>Jaguar Runtime</h2>
            <span class="home-jaguar__status" id="homeJaguarStatus">Runtime Ready · Local GPU (:8088)</span>
        </div>

        <div class="home-jaguar__toolbar">
            <div class="home-jaguar__modes" role="radiogroup" aria-label="Select Jaguar Runtime Mode">
                <button type="button" class="home-jaguar__mode-btn" data-mode="explain">Explain</button>
                <button type="button" class="home-jaguar__mode-btn active" data-mode="build">Build</button>
                <button type="button" class="home-jaguar__mode-btn" data-mode="code">Code</button>
            </div>
            <div class="home-jaguar__model">
                <span>Model: <strong id="homeJaguarModelLabel">Llama 3.1 8B · Jaguar LoRA</strong></span>
                <details>
                    <summary>Change Model</summary>
                    <select id="homeJaguarModel" aria-label="Select Target Model">
                        <option value="Llama 3.1 8B · Jaguar LoRA (Local :8088)" selected>Llama 3.1 8B · Jaguar LoRA (Local :8088)</option>
                        <option value="Qwen 2.5 Coder 7B (Ollama / Local)">Qwen 2.5 Coder 7B (Ollama / Local)</option>
                        <option value="DeepSeek Coder V2 (OpenAI-compatible)">DeepSeek Coder V2 (OpenAI-compatible)</option>
                        <option value="Gemma 2 9B (Google / Local)">Gemma 2 9B (Google / Local)</option>
                        <option value="Beyond Cloud Runtime (Managed v0.5.1)">Beyond Cloud Runtime (Managed v0.5.1)</option>
                    </select>
                </details>
            </div>
        </div>

        <div class="home-jaguar__chips" role="group" aria-label="Jaguar Runtime quick prompts">
            <button type="button" class="home-jaguar__chip" data-mode="explain" data-prompt="Explain this PHP function and suggest a unit test">Explain Code</button>
            <button type="button" class="home-jaguar__chip" data-mode="build" data-prompt="Design high-performance API endpoint with input validation">Design API</button>
            <button type="button" class="home-jaguar__chip" data-mode="code" data-prompt="Refactor this handler with typed parameters and error boundaries">Refactor Logic</button>
            <button type="button" class="home-jaguar__chip" data-mode="code" data-prompt="Write a PHPUnit test case for Jaguar token verification">Write Unit Test</button>
            <button type="button" class="home-jaguar__chip" data-mode="build" data-prompt="Inspect local GPU acceleration and inference latency">Inspect GPU</button>
        </div>

        <form class="home-jaguar__composer" id="homeJaguarForm" action="javascript:void(0);" onsubmit="event.preventDefault(); return false;">
            <textarea class="home-jaguar__prompt" id="homeJaguarPrompt" rows="2" maxlength="8000" placeholder="Type a prompt or code snippet to run through Jaguar Runtime…" aria-label="Prompt Jaguar Runtime" required></textarea>
            <button class="home-jaguar__send" id="homeJaguarSend" type="button">Run</button>
        </form>

        <div class="home-jaguar__meta">
            <p class="home-jaguar__note">Free preview · Local GPU acceleration and model routing.</p>
            <div class="home-jaguar__links">
                <a href="/ai/">AI Pipeline Architecture</a>
                <span>·</span>
                <a href="/ai/chat.php">Launch Jaguar AI Chat →</a>
            </div>
        </div>

        <div class="home-jaguar__response" id="homeJaguarResponse" role="status" aria-live="polite"></div>
    </div>

    <div class="investor-banner" role="region" aria-labelledby="investorBannerHeading">
        <div>
            <span class="platform-kicker">Investor Relations · Platform Brief</span>
            <h2 id="investorBannerHeading">Building the Next Generation Operating Foundation.</h2>
            <p>BIT connects 5 core pillars (Health, Education, Wallet, Entertainment, Protection) with 7 independent Cloud OS flavors on Google Cloud, Jaguar model-neutral AI, and a unified Beyond ID wallet. Review our updated thesis, business model, and milestones.</p>
        </div>
        <a class="primary" href="/investors.php" style="min-height:50px;padding:0 24px;display:inline-flex;align-items:center;border-radius:12px;font-weight:900;text-decoration:none;color:#fff;background:linear-gradient(100deg,#6857ff,#e946a0);box-shadow:0 12px 30px rgba(95,73,255,.28);white-space:nowrap;">Read Investor Brief →</a>
    </div>
</section>

<nav class="home-shortcuts wrap" aria-label="Beyond Imagination Technology quick destinations">
  <a href="/beyond-apps/"><span>🛍</span><strong>Beyond Apps</strong><small>Discover every Beyond app</small></a>
  <a href="/beyond-id/dashboard/wallet.php"><span>👛</span><strong>Wallet</strong><small>bit$, purchases and earnings</small></a>
  <a href="/beyond-market/"><span>🌐</span><strong>Marketplace</strong><small>Explore creators and products</small></a>
  <a href="/release-notes.php"><span>✦</span><strong>What’s New</strong><small>Monthly newsletter & release updates</small></a>
</nav>

<style>
.home-live-stage{position:relative;isolation:isolate;width:min(1600px,calc(100vw - 24px));margin:4px auto 42px;overflow:hidden;border:1px solid rgba(151,112,255,.48);border-radius:32px;background:#080a18;box-shadow:0 30px 90px rgba(0,0,0,.48)}
.home-live-stage__background{position:absolute;inset:-18px;z-index:-2;background-image:url('/beyond-tv/assets/img/channel-backgrounds-sprite.webp');background-repeat:no-repeat;background-size:400% 200%;background-position:var(--channel-bg,33.333% 0);filter:blur(9px) saturate(1.34) contrast(1.08) hue-rotate(var(--channel-hue,0deg));transform:scale(1.035);opacity:1;transition:background-position .35s ease,filter .35s ease}
.home-live-stage:after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,rgba(3,5,13,.12),rgba(3,5,13,.48) 82%,rgba(5,7,18,.72));pointer-events:none}
.home-live-stage[data-channel-theme="after-dark"]{--channel-bg:0 0;--channel-hue:-18deg}.home-live-stage[data-channel-theme="cartoons"]{--channel-bg:33.333% 0;--channel-hue:0deg}.home-live-stage[data-channel-theme="anime"]{--channel-bg:100% 0;--channel-hue:22deg}.home-live-stage[data-channel-theme="classic"]{--channel-bg:0 0}.home-live-stage[data-channel-theme="preschool"]{--channel-bg:66.666% 0}.home-live-stage[data-channel-theme="preschool-fr"]{--channel-bg:66.666% 100%}.home-live-stage[data-channel-theme="space"]{--channel-bg:100% 0}.home-live-stage[data-channel-theme="ancient"]{--channel-bg:0 100%}.home-live-stage[data-channel-theme="cinema"]{--channel-bg:33.333% 100%}.home-live-stage[data-channel-theme="french"]{--channel-bg:66.666% 100%}.home-live-stage[data-channel-theme="health"]{--channel-bg:100% 100%}.home-live-stage[data-channel-theme="comedy"]{--channel-bg:33.333% 100%}.home-live-stage[data-channel-theme="family"]{--channel-bg:66.666% 0}.home-live-stage[data-channel-theme="trailers"]{--channel-bg:33.333% 100%;--channel-hue:32deg}.home-live-stage[data-channel-theme="sports"]{--channel-bg:100% 0;--channel-hue:160deg}.home-live-stage[data-channel-theme="mystery"]{--channel-bg:0 100%;--channel-hue:-40deg}
.home-live-stage__inner{padding:clamp(18px,3vw,42px)}.home-live-stage__top{display:flex;align-items:end;justify-content:space-between;gap:28px;margin-bottom:20px}.home-live-stage h2{margin:5px 0 0;font-size:clamp(34px,5vw,68px);line-height:.96;letter-spacing:-.055em}.home-live-stage__top p{max-width:850px;margin:12px 0 0;color:#d0d4e2;line-height:1.55}.home-live-description__icon{display:inline-grid;width:24px;height:24px;margin-right:7px;place-items:center;vertical-align:-7px;color:var(--channel-accent,#c6baff)}.home-live-description__icon svg{width:21px;height:21px}.home-live-kicker{display:inline-flex;align-items:center;gap:9px;color:#c6baff;font-size:11px;font-weight:950;letter-spacing:.14em;text-transform:uppercase}.home-live-kicker i,.live-dot{width:9px;height:9px;border-radius:50%;background:#ff365f;box-shadow:0 0 0 5px rgba(255,54,95,.16)}.home-live-actions{display:flex;gap:10px;flex:0 0 auto}.home-live-button{display:inline-flex;min-height:46px;align-items:center;justify-content:center;padding:0 17px;border-radius:12px;text-decoration:none;font-size:12px;font-weight:900;background:linear-gradient(100deg,#6857ff,#e946a0);box-shadow:0 12px 30px rgba(95,73,255,.28)}.home-live-button.secondary{border:1px solid rgba(255,255,255,.24);background:rgba(6,8,18,.48);box-shadow:none}.home-live-player{width:100%;aspect-ratio:16/8.4;min-height:540px;overflow:hidden;border:1px solid rgba(255,255,255,.18);border-radius:25px;background:#000;box-shadow:0 25px 70px rgba(0,0,0,.58)}.home-live-player iframe{display:block;width:100%;height:100%;border:0}.home-live-meta{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 3px 13px}.home-live-meta>div{display:flex;align-items:center;gap:11px;flex-wrap:wrap}.home-live-meta span{color:#c3c8d8}.home-live-clock{font-size:11px}.home-live-switch{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:9px}.home-live-switch button{--channel-accent:#a994ff;position:relative;min-width:0;min-height:90px;overflow:hidden;padding:12px 8px 10px;border:1px solid rgba(255,255,255,.15);border-radius:16px;color:#fff;background:linear-gradient(155deg,rgba(255,255,255,.075),rgba(4,7,17,.7) 62%);font:800 11px/1.15 inherit;cursor:pointer;box-shadow:inset 0 1px rgba(255,255,255,.08),0 10px 25px rgba(0,0,0,.18);transition:transform .22s ease,border-color .22s ease,background .22s ease,box-shadow .22s ease}.home-live-switch button:before{content:"";position:absolute;inset:auto -30% -65% 10%;height:90%;border-radius:50%;background:var(--channel-accent);filter:blur(22px);opacity:.11;pointer-events:none}.home-live-switch button[data-home-channel="after-dark"]{--channel-accent:#b59cff}.home-live-switch button[data-home-channel="cartoons"]{--channel-accent:#57d8ff}.home-live-switch button[data-home-channel="anime"]{--channel-accent:#ffd45c}.home-live-switch button[data-home-channel="cinema"]{--channel-accent:#ff628f}.home-live-switch button[data-home-channel="classic"]{--channel-accent:#f0b66e}.home-live-switch button[data-home-channel="preschool"]{--channel-accent:#74e79b}.home-live-switch button[data-home-channel="preschool-fr"]{--channel-accent:#719cff}.home-live-switch button[data-home-channel="space"]{--channel-accent:#7fe6ff}.home-live-switch button[data-home-channel="ancient"]{--channel-accent:#d9ad63}.home-live-switch button[data-home-channel="comedy"]{--channel-accent:#ffca57}.home-live-switch button[data-home-channel="family"]{--channel-accent:#ff89cc}.home-live-switch button[data-home-channel="french"]{--channel-accent:#7ca7ff}.home-live-switch button[data-home-channel="health"]{--channel-accent:#7df0b0}.home-live-switch button[data-home-channel="trailers"]{--channel-accent:#ff9a57}.home-live-switch button[data-home-channel="sports"]{--channel-accent:#54d4ff}.home-live-switch button[data-home-channel="mystery"]{--channel-accent:#d0a6ff}.home-live-switch__icon{position:relative;display:grid;width:40px;height:40px;margin:0 auto 8px;place-items:center;border:1px solid color-mix(in srgb,var(--channel-accent) 48%,transparent);border-radius:13px;color:var(--channel-accent);background:color-mix(in srgb,var(--channel-accent) 12%,rgba(255,255,255,.025));box-shadow:inset 0 1px rgba(255,255,255,.1),0 7px 18px color-mix(in srgb,var(--channel-accent) 13%,transparent)}.home-live-switch__icon svg{width:21px;height:21px;stroke-width:2}.home-live-switch__number{position:absolute;right:8px;top:7px;color:rgba(255,255,255,.36);font:750 8px/1 "Space Grotesk",Inter,sans-serif;letter-spacing:.1em}.home-live-switch__label{position:relative;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;letter-spacing:.01em}.home-live-switch button:hover,.home-live-switch button:focus-visible{transform:translateY(-3px);border-color:color-mix(in srgb,var(--channel-accent) 68%,transparent);background:linear-gradient(155deg,color-mix(in srgb,var(--channel-accent) 13%,rgba(255,255,255,.06)),rgba(5,7,17,.78));box-shadow:0 15px 30px rgba(0,0,0,.25)}.home-live-switch button:focus-visible{outline:2px solid #fff;outline-offset:2px}.home-live-switch button.active{border-color:var(--channel-accent);background:linear-gradient(150deg,color-mix(in srgb,var(--channel-accent) 28%,#17162c),rgba(17,14,38,.94));box-shadow:0 12px 30px color-mix(in srgb,var(--channel-accent) 25%,transparent),inset 0 1px rgba(255,255,255,.15)}.home-live-switch button.active .home-live-switch__icon{color:#090b16;background:var(--channel-accent);border-color:var(--channel-accent);box-shadow:0 8px 24px color-mix(in srgb,var(--channel-accent) 36%,transparent)}
.home-shortcuts{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:45px}.home-shortcuts a{display:grid;grid-template-columns:auto 1fr;column-gap:12px;align-items:center;flex:1 1 230px;min-width:0;padding:18px;border:1px solid rgba(255,255,255,.14);border-radius:18px;background:rgba(10,14,29,.72);text-decoration:none}.home-shortcuts span{grid-row:1/3;font-size:29px}.home-shortcuts strong{font-size:15px}.home-shortcuts small{margin-top:3px;color:#aeb5c9}
@media(max-width:1100px){.home-live-player{min-height:0;aspect-ratio:16/9}.home-live-switch{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:800px){.home-live-stage{width:calc(100vw - 12px);border-radius:23px;margin-bottom:32px}.home-live-stage__inner{padding:14px}.home-live-stage__top{align-items:flex-start;flex-direction:column;margin-bottom:14px}.home-live-actions{width:100%}.home-live-button{flex:1}.home-live-player{aspect-ratio:16/9;border-radius:16px}.home-live-meta{align-items:flex-start;flex-direction:column}.home-live-switch{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;padding:2px 1px 8px}.home-live-switch button{min-width:102px;scroll-snap-align:start}.home-shortcuts a{flex-basis:calc(50% - 6px)}}
@media(max-width:520px){.home-shortcuts a{flex-basis:100%}}
@media(max-width:480px){.home-live-stage h2{font-size:34px}.home-live-stage__top p{font-size:13px}.home-live-actions{display:grid;grid-template-columns:1fr 1fr}.home-live-button{padding:0 10px}.home-live-player{aspect-ratio:16/10}.home-live-clock{display:none}}
html[data-theme="light"] .home-live-stage{color:#fff}html[data-theme="light"] .home-shortcuts a{background:rgba(255,255,255,.82);border-color:rgba(26,31,54,.14)}html[data-theme="light"] .home-shortcuts small{color:#5e667a}
.home-live-player video{display:block;width:100%;height:100%;border:0;background:#000}.home-live-player iframe[hidden],.home-live-player video[hidden]{display:none}
.home-live-player{position:relative}
#homeLivePlayerStatus[hidden]{display:none!important}
.home-fallback-slate{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:clamp(12px,2.5vw,32px);z-index:3;pointer-events:none;box-sizing:border-box}
.home-fallback-slate[hidden]{display:none!important}
.fallback-slate-card{max-width:min(680px,86%);width:100%;background:rgba(7,24,16,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1px solid rgba(226,188,99,.4);border-radius:18px;padding:clamp(14px,2.5vw,28px) clamp(16px,3.2vw,36px);text-align:center;box-shadow:0 16px 40px rgba(0,0,0,.65),inset 0 0 20px rgba(226,188,99,.08);color:#fffdf7;pointer-events:auto;animation:fallbackSlateFadeIn .4s ease-out}
[data-channel-tradition="torah"] .fallback-slate-card{background:rgba(10,24,50,.84);border-color:rgba(217,180,90,.45)}
[data-channel-tradition="quran"] .fallback-slate-card{background:rgba(12,55,46,.84);border-color:rgba(218,179,90,.45)}
[data-channel-tradition="french"] .fallback-slate-card{background:rgba(6,22,51,.9);border-color:rgba(79,142,247,.55);box-shadow:0 20px 50px rgba(0,0,0,.75),inset 0 0 30px rgba(35,115,255,.14)}
[data-channel-tradition="french"] .fallback-badge{background:rgba(23,104,255,.24);border-color:rgba(79,142,247,.6);color:#92beff}
[data-channel-tradition="french"] .fallback-reference{color:#ffffff}
[data-channel-tradition="french"] .fallback-verse{color:#92beff}
[data-channel-tradition="french"] .fallback-devotional-title{color:#ffcf40}
[data-channel-tradition="french"] .fallback-source{color:rgba(146,190,255,.8)}
@keyframes fallbackSlateFadeIn{from{opacity:0;transform:translateY(6px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
.fallback-badge{display:inline-block;padding:3px 12px;border-radius:999px;background:rgba(226,188,99,.18);border:1px solid rgba(226,188,99,.45);color:#f5d77f;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-bottom:8px}
.fallback-reference{margin:0 0 8px 0;font-family:Georgia,serif;font-size:clamp(17px,2.1vw,24px);font-weight:700;color:#f5d77f;letter-spacing:.04em;text-shadow:0 2px 10px rgba(0,0,0,.9)}
.fallback-verse{margin:0 0 10px 0;padding:0;border:none;font-family:Georgia,serif;font-size:clamp(13.5px,1.6vw,18px);font-style:italic;line-height:1.48;color:#fffdf7;text-shadow:0 2px 8px rgba(0,0,0,.95)}
.fallback-divider{width:70px;height:1px;background:linear-gradient(90deg,transparent,rgba(226,188,99,.65),transparent);margin:8px auto}
.fallback-devotional-title{margin:0 0 5px 0;font-size:clamp(13px,1.3vw,15.5px);font-weight:700;color:#f5d77f;letter-spacing:.03em}
.fallback-devotional-text{margin:0 0 8px 0;font-size:clamp(11px,1.1vw,13px);line-height:1.48;color:#dde4d7;text-shadow:0 1px 6px rgba(0,0,0,.85);max-height:85px;overflow:hidden;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical}
.fallback-source{font-size:10px;color:rgba(245,215,127,.75);letter-spacing:.08em;text-transform:uppercase}
</style>

<script>
(() => {


 const form=document.getElementById('homeJaguarForm');
 if(!form)return;
 const prompt=form.querySelector('#homeJaguarPrompt');
 const send=form.querySelector('#homeJaguarSend');
 const responseOutput=document.getElementById('homeJaguarResponse');
 const modelSelect=document.getElementById('homeJaguarModel');
 const modelLabel=document.getElementById('homeJaguarModelLabel');
 const statusBadge=document.getElementById('homeJaguarStatus');
 const modeButtons=document.querySelectorAll('.home-jaguar__mode-btn');

 let activeMode='build';

 modeButtons.forEach(btn=>{
   btn.addEventListener('click', ()=>{
     modeButtons.forEach(b=>b.classList.remove('active'));
     btn.classList.add('active');
     activeMode=btn.dataset.mode||'build';
   });
 });

 if(modelSelect&&modelLabel){
   modelSelect.addEventListener('change',()=>{
     modelLabel.textContent=modelSelect.value;
     if(statusBadge){
       if(modelSelect.value.includes('Local :8088')){
         statusBadge.textContent='Adapter Ready · Local GPU (:8088)';
         statusBadge.style.color='#83efa8';
       } else if(modelSelect.value.includes('Ollama')){
         statusBadge.textContent='Adapter Ready · Ollama Local (:11434)';
         statusBadge.style.color='#7fd9ff';
       } else if(modelSelect.value.includes('Beyond Cloud')){
         statusBadge.textContent='Adapter Ready · Cloud v0.5.1';
         statusBadge.style.color='#f5d77f';
       } else {
         statusBadge.textContent='Adapter Ready · OpenAI-Compatible';
         statusBadge.style.color='#d8b4fe';
       }
     }
     modelSelect.closest('details')?.removeAttribute('open');
   });
 }

 document.querySelectorAll('.home-jaguar__chip').forEach(chip=>{
   chip.addEventListener('click', ()=>{
     const suggested=chip.getAttribute('data-prompt');
     const chipMode=chip.getAttribute('data-mode');
     if(chipMode){
       activeMode=chipMode;
       modeButtons.forEach(b=>{
         if(b.dataset.mode===chipMode) b.classList.add('active');
         else b.classList.remove('active');
       });
     }
     if(suggested && prompt){
       prompt.value=suggested;
       prompt.focus();
     }
   });
 });

  const homeCsrf = <?= json_encode($homeJaguarCsrf) ?>;

  const runDemo = async (event) => {
    if(event) {
      event.preventDefault();
      if(typeof event.stopPropagation === 'function') event.stopPropagation();
    }
    const text = prompt ? prompt.value.trim() : '';
    if(!text || send.disabled) return false;
    send.disabled = true;
    responseOutput.dataset.state = 'loading';
    responseOutput.textContent = '[Jaguar Runtime]\nRouting prompt through Jaguar Runtime engine...';

    const model = modelSelect ? modelSelect.value : 'Llama 3.1 8B · Jaguar LoRA (Local :8088)';
    const modeMap = { explain: 'core', build: 'build', code: 'build' };
    const apiMode = modeMap[activeMode] || 'core';

    try {
      const response = await fetch('/ai/api/chat.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': homeCsrf
        },
        body: JSON.stringify({
          mode: apiMode,
          language: 'en',
          messages: [{ role: 'user', content: text }]
        })
      });

      const data = await response.json();
      responseOutput.dataset.state = 'answer';

      if (data && data.message) {
        responseOutput.textContent = '[Jaguar Runtime · ' + activeMode.toUpperCase() + ']\nTarget: ' + model + '\n\n' + data.message;
      } else if (data && data.error) {
        responseOutput.textContent = '[Jaguar Runtime]\n' + data.error;
      } else {
        responseOutput.textContent = '[Jaguar Runtime · ' + activeMode.toUpperCase() + ']\nTarget: ' + model + '\n\nResponse delivered successfully.';
      }
    } catch (err) {
      responseOutput.dataset.state = 'answer';
      responseOutput.textContent = '[Jaguar Runtime]\n' + (err && err.message ? err.message : 'Unable to complete request.');
    } finally {
      send.disabled = false;
    }
    return false;
  };

  form.addEventListener('submit', runDemo);
  if(send) send.addEventListener('click', runDemo);
  if(prompt) {
    prompt.addEventListener('keydown', event => {
      if(event.key === 'Enter' && !event.shiftKey){
        event.preventDefault();
        runDemo(event);
      }
    });
  }
})();
</script>

<script>
(function(){
 const frame=document.getElementById('homeBeyondTvPlayer');
 const video=document.getElementById('homeBeyondTvVideo');
 const stage=document.querySelector('.home-live-stage');
 if(!frame||!video||!stage)return;
 const buttons=[...stage.querySelectorAll('[data-home-channel]')];
 const name=document.getElementById('homeLiveChannelName');
 const now=document.getElementById('homeLiveNow');
 const open=document.getElementById('homeLiveOpen');
 const kicker=document.getElementById('homeLiveKicker');
 const heading=document.getElementById('homeLiveHeading');
 const description=document.getElementById('homeLiveDescription');
 const clock=stage.querySelector('.home-live-clock');
 const playerStatus=document.getElementById('homeLivePlayerStatus');
 const sound=null;
   const tvVersion=stage.dataset.tvVersion||'1.1.1';
 const EPISODE_SYNC_MS=30*60*1000;
 const LONG_FORM_SYNC_MS=2*60*60*1000;
 const longFormChannels=new Set(['space','ancient','cinema','health','comedy','family']);
 let syncTimer=0;
 let nextSyncAt=0;
 let soundOn=false;
 function setSound(enabled){
   soundOn=enabled;
   video.muted=!enabled;
   if(enabled){video.volume=1;video.play().catch(()=>{});}
   frame.contentWindow?.postMessage({type:'beyond-tv:sound',enabled},window.location.origin);
   if(sound){sound.setAttribute('aria-pressed',String(enabled));sound.innerHTML=enabled?'<span aria-hidden="true">🔊</span> Sound on':'<span aria-hidden="true">🔇</span> Sound off';}
 }
 const clean=value=>String(value||'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
 function syncInterval(button){
   const explicit=Number(button?.dataset.syncMs||0);
   if(Number.isFinite(explicit)&&explicit>=60000)return explicit;
   return longFormChannels.has(button?.dataset.homeChannel||'')?LONG_FORM_SYNC_MS:EPISODE_SYNC_MS;
 }
 function updateClock(button){
   if(!clock)return;
   clock.textContent=(syncInterval(button)===LONG_FORM_SYNC_MS?'Long-form sync · every 2 hours':'Episode sync · every 30 minutes')+' · America/Vancouver';
 }
 function render(button,state={}){
   stage.dataset.channelTheme=button.dataset.homeChannel||'cartoons';
   const channelName=button.dataset.channelName||'Beyond TV';
   const channelNumber=button.dataset.channelNumber||'';
    const channelState=state.channel||{};
    const current=state.current||state.playing||{};
    const next=state.next||{};
    const source=Array.isArray(state.sources)?state.sources[0]:null;
    const block=current.title||state.episode_title||channelState.programme||state.programme||button.dataset.now||'Live now';
    const lineup=current.lineup||state.episode_title||'';
    const upNext=next.title||channelState.up_next||state.up_next||button.dataset.next||'';
    const iconName=button.dataset.iconName||'tv';
    const sourceType=String(source?.type||'').toLowerCase();
    let embed=sourceType==='youtube'?source.url:(state.player_url||state.embed_url||button.dataset.embed||'');
    if(sourceType==='youtube'&&embed){
      const scheduledUrl=new URL(embed,window.location.href);
      const offset=Math.max(0,Math.floor(Number(state.start_offset||0)));
      if(offset)scheduledUrl.searchParams.set('start',String(offset));
      embed=scheduledUrl.href;
    }
    const playerOwnsEmbed=Boolean(button.dataset.embed);
    const directVideo=!playerOwnsEmbed&&source&&sourceType!=='youtube'?source.url:'';
    const imageEl=document.getElementById('homeBeyondTvImage');
    const fallbackSlate=document.getElementById('homeBeyondTvFallbackSlate');
    const isImageSource=source&&(/\.(png|jpe?g|webp)$/i.test(source.url||'')||source.type==='image'||source.is_fallback);

    if(isImageSource){
      frame.hidden=true;
      if(imageEl){imageEl.src=source.url;imageEl.style.display='block';}
      if(playerStatus)playerStatus.hidden=true;
      const audioUrl=source.audio_url||'/dailybreath/assets/audio/ambient-calm.mp3';
      const nextAudio=new URL(audioUrl,window.location.href).href;
      if(video.src!==nextAudio)video.src=nextAudio;
      video.hidden=true;
      video.play().catch(()=>{});

      if(fallbackSlate){
        const ref=source.verse_reference||current.verse_reference||'Proverbs 18:10';
        const verse=source.verse_text||current.verse_text||'The LORD’s name is a strong tower: the righteous run to him, and are safe.';
        const devTitle=source.devotional_title||current.devotional_title||'A Strong Tower';
        const devText=source.devotional_text||current.devotional_text||'A tower does not make the storm imaginary. It offers shelter while the storm is real. Faith can be like that: not denial, but a trusted place to bring fear, grief, and uncertainty.';
        const badge=source.badge_label||current.badge_label||(button.dataset.homeChannel==='french'?'Français du Jour · French of the Day':(button.dataset.homeChannel==='daily-breath'?'Sacred Verse of the Day':'Fallback Programming'));
        const sourceLabel=source.creator||'Daily Breath TV · Original broadcast fallback';

        const badgeEl=document.getElementById('fallbackBadge');
        const refEl=document.getElementById('fallbackReference');
        const verseEl=document.getElementById('fallbackVerse');
        const devTitleEl=document.getElementById('fallbackDevotionalTitle');
        const devTextEl=document.getElementById('fallbackDevotionalText');
        const sourceEl=document.getElementById('fallbackSource');

        if(badgeEl)badgeEl.textContent=badge;
        if(refEl)refEl.textContent=ref;
        if(verseEl)verseEl.textContent=verse.startsWith('“')?verse:`“${verse}”`;
        if(devTitleEl)devTitleEl.textContent=devTitle;
        if(devTextEl)devTextEl.textContent=devText;
        if(sourceEl)sourceEl.textContent=sourceLabel;
        stage.dataset.channelTradition=source.tradition||(button.dataset.homeChannel==='french'?'french':'bible');
        fallbackSlate.hidden=false;
      }
    }else if(directVideo){
      if(fallbackSlate)fallbackSlate.hidden=true;
      if(imageEl)imageEl.style.display='none';
      frame.hidden=true;
      video.hidden=false;
      if(playerStatus)playerStatus.hidden=true;
      const nextSrc=new URL(directVideo,window.location.href).href;
      if(video.src!==nextSrc){
        video.src=nextSrc;
        video.addEventListener('loadedmetadata',()=>{
          const offset=Math.max(0,Number(state.start_offset||0));
          if(offset&&Number.isFinite(video.duration)&&offset<video.duration)video.currentTime=offset;
        },{once:true});
      }
      video.play().catch(()=>{});
    }else if(embed){
      if(fallbackSlate)fallbackSlate.hidden=true;
      if(imageEl)imageEl.style.display='none';
      video.pause();
      video.hidden=true;
      frame.hidden=false;
      if(playerStatus)playerStatus.hidden=true;
      const withApi=/youtube(?:-nocookie)?\.com/.test(embed)&&!embed.includes('enablejsapi=1')?embed+(embed.includes('?')?'&':'?')+'enablejsapi=1':embed;
      const nextSrc=new URL(withApi,window.location.href).href;
      if(frame.src!==nextSrc)frame.src=nextSrc;
    }
    if(source?.duration){
      const remaining=Math.max(60,Number(source.duration)-Math.max(0,Number(state.start_offset||0)));
      button.dataset.syncMs=String(remaining*1000);
      button.dataset.adBreak='1';
    }
   const sourceKey=String(state.source_key||current.source_key||'');
   if(sourceKey)button.dataset.streamKey=sourceKey;
   const homeChannelIcons = <?=json_encode($homeChannelIcons, JSON_UNESCAPED_SLASHES)?>;
   const descIcon = homeChannelIcons[iconName] || '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="20" height="15" x="2" y="7" rx="2"/></svg>';
   name.textContent=channelName;
   now.textContent=block;
   kicker.innerHTML='<i></i> Beyond TV '+clean(tvVersion)+' Demo · Channel '+clean(channelNumber)+' live';
   heading.textContent=channelName+' is playing now.';
   description.innerHTML='<strong><span class="home-live-description__icon" aria-hidden="true">'+descIcon+'</span>'+clean(block)+'</strong>'+(lineup&&lineup!==block?' · '+clean(lineup):'')+(upNext?' · Up next: '+clean(upNext):'')+' · Vancouver time';
   open.href=button.dataset.open||'/beyond-tv/';
 }
 function schedule(button){
   if(syncTimer)window.clearTimeout(syncTimer);
   const delay=syncInterval(button);
   nextSyncAt=Date.now()+delay;
   syncTimer=window.setTimeout(()=>{
     const refresh=()=>{if(button.classList.contains('active'))tune(button)};
     if(button.dataset.adBreak==='1'&&window.BeyondTVAds?.playBreak){
       window.BeyondTVAds.playBreak({container:stage.querySelector('.home-live-player'),contentVideo:video,duration:300}).then(refresh);
     }else refresh();
   },delay);
   updateClock(button);
 }
 async function tune(button,{refreshState=true}={}){
   const previous=stage.querySelector('[data-home-channel].active');
   if(previous!==button){
     video.pause();
     video.removeAttribute('src');
     video.load();
     video.hidden=true;
     if(!button.dataset.embed){
       frame.src='about:blank';
       frame.hidden=true;
     }
     if(playerStatus){playerStatus.textContent='Connecting to the live program…';playerStatus.hidden=false;}
   }
   buttons.forEach(item=>{
     const isActive=item===button;
     item.classList.toggle('active',isActive);
     item.setAttribute('aria-pressed',String(isActive));
   });
   render(button);
   const playerOwnsSchedule=String(button.dataset.embed||'').startsWith('/beyond-tv/embed-player.php');
   if(!refreshState||playerOwnsSchedule||!button.dataset.endpoint){schedule(button);return;}
   const requestedEndpoint=button.dataset.endpoint;
   try{
     const response=await fetch(requestedEndpoint,{cache:'no-store'});
     if(!response.ok)throw new Error('HTTP '+response.status);
     const data=await response.json();
     if(button.classList.contains('active')){
       const playbackState={...(data.state||data)};
       if(Array.isArray(data.sources))playbackState.sources=data.sources;
       if(data.start_offset!==undefined)playbackState.start_offset=data.start_offset;
       if(data.player_url)playbackState.player_url=data.player_url;
       render(button,playbackState);
     }
   }catch(error){
     console.warn('Beyond TV channel refresh unavailable',error);
     if(button.classList.contains('active')&&frame.hidden&&video.hidden&&playerStatus){
       playerStatus.textContent='Preview unavailable. Open the full channel to watch.';
       playerStatus.hidden=false;
     }
   }
   finally{if(button.classList.contains('active'))schedule(button);}
 }
 buttons.forEach(button=>button.addEventListener('click',()=>tune(button)));
 if(sound)sound.addEventListener('click',()=>setSound(!soundOn));
 video.addEventListener('ended',()=>{
   const active=stage.querySelector('[data-home-channel].active');
   if(!active)return;
   if(syncTimer)window.clearTimeout(syncTimer);
   const refresh=()=>{if(active.classList.contains('active'))tune(active)};
   if(window.BeyondTVAds?.playBreak){
     window.BeyondTVAds.playBreak({container:stage.querySelector('.home-live-player'),contentVideo:video,duration:300}).then(refresh);
   }else refresh();
 });
 window.addEventListener('message',event=>{
   if(event.origin!==window.location.origin||event.source!==frame.contentWindow)return;
   if(event.data?.type!=='beyond-tv:state'||typeof event.data.slug!=='string')return;
   const active=stage.querySelector('[data-home-channel].active');
   if(active?.dataset.channelSlug===event.data.slug)render(active,event.data.state||{});
 });
 window.addEventListener('beyond-tv:change-channel',()=>{
   const active=stage.querySelector('[data-home-channel].active');
   const index=Math.max(0,buttons.indexOf(active));
   const next=buttons[(index+1)%buttons.length];
   if(next)tune(next);
 });
 const initial=stage.querySelector('[data-home-channel].active');
 if(initial)tune(initial,{refreshState:false});
 document.addEventListener('visibilitychange',()=>{
   if(document.hidden||!nextSyncAt||Date.now()<nextSyncAt)return;
   const active=stage.querySelector('[data-home-channel].active');
   if(active)tune(active);
 });
})();
(function(){
 const listen=document.getElementById('homeFrenchListen');
 if(!listen)return;
 listen.addEventListener('click',()=>{
   if(!('speechSynthesis' in window))return;
   window.speechSynthesis.cancel();
   const utterance=new SpeechSynthesisUtterance(listen.dataset.speak||'');
   utterance.lang='fr-FR'; utterance.rate=.88;
   window.speechSynthesis.speak(utterance);
 });
})();
(function(){
 const pickers=[...document.querySelectorAll('#homeCurrency,#mobileCurrency')];
 if(!pickers.length)return;
 const supported=['USD','CAD','BITS'];
 const root=document.documentElement;

 function applyCurrency(value,announce=false){
   const currency=supported.includes(value)?value:'BITS';
   root.dataset.currency=currency;
   pickers.forEach(picker=>{picker.value=currency;});
   try{localStorage.setItem('beyond-currency',currency);}catch(error){}
   document.cookie=`beyond_currency=${encodeURIComponent(currency)}; path=/; max-age=31536000; SameSite=Lax`;
   window.BeyondCurrency={
     code:currency,
     label:currency==='BITS'?'bit$':currency,
     symbol:currency==='USD'?'US$':currency==='CAD'?'CA$':'bit$'
   };
   if(announce)window.dispatchEvent(new CustomEvent('beyond:currencychange',{detail:window.BeyondCurrency}));
 }

 applyCurrency(root.dataset.currency||'BITS');
 pickers.forEach(picker=>picker.addEventListener('change',()=>applyCurrency(picker.value,true)));
})();
(function(){
 const toggle=document.querySelector('.menu-toggle');
 const drawer=document.querySelector('.mobile-drawer');
 const backdrop=document.querySelector('.mobile-drawer-backdrop');
 const close=document.querySelector('.drawer-close');
 if(!toggle||!drawer||!backdrop||!close)return;
 let lastFocus=null;
 const setOpen=(open)=>{
   drawer.classList.toggle('is-open',open);
   backdrop.classList.toggle('is-open',open);
   drawer.setAttribute('aria-hidden',String(!open));
   toggle.setAttribute('aria-expanded',String(open));
   document.body.style.overflow=open?'hidden':'';
   if(open){lastFocus=document.activeElement;close.focus();}
   else if(lastFocus instanceof HTMLElement)lastFocus.focus();
 };
 toggle.addEventListener('click',()=>setOpen(true));
 close.addEventListener('click',()=>setOpen(false));
 backdrop.addEventListener('click',()=>setOpen(false));
 drawer.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>setOpen(false)));
 document.addEventListener('keydown',event=>{if(event.key==='Escape'&&drawer.classList.contains('is-open'))setOpen(false);});
})();
</script>
<script src="/beyond-tv/assets/js/video-ads.js?v=1.1.1" defer></script>
</main>
<footer class="footer wrap">
    <div><a class="brand" href="./">BEYOND <span>IMAGINATION</span></a><p>Technology for the connected imagination ecosystem.</p><p class="copyright">© 2026 Beyond Imagination Technology.</p></div>
    <div><h4>DISCOVER</h4><a href="beyond-apps/">Beyond Apps</a><a href="release-notes.php">What’s New</a><a href="beyond-id/dashboard/wallet.php">Wallet</a><a href="academy/">Learn</a><a href="beyond-tv/">Beyond TV</a><a href="https://os.beyondimagination.co.technology/">BIT OS</a></div>
    <div><h4>COMPANY</h4><a href="about.php">About</a><a href="investors.php">Investors</a><a href="blog.php">Blog</a><a href="contact.php">Contact</a></div>
    <div><h4>SUPPORT</h4><a href="help-center.php">Help Center</a><a href="legal/privacy.php">Privacy Policy</a><a href="legal/terms.php">Terms of Service</a></div>
    <div><h4>FOLLOW US</h4><a href="https://x.com/beyondimaginationtech" target="_blank" rel="noopener noreferrer">X @beyondimaginationtech</a><a href="https://github.com/BeyondImaginationTechnology" target="_blank" rel="noopener noreferrer">GitHub Beyond Imagination Technology</a><a href="https://www.instagram.com/beyondimaginationtech/" target="_blank" rel="noopener noreferrer">Instagram @beyondimaginationtech</a><a href="https://www.snapchat.com/add/beyondapp" target="_blank" rel="noopener noreferrer">Snapchat @beyondapp</a><a href="https://www.youtube.com/@beyondimaginationtech" target="_blank" rel="noopener noreferrer" style="display:flex;align-items:center;gap:9px;margin:9px 0"><img src="/assets/img/beyond-imagination-youtube-profile.webp" alt="Beyond Imagination YouTube profile" width="30" height="30" loading="lazy" decoding="async" style="border-radius:50%;border:1px solid rgba(255,255,255,.24);box-shadow:0 5px 14px rgba(72,82,255,.22)"><span>YouTube @beyondimaginationtech</span></a></div>
</footer>
<script>
(function(){
const icons={
health:'<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M10 42V15a4 4 0 0 1 4-4h20a4 4 0 0 1 4 4v27M7 42h34M18 42V31h12v11M20 20h8M24 16v8"/></svg>',
education:'<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M7 42V18l17-10 17 10v24M4 42h40M14 24h5v5h-5zM29 24h5v5h-5zM20 42V33h8v9M13 16h22"/></svg>',
wallet:'<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M7 14h31a4 4 0 0 1 4 4v22H7a4 4 0 0 1-4-4V12a4 4 0 0 1 4-4h27v6M31 25h11v9H31a4 4 0 0 1 0-9Z"/></svg>',
entertainment:'<svg viewBox="0 0 48 48" aria-hidden="true"><rect x="6" y="10" width="36" height="28" rx="5"/><path d="m20 18 11 6-11 6V18ZM16 43h16"/></svg>',
security:'<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M24 5 40 11v11c0 10-6.6 17.2-16 21-9.4-3.8-16-11-16-21V11L24 5Z"/><path d="m17 23 5 5 10-11"/></svg>'
};
const names={health:'HEALTH',education:'EDUCATION',wallet:'WALLET',entertainment:'ENTERTAINMENT',security:'PROTECTION'},actions={health:'LIVE',education:'LEARN',wallet:'EARN',entertainment:'EXPLORE',security:'PROTECT'},planetClasses={health:'.ph',education:'.pe',wallet:'.pf',entertainment:'.px',security:'.ps'};
Object.keys(icons).forEach(function(id){
const planet=document.querySelector(planetClasses[id]);
if(planet)planet.innerHTML='<span><i class="division-icon">'+icons[id]+'</i>'+names[id]+'<em>'+actions[id]+'</em></span>';
const panel=document.querySelector('.world.'+id+' .world-icon');if(panel)panel.innerHTML=icons[id];
});

// Featured Banner Carousel Auto-Slide (2.4 second interval)
(function initFeaturedCarousel() {
  const carousel = document.getElementById('homeFeaturedCarousel');
  const track = document.getElementById('featuredCarouselTrack');
  const prevBtn = document.getElementById('featuredCarouselPrev');
  const nextBtn = document.getElementById('featuredCarouselNext');
  const dots = document.querySelectorAll('#featuredCarouselDots .featured-dot');
  if (!carousel || !track || !dots.length) return;

  const totalSlides = dots.length;
  let currentIndex = 0;
  let autoSlideTimer = null;
  const slideIntervalMs = 2400; // 2.4 seconds auto slide

  function goToSlide(index) {
    currentIndex = (index + totalSlides) % totalSlides;
    track.style.transform = 'translateX(-' + (currentIndex * 100) + '%)';
    dots.forEach((dot, i) => {
      const isActive = i === currentIndex;
      dot.classList.toggle('active', isActive);
      dot.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });
  }

  function nextSlide() {
    goToSlide(currentIndex + 1);
  }

  function prevSlide() {
    goToSlide(currentIndex - 1);
  }

  function startAutoSlide() {
    stopAutoSlide();
    autoSlideTimer = setInterval(nextSlide, slideIntervalMs);
  }

  function stopAutoSlide() {
    if (autoSlideTimer) {
      clearInterval(autoSlideTimer);
      autoSlideTimer = null;
    }
  }

  if (nextBtn) nextBtn.addEventListener('click', (e) => { e.preventDefault(); nextSlide(); startAutoSlide(); });
  if (prevBtn) prevBtn.addEventListener('click', (e) => { e.preventDefault(); prevSlide(); startAutoSlide(); });

  dots.forEach(dot => {
    dot.addEventListener('click', (e) => {
      e.preventDefault();
      const idx = parseInt(dot.getAttribute('data-index'), 10);
      goToSlide(idx);
      startAutoSlide();
    });
  });

  carousel.addEventListener('mouseenter', stopAutoSlide);
  carousel.addEventListener('mouseleave', startAutoSlide);
  carousel.addEventListener('focusin', stopAutoSlide);
  carousel.addEventListener('focusout', startAutoSlide);

  // Touch swipe support
  let touchStartX = 0;
  let touchEndX = 0;
  carousel.addEventListener('touchstart', (e) => {
    touchStartX = e.changedTouches[0].screenX;
    stopAutoSlide();
  }, { passive: true });
  carousel.addEventListener('touchend', (e) => {
    touchEndX = e.changedTouches[0].screenX;
    if (touchStartX - touchEndX > 45) {
      nextSlide();
    } else if (touchEndX - touchStartX > 45) {
      prevSlide();
    }
    startAutoSlide();
  }, { passive: true });

  startAutoSlide();
})();

const orbit=document.querySelector('.orbit');if(orbit){const copy=document.createElement('div');copy.className='orbit-copy';copy.innerHTML='<strong>Live &bull; Learn &bull; Earn &bull; Explore &bull; Protect</strong><span>Five pillars · one BIT ecosystem</span>';orbit.appendChild(copy);}
})();
</script>
<script src="assets/js/pwa-install.js" defer></script><script src="/assets/js/visitor-analytics.js" defer></script>
<script>
(function () {
  function renderThemeBgAnimations(theme) {
    var container = document.getElementById('theme-animated-bg');
    if (!container) return;
    container.innerHTML = '';

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return;
    }

    var isMobile = (window.innerWidth || document.documentElement.clientWidth) <= 768;

    var particleConfigs = {
      fall: { items: ['🍂', '🍁', '🍃'], count: isMobile ? 6 : 18, class: 'bg-particle-fall' },
      winter: { items: ['❄️', '❄', '🌨️', '✨'], count: isMobile ? 8 : 24, class: 'bg-particle-winter' },
      forest: {
        trees: isMobile ? ['🌲', '🌲', '🌲'] : ['🌲', '🌲', '🌲', '🌲', '🌲', '🌲'],
        spores: ['✨', '🍃', '🌱'],
        countSpores: isMobile ? 5 : 14,
        classTree: 'bg-particle-forest-tree',
        classSpore: 'bg-particle-forest-spore'
      },
      ocean: { items: ['🫧', '⚪', '💧'], count: isMobile ? 6 : 20, class: 'bg-particle-ocean' },
      sunset: { items: ['✨', '🟠', '🟡', '🧡'], count: isMobile ? 6 : 20, class: 'bg-particle-sunset' },
      dark: { items: ['⭐', '✨', '💫', '🌟'], count: isMobile ? 8 : 28, class: 'bg-particle-dark' },
      light: { items: ['☁️', '🌤️', '☁️'], count: isMobile ? 3 : 6, class: 'bg-particle-light' }
    };

    var cfg = particleConfigs[theme];
    if (!cfg) return;

    if (theme === 'forest') {
      var step = 100 / (cfg.trees.length + 1);
      cfg.trees.forEach(function (tree, idx) {
        var el = document.createElement('div');
        el.className = 'theme-bg-particle ' + cfg.classTree;
        el.textContent = tree;
        el.style.left = (step * (idx + 0.5)) + '%';
        el.style.setProperty('--dur', (5.5 + (idx % 3) * 1.5) + 's');
        el.style.setProperty('--delay', (- (idx % 4) * 1.2) + 's');
        container.appendChild(el);
      });
      for (var i = 0; i < cfg.countSpores; i++) {
        var sp = document.createElement('div');
        sp.className = 'theme-bg-particle ' + cfg.classSpore;
        sp.textContent = cfg.spores[i % cfg.spores.length];
        sp.style.left = (Math.random() * 95) + '%';
        sp.style.top = (Math.random() * 95) + '%';
        sp.style.setProperty('--dur', (7 + Math.random() * 6) + 's');
        sp.style.setProperty('--delay', (-Math.random() * 8) + 's');
        container.appendChild(sp);
      }
      return;
    }

    for (var j = 0; j < cfg.count; j++) {
      var p = document.createElement('div');
      p.className = 'theme-bg-particle ' + cfg.class;
      p.textContent = cfg.items[j % cfg.items.length];
      p.style.left = (Math.random() * 96) + '%';
      if (theme === 'dark') {
        p.style.top = (Math.random() * 90) + '%';
      } else if (theme === 'light') {
        p.style.top = (5 + (j * 15) % 70) + '%';
      }
      p.style.setProperty('--dur', (6 + Math.random() * (theme === 'light' ? 16 : 8)) + 's');
      p.style.setProperty('--delay', (-Math.random() * 12) + 's');
      container.appendChild(p);
    }
  }

  window.renderThemeBgAnimations = renderThemeBgAnimations;

  function initAnimations() {
    var root = document.documentElement;
    var currentTheme = root.dataset.theme || 'fall';
    if ('requestIdleCallback' in window) {
      requestIdleCallback(function () { renderThemeBgAnimations(currentTheme); }, { timeout: 2500 });
    } else {
      setTimeout(function () { renderThemeBgAnimations(currentTheme); }, 800);
    }
  }

  if (document.readyState === 'complete') {
    initAnimations();
  } else {
    window.addEventListener('load', initAnimations, { once: true });
  }
})();
</script>
</body>
</html>
