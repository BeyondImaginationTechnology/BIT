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
beyond_nav_bootstrap('Beyond Imagination Technology');
$signedIn = isset($_SESSION['user_id']);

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
<html lang="en" data-default-theme="light" data-beyond-splash="off">
<head>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@500&amp;family=Barlow+Semi+Condensed:wght@700&amp;display=swap">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<script>
(function () {
  var root = document.documentElement;
  var themes = ['light', 'fall', 'forest', 'winter', 'ocean', 'sunset', 'dark', 'sentinel'];
  var icons = { fall: '\uD83D\uDCDA', winter: '\uD83D\uDCF1', forest: '\u2302', ocean: '\uD83D\uDD10', sunset: '\uD83C\uDFA8', dark: '\uD83C\uDFAE', light: '\uD83E\uDDCA', sentinel: '\u26CA' };
  var labels = { fall: 'Academy', winter: 'Touché', forest: 'Home', ocean: 'Cyber', sunset: 'Creator', dark: 'Gaming', light: 'Core', sentinel: 'Sentinel' };
  var colors = { fall: '#24140d', winter: '#0e1d33', forest: '#101C16', ocean: '#071E2E', sunset: '#32113d', dark: '#050817', light: '#f4f6fc', sentinel: '#16090e' };

  function updateTheme(theme) {
    root.dataset.theme = theme;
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

  var initialTheme = 'light';
  try {
    var savedTheme = localStorage.getItem('beyond-theme');
    if (themes.indexOf(savedTheme) !== -1) initialTheme = savedTheme;
  } catch (error) {}
  updateTheme(initialTheme);
  var cycleDelay = 3000;
  var editionCycleTimer = setInterval(function () {
    if (document.hidden) return;
    var index = themes.indexOf(root.dataset.theme);
    updateTheme(themes[(index + 1) % themes.length]);
  }, cycleDelay);
  function stopEditionCycleOnShellChoice(event) {
    if (event.target && event.target.closest && event.target.closest("#beyond-os-shell .bos-theme-toggle")) {
      clearInterval(editionCycleTimer);
      document.removeEventListener("click", stopEditionCycleOnShellChoice);
      document.removeEventListener("touchend", stopEditionCycleOnShellChoice);
    }
  }
  document.addEventListener("click", stopEditionCycleOnShellChoice);
  document.addEventListener("touchend", stopEditionCycleOnShellChoice);



  try {
    var currency = localStorage.getItem('beyond-currency');
    root.dataset.currency = ['BITS', 'USD', 'CAD'].indexOf(currency) !== -1 ? currency : 'BITS';
  } catch (error) {
    root.dataset.currency = 'BITS';
  }
})();
</script>
<meta name="theme-color" content="#24140d">
<link rel="icon" type="image/svg+xml" href="/assets/icons/bit-atom.svg">
<link rel="alternate icon" type="image/png" href="/assets/icons/bit-atom-180.png">
<link rel="apple-touch-icon" sizes="180x180" href="/assets/icons/bit-atom-180.png">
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
<link rel="stylesheet" href="/assets/css/hero-lab-prototype.css?v=20261202-edition-motion">
<style>
:root{--bg:#030611;--panel:#09101f;--line:rgba(255,255,255,.13);--text:#f7f8ff;--muted:#b8bed2;--pink:#f2469d;--violet:#7057ff;--green:#51db78;--gold:#ffbf32;--blue:#448cff}
*{box-sizing:border-box}html{scroll-behavior:smooth;background:var(--bg)}body{margin:0;color:var(--text);font:17px/1.62 var(--font-ui);background:radial-gradient(circle at 75% 10%,rgba(73,54,204,.18),transparent 28%),linear-gradient(180deg,#050817,#02040d 72%);overflow-x:hidden}p{font-size:17px;line-height:1.62}a{color:inherit}.wrap{width:min(1180px,calc(100% - 32px));margin-inline:auto}.top{min-height:84px;display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{text-decoration:none;font-weight:1000;font-size:23px;letter-spacing:-.045em;font-family:var(--font-heading)}.brand span{background:linear-gradient(100deg,#7667ff,#ec4caa);background-clip:text;color:transparent}.brand small{display:block;margin-top:5px;font-size:9px;letter-spacing:.13em;color:#c7c9d5;font-weight:700}.nav{display:flex;align-items:center;gap:29px}.nav>a:not(.primary){text-decoration:none;font-size:13px;color:#f6f7ff;padding:12px 0;border-bottom:2px solid transparent}.nav a[href="#health"]{border-color:var(--green)}.nav a[href="#education"]{border-color:var(--gold)}.nav a[href="#finance"]{border-color:var(--blue)}.primary{display:inline-flex;align-items:center;justify-content:center;min-height:47px;padding:0 23px;border-radius:9px;text-decoration:none;font-weight:850;font-size:13px;background:linear-gradient(100deg,#586cff,#ef4897);box-shadow:0 12px 34px rgba(106,74,255,.28)}.menu{display:none;background:none;border:0;color:#fff;font-size:29px}.hero{min-height:600px;display:grid;grid-template-columns:.88fr 1.12fr;align-items:center;gap:45px;padding:46px 0 55px}.hero h1{font-family:var(--font-heading);font-size:clamp(58px,7.3vw,102px);line-height:.83;letter-spacing:-.075em;margin:0 0 26px}.hero h1 span{display:block}.hero .h{color:var(--green)}.hero .e{color:var(--gold)}.hero .f{color:var(--blue)}.hero .x{color:var(--pink)}.tagline{font-size:25px;font-weight:850;margin:0 0 20px;font-family:var(--font-heading)}.intro{max-width:430px;color:var(--muted);line-height:1.65;font-size:16px}.hero-actions{display:flex;gap:14px;flex-wrap:wrap;margin-top:30px}.ghost{display:inline-flex;align-items:center;justify-content:center;min-height:50px;padding:0 23px;border:1px solid rgba(255,255,255,.24);border-radius:12px;text-decoration:none;font-weight:800;background:rgba(255,255,255,.025)}.benefits{display:flex;gap:28px;flex-wrap:wrap;margin-top:26px;color:#c9cedd;font-size:12px}.benefits span{display:flex;align-items:center;gap:8px}.benefits b{font-size:16px;color:#fff}.orbit{position:relative;aspect-ratio:1.18/1;display:grid;place-items:center;isolation:isolate}.orbit:before{content:"";position:absolute;inset:5%;background:radial-gradient(circle,rgba(99,78,255,.22),transparent 50%);filter:blur(15px);z-index:-1}.ring{position:absolute;border:1px solid rgba(117,158,255,.42);border-radius:50%;width:70%;aspect-ratio:1}.ring.r2{width:91%;border-color:rgba(255,188,86,.34)}.core{width:170px;aspect-ratio:1;border-radius:50%;display:grid;place-items:center;font-size:74px;font-weight:1000;background:radial-gradient(circle at 40% 35%,#251b55,#090919 58%);border:2px solid #9a52ff;box-shadow:0 0 0 12px rgba(92,88,255,.09),0 0 55px #6c51ff88,inset 0 0 45px #2f225f}.core span{background:linear-gradient(145deg,#516fff,#e745a3);background-clip:text;color:transparent}.planet{position:absolute;width:112px;aspect-ratio:1;border-radius:50%;display:grid;place-items:center;text-align:center;font-weight:900;font-size:12px;border:1px solid currentColor;background:rgba(6,11,25,.9);box-shadow:0 0 33px currentColor}.planet i{font-style:normal;font-size:38px;display:block;line-height:1.1}.ph{left:13%;top:14%;color:var(--green)}.pe{right:8%;top:18%;color:var(--gold)}.pf{bottom:3%;left:24%;color:var(--blue)}.px{bottom:3%;right:8%;color:var(--pink)}.ps{right:0;top:43%;color:#a78bfa}.welcome{margin-bottom:18px;padding:20px 26px;border:1px solid rgba(255,255,255,.12);border-radius:17px;background:linear-gradient(100deg,rgba(82,52,217,.9),rgba(201,36,125,.86));display:flex;align-items:center;justify-content:space-between;gap:18px}.welcome-copy{display:flex;align-items:center;gap:17px}.gift{font-size:38px}.welcome strong{display:block;font-size:16px}.welcome p{margin:5px 0 0;color:#e6def4;font-size:13px}.welcome .primary{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.22);box-shadow:none}.world{--accent:var(--green);position:relative;margin:0 auto 18px;min-height:380px;border:1px solid color-mix(in srgb,var(--accent) 55%,transparent);border-radius:20px;overflow:hidden;background:#08121b}.world:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 72% 40%,color-mix(in srgb,var(--accent) 22%,transparent),transparent 38%),linear-gradient(90deg,rgba(2,7,14,.97) 0%,rgba(3,8,17,.78) 38%,rgba(3,8,17,.18) 75%,rgba(3,8,17,.65) 100%)}.world.health{--accent:var(--green);background:radial-gradient(ellipse at 72% 26%,#2bb6a055 0,transparent 28%),linear-gradient(130deg,#06170f,#052b30 55%,#06141d)}.world.education{--accent:var(--gold);background:radial-gradient(circle at 62% 32%,#7f3ad466 0,transparent 30%),linear-gradient(130deg,#1b0f08,#1d1030 56%,#2c1608)}.world.finance{--accent:var(--blue);background:radial-gradient(ellipse at 75% 30%,#2f62c555 0,transparent 34%),linear-gradient(130deg,#061328,#081d45 58%,#190c37)}.world-inner{position:relative;z-index:1;min-height:380px;padding:31px 31px 26px;display:grid;grid-template-columns:320px 1fr;align-items:end;gap:26px}.world-copy{align-self:start}.world-title{display:flex;align-items:center;gap:15px;color:var(--accent)}.world-icon{width:56px;height:56px;border-radius:15px;display:grid;place-items:center;font-size:28px;background:color-mix(in srgb,var(--accent) 18%,rgba(255,255,255,.04));border:1px solid color-mix(in srgb,var(--accent) 48%,transparent)}.world h2{font-size:32px;margin:0;letter-spacing:-.035em;font-family:var(--font-heading)}.world h3{font-size:17px;margin:22px 0 9px;font-family:var(--font-heading)}.world p{max-width:290px;color:#c0c6d4;line-height:1.5;font-size:14px}.explore{display:inline-flex;margin-top:8px;min-height:42px;padding:0 16px;border:1px solid color-mix(in srgb,var(--accent) 72%,transparent);border-radius:12px;align-items:center;text-decoration:none;color:var(--accent);font-weight:850;font-size:13px}.apps{display:grid;grid-template-columns:repeat(auto-fit,minmax(92px,1fr));gap:10px;align-self:end}.app{position:relative;min-height:104px;border:1px solid rgba(255,255,255,.14);border-radius:14px;background:rgba(5,10,22,.75);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;text-align:center;text-decoration:none;font-size:11px;font-weight:780;padding:8px;backdrop-filter:blur(10px);transition:.2s}.app:hover{transform:translateY(-4px);border-color:var(--accent)}.app b{font-size:25px;color:var(--accent)}.app-icon{width:48px;height:48px;border-radius:13px;object-fit:cover;border:1px solid rgba(255,255,255,.18);box-shadow:0 8px 22px rgba(0,0,0,.34)}.soon{position:absolute;right:6px;top:-8px;padding:3px 6px;border-radius:8px;background:#dedfe8;color:#202333;font-size:8px}.all{border-style:dashed}.identity{margin:18px auto 0;padding:24px 30px;border:1px solid rgba(207,107,255,.32);border-radius:18px;background:linear-gradient(100deg,rgba(61,30,151,.76),rgba(192,35,123,.72));display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:24px}.shield{width:74px;height:74px;border-radius:22px;display:grid;place-items:center;font-size:38px;overflow:hidden;background:linear-gradient(145deg,#6a57ff,#ed47a2);box-shadow:0 0 35px #8a50ff66}.shield img{width:100%;height:100%;object-fit:cover}.identity h2{font-size:24px;line-height:1.05;margin:0 0 8px;font-family:var(--font-heading)}.identity p{margin:0;color:#d7d2e6;font-size:13px;line-height:1.5}.id-action{text-align:center}.id-action small{display:block;margin-top:10px;color:#ece8f4}.footer{margin-top:25px;padding:36px 0 50px;border-top:1px solid rgba(255,255,255,.09);display:grid;grid-template-columns:1.4fr repeat(4,1fr);gap:28px;color:#8f96aa;font-size:12px}.footer h4{margin:0 0 12px;color:#d7dbe8;font-size:11px;letter-spacing:.08em;font-family:var(--font-heading)}.footer a{display:block;text-decoration:none;margin:7px 0}.footer .brand{color:#fff;font-size:18px}.copyright{margin-top:15px}.mobile-links{display:none}
@media(max-width:850px){.nav>a:not(.primary){display:none}.hero{display:flex;flex-direction:column;padding-top:20px;gap:16px}.hero-actions{display:flex;gap:12px}.orbit{order:2!important;max-width:480px;width:100%;margin:12px auto!important}.hero h1{font-size:clamp(30px,6vw,48px)}.world-inner{grid-template-columns:1fr;padding:25px 20px}.apps{grid-template-columns:repeat(3,1fr)}.identity{grid-template-columns:auto 1fr}.id-action{grid-column:1/-1}.id-action .primary{width:100%}.footer{grid-template-columns:1fr 1fr 1fr}.footer>div:first-child{grid-column:1/-1}}@media(max-width:560px){.wrap{width:min(100% - 22px,1180px)}.top{min-height:72px}.brand{font-size:19px}.brand small{display:none}.nav .primary{padding:0 14px;min-height:42px}.hero{gap:20px;min-height:auto;padding:35px 0}.tagline{font-size:21px}.intro{font-size:15px}.hero-actions>*{width:100%}.benefits{gap:12px 18px}.orbit{aspect-ratio:1;transform:scale(.96)}.core{width:116px;font-size:50px}.planet{width:78px;font-size:9px}.planet i{font-size:27px}.ph{left:3%}.pe{right:1%}.pf{bottom:0;left:10%}.px{bottom:0;right:1%}.welcome{padding:17px;align-items:flex-start}.welcome .primary{display:none}.world{min-height:500px}.world-inner{min-height:500px;display:flex;flex-direction:column;align-items:stretch}.world-copy{width:100%}.apps{margin-top:auto;grid-template-columns:repeat(3,1fr)}.app{min-height:94px;font-size:10px}.identity{padding:22px;grid-template-columns:1fr;text-align:left}.shield{width:60px;height:60px}.footer{grid-template-columns:1fr 1fr}.footer>div:first-child{grid-column:1/-1}}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;transition:none!important}}
@media(max-width:560px){.planet{overflow:hidden}.planet span{display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.05;font-size:8px}.planet .label{display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.05;font-size:8px}.planet .label i{margin-bottom:2px}.planet{width:82px;height:82px}.planet .label br{display:block}.planet.px span{font-size:6.8px;letter-spacing:-.03em}}




/* Beyond OS 2.1 vector hero: additive overrides preserve the existing page CSS. */
.ecosystem-svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible;z-index:0;pointer-events:none;contain:paint}.orbit>.planet,.orbit>.orbit-copy{z-index:2}.svg-orbits use{vector-effect:non-scaling-stroke}.svg-gateway{transform-box:fill-box;transform-origin:center;animation:gateway-breathe 8s ease-in-out infinite;will-change:opacity}.svg-atom{transform-box:fill-box;transform-origin:center;animation:atom-drift 44s linear infinite;will-change:transform}.svg-atom-particles{will-change:transform}.svg-sheen{animation:sheen-pulse 6.8s ease-in-out infinite;will-change:opacity}.svg-connections path{stroke-dasharray:7 13;animation:connection-glow 6s ease-in-out infinite alternate;will-change:opacity}.svg-connections path:nth-child(2){animation-delay:-1.5s}.svg-connections path:nth-child(3){animation-delay:-3s}.svg-connections path:nth-child(4){animation-delay:-4.5s}.svg-connections path:nth-child(5){animation-delay:-6s}@keyframes gateway-breathe{0%,100%{opacity:.92}50%{opacity:1}}@keyframes atom-drift{to{transform:rotate(360deg)}}@keyframes sheen-pulse{0%,65%,100%{opacity:.13}78%{opacity:.34}}@keyframes connection-glow{0%{opacity:.22}100%{opacity:.78}}.svg-orbit-track{transform-box:view-box;transform-origin:360px 306px;will-change:transform}.track-1{animation:orbit-spin-1 22s linear infinite}.track-2{animation:orbit-spin-2 28s linear infinite reverse}.track-3{animation:orbit-spin-3 34s linear infinite}.track-4{animation:orbit-spin-4 40s linear infinite reverse}@keyframes orbit-spin-1{to{transform:rotate(360deg)}}@keyframes orbit-spin-2{to{transform:rotate(-360deg)}}@keyframes orbit-spin-3{to{transform:rotate(360deg)}}@keyframes orbit-spin-4{to{transform:rotate(-360deg)}}html[data-theme="light"] .ecosystem-svg #gatewaySurface stop:first-child{stop-color:#ffffff}html[data-theme="light"] .ecosystem-svg #gatewaySurface stop:nth-child(2){stop-color:#eceefe}html[data-theme="light"] .ecosystem-svg #gatewaySurface stop:last-child{stop-color:#dfe3f7}html[data-theme="light"] .svg-ambient circle{opacity:.05}.svg-nucleus circle{filter:drop-shadow(0 0 10px rgba(168,85,247,.55))}html[data-theme="light"] .svg-nucleus circle{filter:drop-shadow(0 0 6px rgba(124,58,237,.35))}@media(prefers-reduced-motion:reduce){.svg-gateway,.svg-atom,.svg-atom-particles,.svg-sheen,.svg-connections path,.svg-orbit-track{animation:none!important}.svg-particles{display:none}}@media(max-width:560px){.ecosystem-svg{inset:2% -2% -2%;width:104%;height:100%}.svg-connections path{animation:none!important;opacity:.65}.svg-particles{display:block!important}.theme-bg-particle{filter:none!important}}
.root-live-guide{display:grid;grid-template-columns:repeat(2,minmax(0,1fr)) auto;gap:10px;align-items:stretch;margin:10px 0 4px}.root-live-guide>div,.root-live-guide>a{display:flex;flex-direction:column;justify-content:center;min-height:82px;padding:13px 15px;border-radius:14px;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.055);text-decoration:none;color:#fff}.root-live-guide b{font-size:12px}.root-live-guide span{margin-top:5px;font-weight:850}.root-live-guide small{margin-top:3px;color:#aeb4c7}.root-live-guide>a{font-weight:850;color:#d7caff}@media(max-width:760px){.root-live-guide{grid-template-columns:1fr}.root-live-guide>a{min-height:52px}}

/* Give the hero message room to breathe beside the connected ecosystem. */
@media (min-width: 851px) {
  .home-page .hero-intro h1 { font-size: clamp(44px, 5vw, 70px); line-height: .98; margin-bottom: 20px; }
  .home-page .hero-intro .tagline { font-size: clamp(19px, 2vw, 23px); }
}
.footer-notice { max-width: 34ch; color: #aeb6c9; font-size: 12px; line-height: 1.5; }
/* 2.2 hero scale refinement */
@media(min-width:851px){.hero{min-height:640px;grid-template-columns:1fr 1fr;gap:48px;padding:52px 0 64px}.orbit{width:100%;max-width:580px;margin:0 auto}.hero h1{font-size:clamp(46px,5.4vw,76px);line-height:.95;max-width:100%;overflow-wrap:break-word}.core{width:170px}.planet{width:116px}}

/* Give the hero message room to breathe beside the connected ecosystem. */
@media (min-width: 851px) {
  .home-page .hero-intro h1 { font-size: clamp(44px, 5vw, 70px); line-height: .98; margin-bottom: 20px; }
  .home-page .hero-intro .tagline { font-size: clamp(19px, 2vw, 23px); }
}
.footer-notice { max-width: 34ch; color: #aeb6c9; font-size: 12px; line-height: 1.5; }


html[data-theme="sunset"]{background:#1a0d24}html[data-theme="sunset"] body{color:#fff7f2;background:radial-gradient(circle at 76% 8%,rgba(255,111,97,.30),transparent 30%),radial-gradient(circle at 20% 34%,rgba(255,179,71,.18),transparent 35%),linear-gradient(180deg,#32113d 0%,#1d102b 46%,#0d1021 100%)}html[data-theme="sunset"] .brand small,html[data-theme="sunset"] .intro,html[data-theme="sunset"] .world p,html[data-theme="sunset"] .identity p{color:#f2c9c1}html[data-theme="sunset"] .login-btn,html[data-theme="sunset"] .ghost,html[data-theme="sunset"] .theme-toggle{border-color:rgba(255,220,190,.28);background:rgba(83,34,66,.48)}html[data-theme="sunset"] .core{background:radial-gradient(circle at 40% 35%,#fff0c6,#ff8a72 58%,#8f3b73);box-shadow:0 0 0 12px rgba(255,151,98,.09),0 0 52px rgba(255,96,108,.55),inset 0 0 35px rgba(255,222,170,.55)}html[data-theme="sunset"] .planet{background:rgba(70,25,60,.92);border-color:rgba(255,190,160,.30)}html[data-theme="sunset"] .world:before{background:linear-gradient(90deg,rgba(39,12,35,.95),rgba(54,17,46,.72) 42%,rgba(255,126,84,.12) 78%,rgba(36,14,44,.68))}html[data-theme="sunset"] .app{background:rgba(45,18,47,.78);border-color:rgba(255,207,176,.18)}html[data-theme="sunset"] .footer{border-color:rgba(255,210,183,.14);color:#d5aeb0}html[data-theme="sunset"] .footer h4{color:#ffe6dc}


/* Hero copy and atom share each edition palette. */
html[data-theme="winter"] .home-page { --hero-tone-1: #c9f8ff; --hero-tone-2: #71c5ff; --hero-tone-3: #b5d8ff; }
html[data-theme="winter"] .home-page .hero-intro h1 .h { color: #c9f8ff !important; }
html[data-theme="winter"] .home-page .hero-intro h1 .e { color: #98e9fa !important; }
html[data-theme="winter"] .home-page .hero-intro h1 .f { color: #71c5ff !important; }
html[data-theme="winter"] .home-page .hero-intro h1 .x { color: #a8edec !important; }
html[data-theme="winter"] .home-page .hero-intro h1 .s { color: #b5d8ff !important; }
html[data-theme="winter"] .home-page .hero-intro .tagline { color: #f0fbff; }
html[data-theme="winter"] .home-page .hero-intro .intro { color: #bed8e7 !important; }
html[data-theme="winter"] .home-page :is(.hero-kicker, .orbit-copy span) { color: #c9f8ff; }
html[data-theme="winter"] .home-page .hero-kicker::before { background: #71c5ff; box-shadow: 0 0 14px #71c5ff; }
html[data-theme="winter"] .home-page .ecosystem-svg .svg-atom { stroke: url(#atomStrokeEdition) !important; filter: drop-shadow(0 0 8px #71c5ff80) !important; }
html[data-theme="winter"] .home-page .ecosystem-svg .svg-nucleus path { stroke: #c9f8ff !important; filter: drop-shadow(0 0 6px #71c5ff80) !important; }
html[data-theme="ocean"] .home-page { --hero-tone-1: #73e6d2; --hero-tone-2: #53c5e8; --hero-tone-3: #b0e5ff; }
html[data-theme="ocean"] .home-page .hero-intro h1 .h { color: #73e6d2 !important; }
html[data-theme="ocean"] .home-page .hero-intro h1 .e { color: #a4f4eb !important; }
html[data-theme="ocean"] .home-page .hero-intro h1 .f { color: #53c5e8 !important; }
html[data-theme="ocean"] .home-page .hero-intro h1 .x { color: #67b5fa !important; }
html[data-theme="ocean"] .home-page .hero-intro h1 .s { color: #b0e5ff !important; }
html[data-theme="ocean"] .home-page .hero-intro .tagline { color: #edfcff; }
html[data-theme="ocean"] .home-page .hero-intro .intro { color: #b1d2df !important; }
html[data-theme="ocean"] .home-page :is(.hero-kicker, .orbit-copy span) { color: #73e6d2; }
html[data-theme="ocean"] .home-page .hero-kicker::before { background: #53c5e8; box-shadow: 0 0 14px #53c5e8; }
html[data-theme="ocean"] .home-page .ecosystem-svg .svg-atom { stroke: url(#atomStrokeEdition) !important; filter: drop-shadow(0 0 8px #53c5e880) !important; }
html[data-theme="ocean"] .home-page .ecosystem-svg .svg-nucleus path { stroke: #73e6d2 !important; filter: drop-shadow(0 0 6px #53c5e880) !important; }
html[data-theme="sunset"] .home-page { --hero-tone-1: #f9b5a0; --hero-tone-2: #e9a3df; --hero-tone-3: #c9b0ff; }
html[data-theme="sunset"] .home-page .hero-intro h1 .h { color: #f9b5a0 !important; }
html[data-theme="sunset"] .home-page .hero-intro h1 .e { color: #ffcc96 !important; }
html[data-theme="sunset"] .home-page .hero-intro h1 .f { color: #e9a3df !important; }
html[data-theme="sunset"] .home-page .hero-intro h1 .x { color: #ff83bb !important; }
html[data-theme="sunset"] .home-page .hero-intro h1 .s { color: #c9b0ff !important; }
html[data-theme="sunset"] .home-page .hero-intro .tagline { color: #fff3f5; }
html[data-theme="sunset"] .home-page .hero-intro .intro { color: #e4c0d2 !important; }
html[data-theme="sunset"] .home-page :is(.hero-kicker, .orbit-copy span) { color: #f9b5a0; }
html[data-theme="sunset"] .home-page .hero-kicker::before { background: #e9a3df; box-shadow: 0 0 14px #e9a3df; }
html[data-theme="sunset"] .home-page .ecosystem-svg .svg-atom { stroke: url(#atomStrokeEdition) !important; filter: drop-shadow(0 0 8px #e9a3df80) !important; }
html[data-theme="sunset"] .home-page .ecosystem-svg .svg-nucleus path { stroke: #f9b5a0 !important; filter: drop-shadow(0 0 6px #e9a3df80) !important; }
html[data-theme="dark"] .home-page { --hero-tone-1: #c7a2ff; --hero-tone-2: #a99bff; --hero-tone-3: #b9c9ff; }
html[data-theme="dark"] .home-page .hero-intro h1 .h { color: #c7a2ff !important; }
html[data-theme="dark"] .home-page .hero-intro h1 .e { color: #e3beff !important; }
html[data-theme="dark"] .home-page .hero-intro h1 .f { color: #a99bff !important; }
html[data-theme="dark"] .home-page .hero-intro h1 .x { color: #f0a0dc !important; }
html[data-theme="dark"] .home-page .hero-intro h1 .s { color: #b9c9ff !important; }
html[data-theme="dark"] .home-page .hero-intro .tagline { color: #f5efff; }
html[data-theme="dark"] .home-page .hero-intro .intro { color: #c9bddf !important; }
html[data-theme="dark"] .home-page :is(.hero-kicker, .orbit-copy span) { color: #c7a2ff; }
html[data-theme="dark"] .home-page .hero-kicker::before { background: #a99bff; box-shadow: 0 0 14px #a99bff; }
html[data-theme="dark"] .home-page .ecosystem-svg .svg-atom { stroke: url(#atomStrokeEdition) !important; filter: drop-shadow(0 0 8px #a99bff80) !important; }
html[data-theme="dark"] .home-page .ecosystem-svg .svg-nucleus path { stroke: #c7a2ff !important; filter: drop-shadow(0 0 6px #a99bff80) !important; }
html[data-theme="sentinel"] .home-page { --hero-tone-1: #ff9a9f; --hero-tone-2: #ff7784; --hero-tone-3: #e0b5c2; }
html[data-theme="sentinel"] .home-page .hero-intro h1 .h { color: #ff9a9f !important; }
html[data-theme="sentinel"] .home-page .hero-intro h1 .e { color: #ffc0ab !important; }
html[data-theme="sentinel"] .home-page .hero-intro h1 .f { color: #ff7784 !important; }
html[data-theme="sentinel"] .home-page .hero-intro h1 .x { color: #f5a2bd !important; }
html[data-theme="sentinel"] .home-page .hero-intro h1 .s { color: #e0b5c2 !important; }
html[data-theme="sentinel"] .home-page .hero-intro .tagline { color: #fff0f1; }
html[data-theme="sentinel"] .home-page .hero-intro .intro { color: #deb8c0 !important; }
html[data-theme="sentinel"] .home-page :is(.hero-kicker, .orbit-copy span) { color: #ff9a9f; }
html[data-theme="sentinel"] .home-page .hero-kicker::before { background: #ff7784; box-shadow: 0 0 14px #ff7784; }
html[data-theme="sentinel"] .home-page .ecosystem-svg .svg-atom { stroke: url(#atomStrokeEdition) !important; filter: drop-shadow(0 0 8px #ff778480) !important; }
html[data-theme="sentinel"] .home-page .ecosystem-svg .svg-nucleus path { stroke: #ff9a9f !important; filter: drop-shadow(0 0 6px #ff778480) !important; }


/* Color gathers at the keyhole while its original outline stays visible. */
.orbit .keyhole-flux {
  fill: none;
  stroke: currentColor;
  stroke-width: 3;
  stroke-linecap: round;
  stroke-linejoin: round;
  filter: drop-shadow(0 0 7px currentColor);
  animation: keyhole-flux-pulse 8s ease-in-out infinite;
  pointer-events: none;
}
@keyframes keyhole-flux-pulse {
  0%, 100% { color: #4ade80; opacity: .24; }
  18% { color: #ffbe38; opacity: .72; }
  36% { color: #4da2ff; opacity: .46; }
  54% { color: #ff5c98; opacity: .72; }
  72% { color: #b89eff; opacity: .46; }
  88% { color: #c9f8ff; opacity: .82; }
}
@media (prefers-reduced-motion: reduce) {
  .orbit .keyhole-flux { display: none; }
}
.orbit .hero-atom-motion { transform-box: view-box; transform-origin: 0 0; }
.orbit .hero-atom-motion .svg-atom { animation: none !important; }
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
.benefits{display:none}.division-icon{display:block;width:40px;height:40px;margin:0 auto 4px}.division-icon svg,.world-icon svg{display:block;width:100%;height:100%;fill:none;stroke:currentColor;stroke-width:2.35;stroke-linecap:round;stroke-linejoin:round}.world-icon svg{width:34px;height:34px}.orbit-copy{position:absolute;top:0.5%;left:50%;transform:translateX(-50%);width:auto;max-width:360px;text-align:center;z-index:3;pointer-events:none}.orbit-copy strong{display:block;font-size:12px;letter-spacing:.08em;color:#dce1f2}.orbit-copy span{display:block;margin-top:5px;color:#a99cff;font-size:11px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.ring{opacity:.7;aspect-ratio:1.68/1;animation:ring-orbit 46s linear infinite}.ring.r2{opacity:.66;animation-duration:62s;animation-direction:reverse}.planet{transition:background .25s ease,box-shadow .25s ease}.planet:hover,.planet:focus-visible{background:rgba(13,18,35,.97);box-shadow:0 0 46px currentColor;z-index:5}.planet em{display:block;max-height:0;opacity:0;overflow:hidden;font-size:10px;font-style:normal;letter-spacing:.08em;transition:max-height .25s ease,opacity .25s ease,margin .25s ease}.planet:hover em,.planet:focus-visible em{max-height:18px;opacity:1;margin-top:3px}.welcome{box-shadow:0 18px 50px rgba(42,21,105,.32),inset 0 1px rgba(255,255,255,.12)}.welcome-bits,.id-action small{color:#ffe17a!important;font-weight:900}.core .atom{animation:atom-float 7s ease-in-out infinite}.core .atom b{animation:keyhole-pulse 5.8s ease-in-out infinite}@keyframes ring-orbit{to{transform:rotate(360deg)}}@keyframes atom-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}@keyframes keyhole-pulse{0%,72%,100%{box-shadow:0 0 0 6px rgba(90,70,255,.12),0 0 30px #8a61ff}84%{box-shadow:0 0 0 9px rgba(90,70,255,.16),0 0 48px #b174ff}}@media(prefers-reduced-motion:reduce){.ring,.core .atom,.core .atom b{animation:none!important}}@media(max-width:560px){.orbit-copy{top:0}.orbit-copy strong{font-size:10px}.orbit-copy span{font-size:9px}.division-icon{width:28px;height:28px}.planet em{display:none}}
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

.home-page .orbit:before {
  display: none !important;
}

.orbit .planet {
  user-select: none;
  -webkit-user-select: none;
  backdrop-filter: blur(8px) saturate(115%);
  -webkit-backdrop-filter: blur(8px) saturate(115%);
  background: radial-gradient(circle at 50% 45%, rgba(25, 33, 57, 0.96), rgba(9, 13, 28, 0.98)) !important;
  border: 1px solid color-mix(in srgb, currentColor 68%, rgba(255, 255, 255, 0.18)) !important;
  box-shadow:
    0 12px 24px -8px rgba(0, 0, 0, 0.68),
    0 0 12px -4px color-mix(in srgb, currentColor 22%, transparent) !important;
  transition: transform 0.24s ease,
              box-shadow 0.28s ease,
              background 0.28s ease,
              border-color 0.28s ease !important;
}

.orbit .planet.ph { color: #51db78 !important; --pillar-accent: #51db78; }
.orbit .planet.pe { color: #ffbe38 !important; --pillar-accent: #ffbe38; }
.orbit .planet.pf { color: #4da2ff !important; --pillar-accent: #4da2ff; }
.orbit .planet.px { color: #ff5c98 !important; --pillar-accent: #ff5c98; }
.orbit .planet.ps { color: #b89eff !important; --pillar-accent: #b89eff; }

.orbit .planet:hover,
.orbit .planet:focus-visible,
.orbit .planet:active {
  transform: translate(-50%, -50%) translateY(-5px) scale(1.07) !important;
  background: radial-gradient(circle at 50% 40%, rgba(39, 49, 78, 0.98), rgba(12, 17, 34, 0.99)) !important;
  box-shadow:
    0 16px 28px -8px rgba(0, 0, 0, 0.76),
    0 0 0 2px color-mix(in srgb, currentColor 22%, transparent),
    0 0 28px 1px color-mix(in srgb, currentColor 65%, transparent) !important;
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
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.72) !important;
}

@media (min-width: 561px) {
  .orbit .planet.px > span {
    font-size: clamp(8px, 1vw, 9.5px) !important;
    letter-spacing: .035em !important;
  }
}

.orbit .planet .division-icon {
  display: block !important;
  width: 36px !important;
  height: 36px !important;
  margin: 0 auto 4px !important;
  color: var(--pillar-accent, currentColor) !important;
  filter: none !important;
  transition: transform 0.28s ease;
}

.orbit .planet:hover .division-icon,
.orbit .planet:focus-visible .division-icon,
.orbit .planet:active .division-icon {
  transform: scale(1.1);
  filter: drop-shadow(0 0 5px color-mix(in srgb, currentColor 55%, transparent)) !important;
}

.home-page .hero h1 > span:hover,
.home-page:has(.planet.ph:hover, .planet.ph:focus-visible, .planet.ph:active) .hero h1 .h,
.home-page:has(.planet.pe:hover, .planet.pe:focus-visible, .planet.pe:active) .hero h1 .e,
.home-page:has(.planet.pf:hover, .planet.pf:focus-visible, .planet.pf:active) .hero h1 .f,
.home-page:has(.planet.px:hover, .planet.px:focus-visible, .planet.px:active) .hero h1 .x,
.home-page:has(.planet.ps:hover, .planet.ps:focus-visible, .planet.ps:active) .hero h1 .s {
  filter: drop-shadow(0 0 14px currentColor);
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

@media(max-width:560px){
  .hero .orbit .planet span,
  .hero .orbit .planet .label{font-size:0!important}
  .hero .orbit .planet em,
  .hero .orbit .planet:hover em,
  .hero .orbit .planet:focus-visible em{display:none!important}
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

@media (max-width: 560px) {
  .hero-atom-size { transform: scale(1.32); transform-origin: 0 0; transform-box: view-box; }
}
.orbit .hero-atom-motion .svg-atom { transform-box: view-box; transform-origin: 0 0; }
/* Center Hero SVG Atom & Nucleus for All 7 Themes */
html[data-theme="winter"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeWinter) !important; }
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

html[data-theme="light"] .ecosystem-svg .svg-atom { stroke: url(#atomStrokeLight) !important; filter: drop-shadow(0 0 2px #475d70) drop-shadow(0 0 8px rgba(212, 243, 255, .75)) !important; }
html[data-theme="light"] .home-page .ecosystem-svg .svg-nucleus path {
  fill: none;
  stroke: #fff !important;
  filter: drop-shadow(0 0 2px #354b5d) drop-shadow(0 0 6px rgba(236, 249, 255, .8)) !important;
}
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
@media(max-width:760px){
  .home-page #beyond-os-shell .bos-logo-mark{width:44px;height:44px;min-width:44px;flex-basis:44px}
  .home-page #beyond-os-shell .bos-home .bos-logo-mark img{width:54px;height:54px;max-width:none}
}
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
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="phone.beyondimagination"] { border-bottom-color: #ef4444 !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/academy/"] { border-bottom-color: #ffd16b !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/beyond-tv/"] { border-bottom-color: #f2469d !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/beyond-games/"] { border-bottom-color: #a855f7 !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="host.beyondimagination"] { border-bottom-color: #86e9ca !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/ai/"] { border-bottom-color: #fbbf24 !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="os.beyondimagination"] { border-bottom-color: #83a7ff !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="/beyond-market/"] { border-bottom-color: #448cff !important; }
:is(.nav-dropdown .nav-trigger, .vps-dropdown .vps-nav-link, .site-header .nav > a)[href*="release-notes.php"] { border-bottom-color: #51db78 !important; }

:is(.nav-dropdown .nav-trigger, .site-header .nav > a)[href*="phone.beyondimagination"]:hover { box-shadow: 0 3px 8px rgba(239, 68, 68, 0.4) !important; }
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
.nav-dropdown-menu,.vps-dropdown-menu{position:absolute;top:calc(100% + 4px);left:50%;transform:translateX(-50%) translateY(4px);min-width:270px;max-height:calc(100vh - 110px);overflow-y:auto;background:#fff;border:1px solid #e7ded5;border-radius:14px;box-shadow:0 18px 45px rgba(28,25,23,.18),0 2px 10px rgba(0,0,0,.06);padding:7px;display:flex;flex-direction:column;gap:3px;opacity:0;visibility:hidden;pointer-events:none;transition:opacity .22s ease,transform .22s ease,visibility .22s ease;transition-delay:.08s;z-index:1000}
/* Invisible hover bridge connecting trigger to dropdown */
.nav-dropdown-menu::after,.vps-dropdown-menu::after{content:'';position:absolute;top:-16px;left:0;right:0;height:16px;background:transparent}
.nav-dropdown:hover .nav-dropdown-menu,
.nav-dropdown:focus-within .nav-dropdown-menu,
.vps-dropdown:hover .vps-dropdown-menu,
.vps-dropdown:focus-within .vps-dropdown-menu,
.nav-dropdown-menu:hover,
.vps-dropdown-menu:hover{
  opacity:1;visibility:visible;pointer-events:auto;transform:translateX(-50%) translateY(0);transition-delay:0s;
}
.nav-dropdown.align-left .nav-dropdown-menu{left:0;transform:translateY(4px)}
.nav-dropdown.align-right .nav-dropdown-menu{left:auto;right:0;transform:translateY(4px)}
.nav-dropdown.align-left:hover .nav-dropdown-menu,.nav-dropdown.align-left:focus-within .nav-dropdown-menu,.nav-dropdown.align-left .nav-dropdown-menu:hover{transform:translateY(0)}
.nav-dropdown.align-right:hover .nav-dropdown-menu,.nav-dropdown.align-right:focus-within .nav-dropdown-menu,.nav-dropdown.align-right .nav-dropdown-menu:hover{transform:translateY(0)}
.nav-dropdown-menu::before,.vps-dropdown-menu::before{content:'';position:absolute;top:-6px;left:50%;transform:translateX(-50%) rotate(45deg);width:10px;height:10px;background:#fff;border-left:1px solid #e7ded5;border-top:1px solid #e7ded5}
.nav-dropdown.align-left .nav-dropdown-menu::before{left:24px;transform:rotate(45deg)}
.nav-dropdown.align-right .nav-dropdown-menu::before{left:auto;right:24px;transform:rotate(45deg)}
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
  contain: layout style paint;
  will-change: transform, opacity;
}

/* 1. Fall Theme: Falling Leaves */
html[data-theme="fall"] .bg-particle-fall {
  font-size: clamp(16px, 2.2vw, 28px);
  animation: fall-leaf-anim var(--dur, 12s) ease-in-out infinite var(--delay, 0s);
  text-shadow: 0 2px 8px rgba(180, 80, 20, 0.45);
}
@keyframes fall-leaf-anim {
  0% { transform: translateY(-10vh) rotate(0deg) translateX(0); opacity: 0; }
  12% { opacity: 0.85; }
  88% { opacity: 0.85; }
  100% { transform: translateY(108vh) rotate(420deg) translateX(90px); opacity: 0; }
}

/* 2. Winter Theme: Snowfall */
html[data-theme="winter"] .bg-particle-winter {
  font-size: clamp(14px, 1.9vw, 24px);
  color: #e0f2fe;
  animation: winter-snow-anim var(--dur, 10s) linear infinite var(--delay, 0s);
  text-shadow: 0 0 8px rgba(186, 230, 253, 0.7);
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
  animation: forest-tree-sway-anim var(--dur, 8s) ease-in-out infinite var(--delay, 0s);
  text-shadow: 0 0 14px rgba(34, 197, 94, 0.3);
  opacity: 0.88;
}
html[data-theme="forest"] .bg-particle-forest-spore {
  font-size: clamp(12px, 1.5vw, 18px);
  animation: forest-spore-anim var(--dur, 11s) ease-in-out infinite var(--delay, 0s);
  text-shadow: 0 0 10px rgba(74, 222, 128, 0.65);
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
  font-size: clamp(14px, 2vw, 26px);
  animation: ocean-bubble-anim var(--dur, 9s) ease-in-out infinite var(--delay, 0s);
  text-shadow: 0 0 10px rgba(56, 189, 248, 0.65);
}
@keyframes ocean-bubble-anim {
  0% { transform: translateY(105vh) translateX(0) scale(0.5); opacity: 0; }
  15% { opacity: 0.85; }
  85% { opacity: 0.85; }
  100% { transform: translateY(-10vh) translateX(-38px) scale(1.25); opacity: 0; }
}

/* 5. Sunset Theme: Floating Embers */
html[data-theme="sunset"] .bg-particle-sunset {
  font-size: clamp(12px, 1.6vw, 20px);
  animation: sunset-ember-anim var(--dur, 10s) ease-in-out infinite var(--delay, 0s);
  text-shadow: 0 0 12px rgba(251, 146, 60, 0.85);
}
@keyframes sunset-ember-anim {
  0% { transform: translateY(105vh) translateX(0) scale(0.6); opacity: 0; }
  20% { opacity: 0.9; }
  80% { opacity: 0.9; }
  100% { transform: translateY(-10vh) translateX(-45px) scale(1.3); opacity: 0; }
}

/* 6. Dark Theme: Twinkling Stars */
html[data-theme="dark"] .bg-particle-dark {
  font-size: clamp(12px, 1.8vw, 22px);
  animation: dark-star-anim var(--dur, 6s) ease-in-out infinite var(--delay, 0s);
  text-shadow: 0 0 8px rgba(255, 255, 255, 0.85), 0 0 14px rgba(168, 85, 247, 0.65);
}
@keyframes dark-star-anim {
  0%, 100% { transform: scale(0.65); opacity: 0.22; }
  50% { transform: scale(1.25); opacity: 0.95; }
}

/* 7. Light Theme: Floating Clouds */
html[data-theme="light"] .bg-particle-light {
  font-size: clamp(28px, 4vw, 55px);
  animation: light-cloud-anim var(--dur, 26s) linear infinite var(--delay, 0s);
  text-shadow: 0 4px 14px rgba(100, 116, 139, 0.15);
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
body.home-page > .site-header,
body.home-page > .mobile-drawer,
body.home-page > .mobile-drawer-backdrop {
  display: none !important;
}
body.home-page > .top.site-header {
  display: none !important;
}
</style>

<style>
/* Edition materials for the five pillar planets. */
html[data-theme="forest"] .home-page {
  --planet-surface: radial-gradient(ellipse at 28% 16%, #809b754a, transparent 48%), linear-gradient(145deg, #25473b, #0b241d 65%, #071b15);
  --planet-trim: #c4a96b; --planet-reflection: #d3e6cb;
}
html[data-theme="winter"] .home-page {
  --planet-surface: radial-gradient(ellipse at 26% 14%, #ecfcff80, transparent 52%), linear-gradient(145deg, #406d87, #173b59 60%, #122a43);
  --planet-trim: #a9edff; --planet-reflection: #e8fcff;
}
html[data-theme="ocean"] .home-page {
  --planet-surface: repeating-linear-gradient(0deg, transparent 0 18px, #46dbd90b 19px 20px), repeating-linear-gradient(90deg, transparent 0 18px, #46dbd90b 19px 20px), linear-gradient(145deg, #154d55, #072932 65%, #041b24);
  --planet-trim: #42d9d0; --planet-reflection: #9af5ef;
}
html[data-theme="sunset"] .home-page {
  --planet-surface: linear-gradient(135deg, #df9b792e, transparent 40%, #dc70ad1a 70%), radial-gradient(ellipse at 30% 20%, #693f60, #301a36 65%, #211025);
  --planet-trim: #df9b87; --planet-reflection: #ffd0bc;
}
html[data-theme="dark"] .home-page {
  --planet-surface: linear-gradient(150deg, #b6a5ef30, transparent 30%, #00000080 48%, #7767b522 53%, transparent 75%), radial-gradient(circle at 35% 20%, #323047, #11101b 65%, #07080f);
  --planet-trim: #a584ff; --planet-reflection: #dbcfff;
}
html[data-theme="sentinel"] .home-page {
  --planet-surface: repeating-linear-gradient(135deg, #ffffff04 0 1px, transparent 1px 5px), linear-gradient(145deg, #3e3036, #17191f 50%, #101116);
  --planet-trim: #cf4056; --planet-reflection: #e4b5bb;
}
html:is([data-theme="forest"], [data-theme="winter"], [data-theme="ocean"], [data-theme="sunset"], [data-theme="dark"], [data-theme="sentinel"]) .home-page .orbit .planet {
  background: var(--planet-surface) !important;
  border: 1px solid var(--pillar-accent) !important;
  box-shadow: inset 0 2px 2px color-mix(in srgb, var(--planet-reflection) 32%, transparent),
    inset 0 -8px 18px #00000040, inset 0 0 0 4px color-mix(in srgb, var(--planet-trim) 18%, transparent),
    0 10px 22px -8px #000000a0 !important;
}
html:is([data-theme="forest"], [data-theme="winter"], [data-theme="ocean"], [data-theme="sunset"], [data-theme="dark"], [data-theme="sentinel"]) .home-page .orbit .planet:is(:hover, :focus-visible, :active) {
  box-shadow: inset 0 2px 3px color-mix(in srgb, var(--planet-reflection) 52%, transparent),
    inset 0 0 0 4px color-mix(in srgb, var(--planet-trim) 32%, transparent),
    0 12px 26px -8px #000000b0,
    0 0 22px color-mix(in srgb, var(--pillar-accent) 48%, transparent) !important;
}
</style>
</head>
<body class="home-page"<?= $signedIn ? '' : ' data-theme-slideshow' ?>>
<div id="theme-animated-bg" class="theme-animated-bg" aria-hidden="true"></div>
<header class="top wrap site-header">
    <a class="brand" href="./"><b class="brand-atom" aria-hidden="true"><img src="/assets/images/bos-logo-mark.svg?v=20261102-orbit-2" alt="" width="34" height="34"></b>BEYOND <span>IMAGINATION</span><small>TECHNOLOGY · BIT</small></a>
    <nav class="nav" aria-label="Primary navigation">
          <!-- 0. Phone -->
          <div class="nav-dropdown align-left">
            <a href="/beyond-phone/" class="nav-trigger" aria-haspopup="true">Phone <span class="nav-arrow" aria-hidden="true">▾</span></a>
            <div class="nav-dropdown-menu" role="menu">
              <a href="/beyond-phone/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">📞</span><span class="nav-item-text"><strong>Beyond Phone Softphone</strong><small>CAN West Gateway · +1 (604) 258-6909</small></span></a>
              <a href="/beyond-messages/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">💬</span><span class="nav-item-text"><strong>Beyond Messages (SMS)</strong><small>2-way carrier texting &amp; inbox</small></span></a>
              <a href="/beyond-market/numbers/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🔢</span><span class="nav-item-text"><strong>Virtual Numbers ($1/mo)</strong><small>604 CAN West &amp; regional expansion</small></span></a>
              <a href="/beyond-market/esim/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">🌐</span><span class="nav-item-text"><strong>MegaeSIM Data Plans</strong><small>Instant 5G travel eSIMs</small></span></a>
              <a href="/beyond-market/phones/" class="nav-dropdown-item" role="menuitem"><span class="nav-item-icon">📱</span><span class="nav-item-text"><strong>Buy &amp; Sell Phones</strong><small>Certified iPhones &amp; Androids</small></span></a>
            </div>
          </div>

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

          <!-- 4. VPN (Terracotta Pill) -->
          <div class="nav-dropdown">
            <a href="https://host.beyondimagination.co.technology/vpn.php" class="nav-trigger" aria-haspopup="true">VPN <span class="nav-arrow" aria-hidden="true">▾</span></a>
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
      <a href="/beyond-phone/">📞 Phone (CAN West)</a>
      <a href="/beyond-messages/">💬 Messages (SMS)</a>
      <a href="/academy/">🎓 Academy</a>
      <a href="/beyond-tv/">📺 TV</a>
      <a href="/beyond-games/">🕹️ Games</a>
      <a href="https://host.beyondimagination.co.technology/">☁️ VPS Cloud Desktop</a>
      <a href="/ai/">⚡ AI Platform</a>
      <a href="https://os.beyondimagination.co.technology/">💿 BIT OS</a>
      <a href="/beyond-market/">🛍️ Market</a>
      <a href="/release-notes.php">📰 What’s New</a>
    </nav>
    <a class="primary" href="/beyond-apps/">Open Beyond Apps</a>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:12px;">
      <label class="mobile-currency" style="margin:0;">Display currency <span class="currency-picker"><span aria-hidden="true">BIT$</span><select id="mobileCurrency" aria-label="Display currency"><option value="BITS">BIT$</option><option value="USD">USD</option><option value="CAD">CAD</option></select></span></label>
    </div>
</aside>
<main>
<?php $additionalHeroEditions = ['fall' => 'Academy', 'ocean' => 'Cyber', 'sunset' => 'Creator', 'dark' => 'Gaming', 'sentinel' => 'Sentinel']; ?>
<section class="hero wrap">
    <div class="hero-intro">
        <div class="hero-copy-text">
            <span class="hero-kicker">Connected apps · BIT OS in development</span>
            <h1><span class="h">Health.</span><span class="e">Education.</span><span class="f">Wallet.</span><span class="x">Entertainment.</span><span class="s">Protection.</span></h1>
            <p class="tagline">Live. Learn. Earn. Explore. Protect.</p>
            <p class="intro">Useful apps for wellness, learning, creator commerce, entertainment and digital protection—connected through Beyond ID. BIT OS is the planned operating-environment layer for home, learning, creating and organizational work.</p>
        </div>
        <div class="hero-actions desktop-actions">
            <div class="hero-action-buttons">
                <a class="primary hero-home-button" data-bitos-flavour="Home" data-bitos-label="Home" href="/beyond-webs/api/session.php?action=access-ticket&amp;flavour=Home&amp;redirect=1">Open BIT OS Home &nbsp;→</a><a class="primary hero-core-button" data-bitos-flavour="Core" data-bitos-label="Core" href="/beyond-webs/api/session.php?action=access-ticket&amp;flavour=Core&amp;redirect=1">Open BIT OS Core &nbsp;→</a><a class="primary hero-touche-button" data-bitos-flavour="Mobile" data-bitos-label="Touché" href="/beyond-webs/api/session.php?action=access-ticket&amp;flavour=Mobile&amp;redirect=1">Open BIT OS Touché &nbsp;→</a>
            <?php foreach ($additionalHeroEditions as $themeKey => $edition): ?>
                <a class="primary hero-edition-button" data-hero-edition="<?= $themeKey ?>" data-bitos-flavour="<?= htmlspecialchars($edition, ENT_QUOTES, 'UTF-8') ?>" data-bitos-label="<?= htmlspecialchars($edition, ENT_QUOTES, 'UTF-8') ?>" href="/beyond-webs/api/session.php?action=access-ticket&amp;flavour=<?= $edition ?>&amp;redirect=1">Open BIT OS <?= $edition ?> &nbsp;→</a>
            <?php endforeach; ?>
                <a class="ghost" href="/beyond-phone/" style="gap:8px;"><span class="hero-dialer-label">Dialer</span> <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="3" cy="3" r="1.5"/><circle cx="8" cy="3" r="1.5"/><circle cx="13" cy="3" r="1.5"/><circle cx="3" cy="8" r="1.5"/><circle cx="8" cy="8" r="1.5"/><circle cx="13" cy="8" r="1.5"/><circle cx="3" cy="13" r="1.5"/><circle cx="8" cy="13" r="1.5"/><circle cx="13" cy="13" r="1.5"/></svg></a>
            </div>
        </div>
        <div class="benefits"><span><b>∞</b> Every possibility, connected</span></div>
    </div>
    <div class="orbit-layout">
    <div class="orbit-copy">
        <strong data-edition-name>BIT OS Core</strong>
        <span>Powered by Beyond-1 Jaguar Runtime AI</span>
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
                <linearGradient id="atomStrokeEdition" x1="0" y1="0" x2="1" y2="1"><stop offset="0" style="stop-color:var(--hero-tone-1)"/><stop offset=".5" style="stop-color:var(--hero-tone-2)"/><stop offset="1" style="stop-color:var(--hero-tone-3)"/></linearGradient>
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
                    <stop offset="0" stop-color="#fff"/><stop offset=".5" stop-color="#eef7fc"/><stop offset="1" stop-color="#a9bdcc"/>
                </linearGradient>
                <filter id="gatewayGlow" x="-80%" y="-80%" width="260%" height="260%">
                    <feGaussianBlur stdDeviation="13" result="blur"/><feFlood flood-color="#7657ff" flood-opacity=".78"/><feComposite in2="blur" operator="in"/><feMerge><feMergeNode/><feMergeNode in="SourceGraphic"/></feMerge>
                </filter>
                <filter id="particleGlow" x="-300%" y="-300%" width="700%" height="700%"><feGaussianBlur stdDeviation="4" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
                <path id="heroAtomTrack" d="M -72,0 a 72,31 0 1,0 144,0 a 72,31 0 1,0 -144,0 Z"/>
            </defs>
            <g class="svg-gateway" transform="translate(360 306)">
                <g class="hero-atom-size">
                    <circle r="80" fill="transparent" pointer-events="all" aria-hidden="true"/>
                    <g class="hero-atom-motion">
                        <g class="svg-atom" fill="none" stroke="url(#atomStroke)" stroke-width="8" stroke-linecap="round">
                            <ellipse rx="72" ry="31" transform="rotate(0)"/>
                            <ellipse rx="72" ry="31" transform="rotate(60)"/>
                            <ellipse rx="72" ry="31" transform="rotate(120)"/>
                            <g class="svg-atom-particles" stroke="none" fill="none" aria-hidden="true">
                                <g data-pillar="Health" transform="rotate(0)" fill="#4ee097">
                                    <g>
                                        <animateMotion dur="22s" begin="-0s" repeatCount="indefinite"><mpath href="#heroAtomTrack"/></animateMotion>
                                        <circle r="8" opacity=".32"/>
                                        <circle r="4.8"/>
                                    </g>
                                </g>
                                <g data-pillar="Education" transform="rotate(60)" fill="#ffd166">
                                    <g>
                                        <animateMotion dur="22s" begin="-4s" repeatCount="indefinite"><mpath href="#heroAtomTrack"/></animateMotion>
                                        <circle r="8" opacity=".32"/>
                                        <circle r="4.8"/>
                                    </g>
                                </g>
                                <g data-pillar="Wallet" transform="rotate(120)" fill="#5792ff">
                                    <g>
                                        <animateMotion dur="22s" begin="-9s" repeatCount="indefinite"><mpath href="#heroAtomTrack"/></animateMotion>
                                        <circle r="8" opacity=".32"/>
                                        <circle r="4.8"/>
                                    </g>
                                </g>
                                <g data-pillar="Entertainment" transform="rotate(0)" fill="#f2469d">
                                    <g>
                                        <animateMotion dur="22s" begin="-12s" repeatCount="indefinite"><mpath href="#heroAtomTrack"/></animateMotion>
                                        <circle r="8" opacity=".32"/>
                                        <circle r="4.8"/>
                                    </g>
                                </g>
                                <g data-pillar="Protection" transform="rotate(60)" fill="#a78bfa">
                                    <g>
                                        <animateMotion dur="22s" begin="-16s" repeatCount="indefinite"><mpath href="#heroAtomTrack"/></animateMotion>
                                        <circle r="8" opacity=".32"/>
                                        <circle r="4.8"/>
                                    </g>
                                </g>
                            </g>
                        </g>
                        <g class="svg-nucleus" transform="scale(.7)">
            <path d="M0-25A17 17 0 0 0-9.5 6L-17 32H17L9.5 6A17 17 0 0 0 0-25Z" fill="none" stroke="#d7d1ff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" style="filter:drop-shadow(0 0 7px rgba(181,172,255,.46))"/>
                        </g>
                        <path class="keyhole-flux" transform="scale(.7)" d="M0-25A17 17 0 0 0-9.5 6L-17 32H17L9.5 6A17 17 0 0 0 0-25Z" aria-hidden="true"/>
                        <circle class="svg-sheen" cx="-22" cy="-36" r="10" fill="#fff" opacity=".18"/>
                    </g>
                </g>
            </g>
        </svg>
        <a class="planet ph" href="/beyond-health/" aria-label="Health"><span><i>♥</i>HEALTH</span></a>
        <a class="planet pe" href="/academy/" aria-label="Education"><span><i>🏫</i>EDUCATION</span></a>
            <a class="planet pf" href="beyond-id/dashboard/wallet.php" aria-label="Wallet"><span><i>👛</i>WALLET</span></a>
        <a class="planet px" href="beyond-tv/" aria-label="Entertainment"><span class="label"><i>▶</i>ENTERTAIN<br>MENT</span></a>
        <a class="planet ps" href="beyond-id/" aria-label="Protection: Beyond ID"><span><i>♢</i>PROTECTION</span></a>
    </div>
    </div>
    <nav class="edition-arrows" aria-label="Preview BIT OS editions">
        <button type="button" data-edition-step="-1" aria-label="Preview previous edition">‹</button>
        <div class="edition-selection"><span data-edition-name>BIT OS Core</span></div>
        <button type="button" data-edition-step="1" aria-label="Preview next edition">›</button>
    </nav>
    <div class="hero-actions mobile-actions">
        <div class="hero-action-buttons">
            <a class="primary hero-home-button" data-bitos-flavour="Home" data-bitos-label="Home" href="/beyond-webs/api/session.php?action=access-ticket&amp;flavour=Home&amp;redirect=1">Open BIT OS Home &nbsp;→</a><a class="primary hero-core-button" data-bitos-flavour="Core" data-bitos-label="Core" href="/beyond-webs/api/session.php?action=access-ticket&amp;flavour=Core&amp;redirect=1">Open BIT OS Core &nbsp;→</a><a class="primary hero-touche-button" data-bitos-flavour="Mobile" data-bitos-label="Touché" href="/beyond-webs/api/session.php?action=access-ticket&amp;flavour=Mobile&amp;redirect=1">Open BIT OS Touché &nbsp;→</a>
            <?php foreach ($additionalHeroEditions as $themeKey => $edition): ?>
                <a class="primary hero-edition-button" data-hero-edition="<?= $themeKey ?>" data-bitos-flavour="<?= htmlspecialchars($edition, ENT_QUOTES, 'UTF-8') ?>" data-bitos-label="<?= htmlspecialchars($edition, ENT_QUOTES, 'UTF-8') ?>" href="/beyond-webs/api/session.php?action=access-ticket&amp;flavour=<?= $edition ?>&amp;redirect=1">Open BIT OS <?= $edition ?> &nbsp;→</a>
            <?php endforeach; ?>
            <a class="ghost" href="/beyond-phone/" style="gap:8px;"><span class="hero-dialer-label">Dialer</span> <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="3" cy="3" r="1.5"/><circle cx="8" cy="3" r="1.5"/><circle cx="13" cy="3" r="1.5"/><circle cx="3" cy="8" r="1.5"/><circle cx="8" cy="8" r="1.5"/><circle cx="13" cy="8" r="1.5"/><circle cx="3" cy="13" r="1.5"/><circle cx="8" cy="13" r="1.5"/><circle cx="13" cy="13" r="1.5"/></svg></a>
        </div>
    </div>
</section>
<section class="home-discovery wrap" id="home-discovery" aria-labelledby="home-discovery-title">
    <div class="home-discovery-heading">
        <span class="home-discovery-kicker">EXPLORE THE ECOSYSTEM</span>
        <h2 id="home-discovery-title">Start with what you need</h2>
        <p>Choose a course, check your wallet, or open your phone line.</p>
    </div>
    <div class="home-discovery-grid">
        <a class="home-discovery-card" data-category="apps" href="/beyond-apps/">
            <span class="home-discovery-icon" aria-hidden="true">▦</span>
            <span class="home-discovery-copy"><strong>Beyond Apps</strong><small>Browse apps and services across BIT.</small></span>
            <span class="home-discovery-arrow" aria-hidden="true">→</span>
        </a>
        <a class="home-discovery-card" data-category="health" href="/beyond-health/">
            <span class="home-discovery-icon" aria-hidden="true">♡</span>
            <span class="home-discovery-copy"><strong>Beyond Health</strong><small>Explore wellness and health tools.</small></span>
            <span class="home-discovery-arrow" aria-hidden="true">→</span>
        </a>
        <a class="home-discovery-card" data-category="education" href="/academy/">
            <span class="home-discovery-icon" aria-hidden="true">▤</span>
            <span class="home-discovery-copy"><strong>Beyond Academy</strong><small>Find courses and learning paths.</small></span>
            <span class="home-discovery-arrow" aria-hidden="true">→</span>
        </a>
        <a class="home-discovery-card" data-category="identity" href="/beyond-id/">
            <span class="home-discovery-icon" aria-hidden="true">◈</span>
            <span class="home-discovery-copy"><strong>Beyond ID</strong><small>Manage your identity, account, and wallet.</small></span>
            <span class="home-discovery-arrow" aria-hidden="true">→</span>
        </a>
        <a class="home-discovery-card" data-category="entertainment" href="/beyond-tv/">
            <span class="home-discovery-icon" aria-hidden="true">▷</span>
            <span class="home-discovery-copy"><strong>Beyond TV</strong><small>Explore streams, channels, and shows.</small></span>
            <span class="home-discovery-arrow" aria-hidden="true">→</span>
        </a>
        <a class="home-discovery-card" data-category="phone" href="/beyond-phone/">
            <span class="home-discovery-icon" aria-hidden="true">☎</span>
            <span class="home-discovery-copy"><strong>Beyond Phone</strong><small>Open the dialer and manage your line.</small></span>
            <span class="home-discovery-arrow" aria-hidden="true">→</span>
        </a>
    </div>
</section>

<style>
/* Layout: Home hero stage with off-screen footer */
.home-page .orbit-layout {
  width: 100%;
  min-width: 0;
  order: 2;
}
.home-page .orbit-layout > .orbit-copy {
  position: static;
  transform: none;
  width: 100%;
  margin: 0 auto 16px;
}
@media (max-width: 760px) {
  #beyond-os-shell .bos-row {
    flex-wrap: wrap;
  }
}

@media (max-width: 850px) {
  .home-page .desktop-actions {
    display: none !important;
  }
  .home-page .hero > .hero-actions.mobile-actions {
    order: 3 !important;
  }
  .home-page .orbit {
    order: 2 !important;
  }
}

@media (max-width: 430px) {
  #beyond-os-shell .bos-app-store-label {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    margin: -1px !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    white-space: nowrap !important;
    border: 0 !important;
  }
}

html[data-theme] body.home-page {
  background: linear-gradient(
    180deg,
    var(--bg) 0%,
    color-mix(in srgb, var(--bg) 72%, #000) 100%
  ) !important;
}

html[data-theme="light"] body.home-page {
  background: #fafbfd !important;
}

html[data-theme="light"] .home-page #beyond-os-shell {
  background: linear-gradient(110deg, #fbfdff, #e6edf4 65%, #f5f9fc);
  border-bottom-color: #bdcbd9;
}

html[data-theme="light"] .home-page #beyond-os-shell :is(.bos-site-nav-link, .bos-nav-toggle, .bos-sections-toggle) {
  color: #203246 !important;
}

html[data-theme="light"] .home-page #beyond-os-shell.bos-nav-compact .bos-site-nav {
  background: #f7f9fc;
  border-color: #c7d2de;
}

html[data-theme="light"] .home-page #beyond-os-shell.bos-nav-compact .bos-nav-menu {
  background: #e8eef4;
}

html[data-theme="light"] .home-page #beyond-os-shell.bos-nav-compact .bos-nav-menu .nav-item-text :is(strong, small) {
  color: #203246 !important;
}

html[data-theme="light"] body.home-page::before {
  content: "";
  position: fixed;
  inset: 0;
  pointer-events: none;
  background:
    linear-gradient(90deg, rgba(255, 255, 255, .60), transparent 75%),
    var(--mobile-wallpaper, url("/assets/img/bit-os-core-signature.webp")) 70% center / cover no-repeat;
}

html[data-theme="light"] .home-page .theme-animated-bg {
  display: none;
}

/* Wallpaper, energy, and page content paint in that order. */
.home-page .hero-lab-stage {
  z-index: 1;
}

.home-page :is(main, .site-footer-band) {
  z-index: 2;
}

@media (max-width: 850px) and (orientation: portrait) {
  html[data-theme="light"] { --mobile-wallpaper: url("/assets/img/bit-os-core-signature-mobile.webp"); }
  html[data-theme="ocean"] { --mobile-wallpaper: url("/assets/img/bit-os-cyber-signature-mobile.webp"); }
  html[data-theme="fall"] { --mobile-wallpaper: url("/assets/img/bit-os-academy-signature-mobile.webp"); }
  html[data-theme="sentinel"] { --mobile-wallpaper: url("/assets/img/bit-os-sentinel-signature-mobile.webp"); }
  html[data-theme="forest"] { --mobile-wallpaper: url("/assets/img/bit-os-home-signature-mobile.webp"); }
  html[data-theme="winter"] { --mobile-wallpaper: url("/assets/img/bit-os-touche-signature-mobile.webp"); }
  html[data-theme="dark"] { --mobile-wallpaper: url("/assets/img/bit-os-gaming-signature-mobile.webp"); }
  html[data-theme="sunset"] { --mobile-wallpaper: url("/assets/img/bit-os-creator-signature-mobile.webp"); }
}
@media (max-width: 850px) {
  html[data-theme="light"] body.home-page::before {
    background:
      linear-gradient(180deg, #fafbfd 16%, rgba(250, 251, 253, .4) 60%),
      var(--mobile-wallpaper, url("/assets/img/bit-os-core-signature.webp")) right bottom / cover no-repeat;
  }
}

.home-page .bos-home-theme-gem {
  display: inline-block;
  width: 16px;
  height: 16px;
  vertical-align: middle;
  background: conic-gradient(from 45deg, #20b984 0 25%, #087452 25% 50%, #36d7a0 50% 75%, #a6ffdc 75%);
  clip-path: polygon(25% 8%, 75% 8%, 100% 39%, 50% 96%, 0 39%);
}

.home-page .bos-sentinel-theme-shield {
  display: inline-block;
  width: 16px;
  height: 18px;
  vertical-align: middle;
  background: linear-gradient(135deg, #ffb0b8, #f43755 50%, #9d1432);
  clip-path: polygon(50% 0, 95% 18%, 89% 66%, 50% 100%, 11% 66%, 5% 18%);
}

html[data-theme="forest"] .home-page #beyond-os-shell {
  background: linear-gradient(110deg, #0b1713, #10251d 65%, #0b1915);
  border-bottom-color: rgba(102, 215, 167, .27);
}

html[data-theme="forest"] body.home-page::before {
  content: "";
  position: fixed;
  inset: 0;
  pointer-events: none;
  background:
    linear-gradient(
      90deg,
      rgb(5 15 11 / calc(.90 - .10 * var(--home-wallpaper-light, 0))),
      rgb(5 15 11 / calc(.60 - .36 * var(--home-wallpaper-light, 0)))
    ),
    var(--mobile-wallpaper, url("/assets/img/bit-os-home-signature.webp")) center / cover no-repeat;
}

.home-page .hero .hero-edition-button,
.home-page .hero .hero-touche-button,
.home-page .hero .hero-core-button,
html[data-theme]:not([data-theme="forest"]) .home-page .hero .hero-home-button {
  display: none !important;
}

html[data-theme="fall"] .home-page {
  --edition-wallpaper: var(--mobile-wallpaper, url("/assets/img/bit-os-academy-signature.webp"));
  --edition-accent: #ffc674;
  --edition-flux: rgba(245, 163, 76, .25);
  --edition-shell-base: #180f09;
  --edition-shell-highlight: #352116;
}

html[data-theme="ocean"] .home-page {
  --edition-wallpaper: var(--mobile-wallpaper, url("/assets/img/bit-os-cyber-signature.webp"));
  --edition-accent: #72ead9;
  --edition-flux: rgba(45, 208, 183, .24);
  --edition-shell-base: #081919;
  --edition-shell-highlight: #103235;
  --edition-wallpaper-position: 70% 18%;
}

html[data-theme="sunset"] .home-page {
  --edition-wallpaper: var(--mobile-wallpaper, url("/assets/img/bit-os-creator-signature.webp"));
  --edition-accent: #ffab9d;
  --edition-flux: rgba(247, 90, 160, .24);
  --edition-shell-base: #1d0d1a;
  --edition-shell-highlight: #381825;
  --edition-wallpaper-position: 70% 18%;
}

html[data-theme="dark"] .home-page {
  --edition-wallpaper: var(--mobile-wallpaper, url("/assets/img/bit-os-gaming-signature.webp"));
  --edition-accent: #c4b5ff;
  --edition-flux: rgba(120, 108, 255, .28);
  --edition-shell-base: #110d21;
  --edition-shell-highlight: #24204a;
}

html[data-theme="sentinel"] .home-page {
  --edition-wallpaper: var(--mobile-wallpaper, url("/assets/img/bit-os-sentinel-signature.webp"));
  --edition-accent: #ff8591;
  --edition-flux: rgba(239, 49, 71, .24);
  --edition-shell-base: #10090b;
  --edition-shell-highlight: #2b1018;
}

html[data-theme="winter"] .home-page {
  --edition-accent: #9df4ff;
  --edition-shell-base: #091524;
  --edition-shell-highlight: #102d47;
}

html:is([data-theme="fall"], [data-theme="winter"], [data-theme="ocean"], [data-theme="sunset"], [data-theme="dark"], [data-theme="sentinel"]) .home-page #beyond-os-shell {
  background: linear-gradient(110deg, var(--edition-shell-base), var(--edition-shell-highlight) 65%, var(--edition-shell-base));
  border-bottom-color: color-mix(in srgb, var(--edition-accent) 30%, transparent);
}

html[data-theme="sentinel"] .home-page .svg-atom {
  stroke: #ff6078 !important;
  filter: drop-shadow(0 0 8px #c72040) !important;
}

html[data-theme="sentinel"] .home-page .svg-nucleus path {
  stroke: #ffe7eb !important;
}

html[data-theme="fall"] .home-page .hero [data-hero-edition="fall"],
html[data-theme="ocean"] .home-page .hero [data-hero-edition="ocean"],
html[data-theme="sunset"] .home-page .hero [data-hero-edition="sunset"],
html[data-theme="dark"] .home-page .hero [data-hero-edition="dark"],
html[data-theme="sentinel"] .home-page .hero [data-hero-edition="sentinel"] {
  display: inline-flex !important;
  color: #111321 !important;
  background: var(--edition-accent) !important;
  border: 1px solid var(--edition-accent);
}

html:is([data-theme="fall"], [data-theme="ocean"], [data-theme="sunset"], [data-theme="dark"], [data-theme="sentinel"]) body.home-page::before {
  content: "";
  position: fixed;
  inset: 0;
  pointer-events: none;
  background:
    radial-gradient(ellipse at 75% 60%, var(--edition-flux), transparent 44%) 50% 50% / 140% 135% no-repeat,
    linear-gradient(90deg, rgba(6, 8, 14, .85), rgba(6, 8, 14, .30)),
    var(--edition-wallpaper) var(--edition-wallpaper-position, 70% center) / cover no-repeat #080a11;
}

@media (prefers-reduced-motion: no-preference) {
  html:is([data-theme="fall"], [data-theme="ocean"], [data-theme="sunset"], [data-theme="dark"], [data-theme="sentinel"]) body.home-page::before {
    animation: edition-wallpaper-drift 20s ease-in-out infinite alternate;
  }
}

@keyframes edition-wallpaper-drift {
  from { background-position: 35% 25%, center, var(--edition-wallpaper-position, 70% center); }
  to { background-position: 75% 70%, center, var(--edition-wallpaper-position, 70% center); }
}

html[data-theme="winter"] .home-page .hero .hero-touche-button {
  display: inline-flex !important;
  color: #071923 !important;
  background: linear-gradient(130deg, #affcf4, #58cffa) !important;
  border: 1px solid #9df4ff;
}

html[data-theme="winter"] body.home-page {
  background: #081221 !important;
}

html[data-theme="winter"] body.home-page::before {
  content: "";
  position: fixed;
  inset: 0;
  pointer-events: none;
  background:
    radial-gradient(ellipse at 78% 44%, rgba(30, 199, 218, .32), transparent 40%),
    radial-gradient(ellipse at 68% 78%, rgba(108, 75, 241, .35), transparent 46%),
    radial-gradient(ellipse at 93% 75%, rgba(74, 224, 155, .20), transparent 38%),
    linear-gradient(90deg, rgba(8, 18, 33, .84), rgba(8, 18, 33, .26)),
    var(--mobile-wallpaper, url("/assets/img/bit-os-touche-signature.webp")) 70% center / cover no-repeat #081221;
  background-size: 140% 135%, 140% 135%, 140% 135%, cover, cover;
}

html[data-theme="winter"] .home-page .hero-lab-canvas {
  opacity: .9;
}

@media (prefers-reduced-motion: no-preference) {
  html[data-theme="winter"] body.home-page::before {
    animation: touche-wallpaper-drift 20s ease-in-out infinite alternate;
  }
}

@keyframes touche-wallpaper-drift {
  from { background-position: 45% 30%, 35% 75%, 80% 45%, center, 70% center; }
  to { background-position: 75% 65%, 70% 35%, 48% 70%, center, 70% center; }
}

html[data-theme="light"] .home-page .hero .hero-core-button {
  display: inline-flex !important;
  color: #192633 !important;
  background: linear-gradient(145deg, #fff, #cbd6df) !important;
  border: 1px solid #8b9ba9;
}

.home-page .hero .hero-home-button {
  color: #fff !important;
  background: linear-gradient(135deg, #087651, #07533d) !important;
  border-color: #63d9ae !important;
  box-shadow: 0 10px 28px rgba(12, 145, 97, .3) !important;
}

.home-page .hero .hero-home-button:hover,
.home-page .hero .hero-home-button:focus-visible {
  background: linear-gradient(135deg, #0b8059, #096448) !important;
}

html[data-theme="forest"] .home-page .hero-lab-canvas {
  opacity: .9;
}

html[data-theme="forest"] .home-page .theme-animated-bg {
  display: none;
}

@media (min-width: 851px) {
  .home-page .hero .desktop-actions { display: none !important; }
  .home-page .hero > .hero-actions.mobile-actions {
    display: flex !important;
    grid-column: 2;
    grid-row: 2;
    justify-content: center;
    margin: 0 !important;
  }
  .home-page main {
    min-height: calc(100vh - 84px) !important;
    min-height: calc(100dvh - 84px) !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important;
    align-items: stretch !important;
  }
  .home-page .hero {
    flex: 1 1 auto !important;
    width: min(1660px, calc(100% - clamp(48px, 7vw, 144px))) !important;
    display: grid !important;
    grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr) !important;
    grid-template-rows: auto auto !important;
    align-content: center !important;
    align-items: center !important;
    gap: clamp(36px, 4vw, 80px) !important;
    row-gap: 12px !important;
    padding: 12px 0 16px !important;
    min-height: 0 !important;
  }
  .home-page .hero h1 {
    font-size: clamp(38px, min(5vw, 10vh), 88px) !important;
    line-height: 0.92 !important;
    letter-spacing: -0.05em !important;
    margin: 0 0 16px !important;
  }
  .home-page .hero .tagline {
    font-size: clamp(17px, 1.8vw, 24px) !important;
    font-weight: 850 !important;
    margin: 0 0 12px !important;
  }
  .home-page .hero .intro {
    font-size: clamp(13px, 1.2vw, 15px) !important;
    line-height: 1.55 !important;
    max-width: 440px !important;
  }
  .home-page .hero-actions {
    margin-top: 18px !important;
  }
  .home-page .orbit {
    width: 100% !important;
    max-width: min(700px, 100%, 72vh) !important;
    max-height: none !important;
    aspect-ratio: 1.18 / 1 !important;
    margin: 0 auto !important;
  }
  .home-featured-carousel {
    flex: 0 0 auto !important;
    width: min(1040px, calc(100% - 32px)) !important;
    margin: 0 auto 20px !important;
  }
}

@media (max-width: 850px) {
  .home-page .hero {
    display: flex !important;
    flex-direction: column !important;
    padding: 16px 0 20px !important;
    gap: 12px !important;
    min-height: auto !important;
  }
  .home-page .hero h1 {
    font-size: clamp(28px, 5.5vw, 40px) !important;
    line-height: 1.08 !important;
    letter-spacing: -0.04em !important;
    margin: 0 0 10px !important;
  }
  .home-page .hero .tagline {
    font-size: clamp(15px, 3.2vw, 18px) !important;
    margin: 0 0 8px !important;
  }
  .home-page .hero .intro {
    font-size: 13.5px !important;
    line-height: 1.45 !important;
    max-width: 420px !important;
    margin: 0 0 12px !important;
  }
  .home-page .hero-actions {
    margin-top: 0 !important;
    gap: 10px !important;
  }
  .home-page .hero-action-buttons {
    display: flex !important;
    flex-direction: row !important;
    gap: 10px !important;
  }
  .home-page .hero-action-buttons > * {
    min-height: 38px !important;
    padding: 0 16px !important;
    font-size: 12px !important;
  }
  .home-page .orbit {
    order: 2 !important;
    width: 100% !important;
    max-width: 400px !important;
    aspect-ratio: 1.18 / 1 !important;
    margin: 10px auto 0 !important;
  }
  .home-featured-carousel {
    width: min(100% - 24px, 1180px) !important;
    margin: 20px auto 30px !important;
  }
}

@media (max-width: 560px) {
  .home-page .wrap {
    width: calc(100% - 20px) !important;
    max-width: 1280px !important;
  }
  .home-page .hero {
    min-height: calc(100vh - 68px) !important;
    min-height: calc(100dvh - 68px) !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-evenly !important;
    align-items: stretch !important;
    padding: 6px 0 12px !important;
    gap: 6px !important;
    box-sizing: border-box !important;
  }
  .home-page .hero > div:first-child {
    display: flex !important;
    flex-direction: column !important;
    align-items: flex-start !important;
    text-align: left !important;
    width: 100% !important;
  }
  .home-page .hero-kicker {
    font-size: clamp(10px, 3vw, 11.5px) !important;
    letter-spacing: 0.12em !important;
    margin-bottom: 3px !important;
  }
  .home-page .hero-kicker:before {
    width: 6px !important;
    height: 6px !important;
  }
  .home-page .hero h1 {
    font-size: clamp(28px, 8.5vw, 36px) !important;
    line-height: 1.08 !important;
    letter-spacing: -0.04em !important;
    margin: 0 0 5px !important;
  }
  .home-page .hero h1 span {
    display: block !important;
  }
  .home-page .tagline {
    font-size: clamp(15px, 4.5vw, 18px) !important;
    line-height: 1.25 !important;
    margin: 0 0 4px !important;
    font-weight: 850 !important;
  }
  .home-page .intro {
    font-size: clamp(13px, 3.8vw, 15px) !important;
    line-height: 1.45 !important;
    max-width: none !important;
    margin: 0 0 8px !important;
  }
  .home-page .hero-actions {
    margin-top: 0 !important;
    gap: 8px !important;
    width: 100% !important;
  }
  .home-page .hero-action-buttons {
    display: flex !important;
    flex-direction: row !important;
    flex-wrap: wrap !important;
    gap: 8px !important;
    width: 100% !important;
    align-items: center !important;
  }
  .home-page .hero-action-buttons > * {
    min-height: 36px !important;
    padding: 0 14px !important;
    font-size: 11.5px !important;
    border-radius: 10px !important;
    white-space: nowrap !important;
  }
  .home-page .hero-action-buttons .primary {
    flex: 1 1 auto !important;
  }
  .home-page .hero-action-buttons .ghost {
    flex: 0 0 auto !important;
  }
  .home-page .orbit {
    order: 2 !important;
    width: 100% !important;
    max-width: min(360px, 94vw) !important;
    max-height: 45vh !important;
    aspect-ratio: 1.18 / 1 !important;
    margin: 2px auto 0 !important;
    transform: none !important;
  }
  .home-page .core {
    width: clamp(72px, 20vw, 86px) !important;
    height: clamp(72px, 20vw, 86px) !important;
    font-size: 35px !important;
  }
  .home-page .core .atom {
    width: clamp(62px, 18vw, 76px) !important;
    height: clamp(62px, 18vw, 76px) !important;
  }
  .home-page .core .atom b {
    width: 32px !important;
    height: 32px !important;
  }
  .home-page .planet {
    width: clamp(78px, 22vw, 88px) !important;
    height: clamp(78px, 22vw, 88px) !important;
  }
  .home-page .planet .division-icon {
    width: 22px !important;
    height: 22px !important;
    margin: 0 auto 2px !important;
  }
  .home-page .planet span,
  .home-page .planet .label {
    font-size: 9px !important;
    line-height: 1 !important;
  }
  .home-page .hero .orbit .planet.px .label {
    font-size: 0 !important;
  }
  .home-page .planet.ph { left: 14% !important; top: 20% !important; right: auto !important; bottom: auto !important; }
  .home-page .planet.pe { left: 75% !important; top: 22% !important; right: auto !important; bottom: auto !important; }
  .home-page .planet.pf { left: 24% !important; top: 78% !important; right: auto !important; bottom: auto !important; }
  .home-page .planet.px { left: 64% !important; top: 80% !important; right: auto !important; bottom: auto !important; }
  .home-page .planet.ps { left: 87% !important; top: 54% !important; right: auto !important; bottom: auto !important; }
  .home-page .orbit-copy {
    top: 0 !important;
    width: 100%;
    max-width: none !important;
  }
  .home-page .orbit-copy strong {
    display: none;
  }
  .home-page .orbit-copy span {
    font-size: 8.5px !important;
    letter-spacing: 0.08em !important;
    margin-top: 0 !important;
  }
  .home-featured-carousel {
    width: min(100% - 20px, 1180px) !important;
    margin: 24px auto 32px !important;
  }
}

@media (max-height: 650px) and (max-width: 850px) {
  .home-page .hero { padding: 4px 0 8px !important; gap: 4px !important; }
  .home-page .hero h1 { font-size: clamp(24px, 7vw, 30px) !important; margin-bottom: 2px !important; }
  .home-page .intro { display: none !important; }
  .home-page .orbit { max-height: 35vh !important; max-width: 290px !important; }
}

@media (max-width: 430px) and (max-height: 900px) {
  .home-page .hero {
    min-height: auto !important;
    justify-content: flex-start !important;
    gap: 12px !important;
    padding: 14px 0 18px !important;
  }
}

.site-footer-band {
  position: relative;
  z-index: 1;
  width: 100%;
  margin-top: 48px;
  background: #000 !important;
  color: #a6adc2 !important;
  border-top: 1px solid rgba(255,255,255,.12);
}
.site-footer-band .footer {
  margin-top: 0 !important;
  padding: 48px 0 56px !important;
  border-top: 0 !important;
  background: transparent !important;
  color: #a6adc2 !important;
}
.site-footer-band .footer p { font-size: 14px; line-height: 1.6; margin: 12px 0; }
.site-footer-band .footer a { overflow-wrap: anywhere; }
.site-footer-band .footer h4 { color: #fff !important; }
.site-footer-band .footer .brand { color: #fff !important; }
.site-footer-band .footer a { color: #cbd2e6 !important; transition: color .18s ease; }
.site-footer-band .footer a:hover { color: #fff !important; }

/* Keep orbit caption text legible over each theme wallpaper. */
.orbit-copy strong {
  color: #fff !important;
}
.orbit-copy span {
  color: #fff !important;
}
html[data-theme="light"] .orbit-copy strong { color: #1e293b !important; }
html[data-theme="light"] .orbit-copy span { color: #4338ca !important; }

.home-page .hero { position: relative; }
html[data-theme] .home-page .orbit-copy strong {
  display:block!important;
  font-family:"Barlow Semi Condensed",var(--font-heading),system-ui,sans-serif!important;
  font-size:clamp(22px, 2vw, 30px)!important;
  font-weight:700!important;
  line-height:1.15!important;
  letter-spacing:-0.03em;
  color:var(--edition-title)!important;
  text-shadow:var(--edition-halo);
}
html[data-theme] .home-page .orbit-copy span {
  display:block;
  margin-top:4px!important;
  font-family:"Barlow",var(--font-ui),system-ui,sans-serif!important;
  font-size:14px!important;
  font-weight:500!important;
  line-height:1.4!important;
  letter-spacing:0!important;
  text-transform:none;
  color:var(--edition-subtitle)!important;
  text-shadow:var(--edition-halo);
}
html[data-theme="light"] .home-page { --edition-title:#fff; --edition-subtitle:#a6e9f7; }
html[data-theme="forest"] .home-page { --edition-title:#a4e6bc; --edition-subtitle:#bcdbc8; }
html[data-theme="fall"] .home-page { --edition-title:#f5cf8b; --edition-subtitle:#e4ccb0; }
html[data-theme="winter"] .home-page { --edition-title:#c9f8ff; --edition-subtitle:#b5d8ff; }
html[data-theme="ocean"] .home-page { --edition-title:#a4f4eb; --edition-subtitle:#b0e5ff; }
html[data-theme="sunset"] .home-page { --edition-title:#ffcc96; --edition-subtitle:#e9a3df; }
html[data-theme="dark"] .home-page { --edition-title:#e3beff; --edition-subtitle:#b9c9ff; }
html[data-theme="sentinel"] .home-page { --edition-title:#ffc0ab; --edition-subtitle:#e0b5c2; }
.home-page { --edition-halo:0 0 2px #080c14, 0 1px 4px #080c14; }
html[data-theme="light"] .home-page { --edition-halo:0 1px 2px #141722, 0 0 2px #141722, 0 0 5px #141722; }
html[data-theme="light"] .home-page .orbit-copy :is(strong,span) { -webkit-text-stroke:2px #252735; paint-order:stroke fill; }
.home-page .edition-selection { color:var(--edition-title); text-shadow:var(--edition-halo); }
.home-page .orbit-layout > .orbit-copy {
  width:fit-content!important;
  max-width:100%!important;
  padding:9px 16px;
  border-radius:12px;
  background:transparent;
}
html[data-theme="light"] .home-page .orbit-copy { background:transparent; }
@media(min-width:1251px) { .home-page .edition-selection { display:none; } }
@media(max-width:1250px) {
  .home-page .edition-selection { padding:3px 10px; align-self:center; border-radius:6px; background:transparent; }
  html[data-theme="light"] .home-page .edition-selection { background:transparent; }
}
.edition-selection { pointer-events:auto; text-align:center; font-size:13px; display:flex; flex-direction:column; align-items:center; gap:4px; }
@media(min-width:1251px) { .home-page .edition-arrows { position:static; grid-column:2; order:4; justify-content:center; } .edition-arrows > button { position:absolute; top:50%; } .edition-arrows > button:first-child { left:-42px; } .edition-arrows > button:last-child { right:-42px; } }
.edition-arrows { position: absolute; inset: 50% -42px auto; display: flex; justify-content: space-between; pointer-events: none; z-index: 3; }
.edition-arrows button { pointer-events: auto; cursor: pointer; width: 44px; height: 48px; padding: 0; border: 0; border-radius: 12px; background: transparent; color: inherit; font: 32px/1 system-ui; opacity: .68; }
.edition-arrows button:is(:hover,:focus-visible) { opacity: 1; background: color-mix(in srgb, currentColor 12%, transparent); }
.edition-arrows button:focus-visible { outline: 2px solid currentColor; }
@media (max-width: 1250px) {
  .home-page .edition-arrows { position: static; order: 4; grid-column: 1 / -1; justify-content: center; gap: 12px; }
}
.home-page main > .hero {
  min-height: calc(100vh - 64px) !important;
  min-height: calc(100svh - 64px) !important;
}

.home-discovery {
  margin: 20px auto 10px;
  padding: 62px 0 42px;
  border-top: 1px solid var(--line);
}
.home-discovery-heading {
  max-width: 720px;
  margin: 0 auto 28px;
  text-align: center;
}
.home-discovery-kicker {
  color: #c4b5fd;
  font-size: 11px;
  font-weight: 900;
  letter-spacing: .14em;
}
.home-discovery-heading h2 {
  margin: 8px 0 9px;
  font-family: var(--font-heading);
  font-size: clamp(29px, 4vw, 42px);
  line-height: 1.08;
  letter-spacing: -.04em;
}
.home-discovery-heading p {
  margin: 0 auto;
  color: var(--muted);
  font-size: 15px;
}
.home-discovery-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 13px;
}
.home-discovery-card {
  display: flex;
  min-width: 0;
  min-height: 104px;
  align-items: center;
  gap: 13px;
  padding: 17px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: rgba(255,255,255,.045);
  color: inherit;
  text-decoration: none;
  transition: transform .18s ease, border-color .18s ease, background .18s ease;
}
.home-discovery-card:hover {
  transform: translateY(-2px);
  border-color: color-mix(in srgb, var(--card-accent) 55%, transparent);
  background: rgba(255,255,255,.085);
}
.home-discovery-card:focus-visible {
  outline: 3px solid var(--card-accent);
  outline-offset: 3px;
}
.home-discovery-icon {
  display: grid;
  width: 44px;
  height: 44px;
  flex: 0 0 44px;
  place-items: center;
  border: 1px solid color-mix(in srgb, var(--card-accent) 40%, transparent);
  border-radius: 13px;
  background: color-mix(in srgb, var(--card-accent) 13%, transparent);
  color: var(--card-accent);
  font-size: 24px;
  font-weight: 800;
}
.home-discovery-copy {
  display: flex;
  min-width: 0;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 4px;
}
.home-discovery-copy strong { font-size: 15px; }
.home-discovery-copy small {
  color: var(--muted);
  font-size: 12px;
  line-height: 1.4;
}
.home-discovery-arrow {
  flex: 0 0 auto;
  color: var(--card-accent);
  font-size: 19px;
  font-weight: 800;
}
.home-discovery-card[data-category="apps"] { --card-accent: #9e87ff; }
.home-discovery-card[data-category="health"] { --card-accent: #51db78; }
.home-discovery-card[data-category="education"] { --card-accent: #ffbf32; }
.home-discovery-card[data-category="identity"] { --card-accent: #448cff; }
.home-discovery-card[data-category="entertainment"] { --card-accent: #f2469d; }
.home-discovery-card[data-category="phone"] { --card-accent: #65d9ee; }

html[data-theme="light"] .home-discovery {
  border-top-color: rgba(30,41,59,.14);
}
html[data-theme="light"] .home-discovery-heading p,
html[data-theme="light"] .home-discovery-copy small {
  color: #596077;
}
html[data-theme="light"] .home-discovery-kicker { color: #4338ca; }
html[data-theme="light"] .home-discovery-card {
  border-color: rgba(30,41,59,.12);
  background: rgba(255,255,255,.88);
  color: #1e293b;
  box-shadow: 0 8px 22px rgba(34,45,75,.055);
}
html[data-theme="light"] .home-discovery-card:hover {
  background: #fff;
  box-shadow: 0 12px 28px rgba(34,45,75,.1);
}

@media (min-width: 981px) and (max-width: 1180px) {
  body.home-page #beyond-os-shell.bos-nav-compact .bos-search-wrap { width: 190px; }
  body.home-page #beyond-os-shell.bos-nav-compact .bos-search-wrap:focus-within { width: 220px; }
}
@media (max-width: 850px) {
  .home-discovery { padding: 44px 0 30px; }
  .home-discovery-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
  .home-discovery { padding: 36px 0 22px; }
  .home-discovery-heading { margin-bottom: 20px; text-align: left; }
  .home-discovery-heading h2 { font-size: 30px; }
  .home-discovery-heading p { font-size: 14px; }
  .home-discovery-grid { grid-template-columns: 1fr; gap: 10px; }
  .home-discovery-card { min-height: 88px; padding: 13px; }
}
</style>

<script>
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
</main>
<footer class="site-footer-band">
<div class="footer wrap">
    <div><a class="brand" href="./">BEYOND <span>IMAGINATION</span></a><p>Technology for the connected imagination ecosystem.</p><p class="copyright">© <?= date('Y') ?> Beyond Imagination Technology.</p><p class="footer-notice">Prices and access to services are subject to change without notice.</p></div>
    <div><h4>DISCOVER</h4><a href="beyond-apps/">Beyond Apps</a><a href="release-notes.php">What’s New</a><a href="beyond-id/dashboard/wallet.php">Wallet</a><a href="academy/">Learn</a><a href="beyond-tv/">Beyond TV</a><a href="https://os.beyondimagination.co.technology/">BIT OS</a></div>
    <div><h4>COMPANY</h4><a href="about.php">About</a><a href="investors.php">Investors</a><a href="blog.php">Blog</a><a href="contact.php">Contact</a></div>
    <div><h4>SUPPORT</h4><a href="help-center.php">Help Center</a><a href="/beyond-id/auth/privacy.php">Privacy Policy</a><a href="/beyond-id/auth/terms.php">Terms of Service</a></div>
    <div><h4>FOLLOW US</h4><a href="https://x.com/beyondimaginationtech" target="_blank" rel="noopener noreferrer">X @beyondimaginationtech</a><a href="https://github.com/BeyondImaginationTechnology" target="_blank" rel="noopener noreferrer">GitHub Beyond Imagination Technology</a><a href="https://www.instagram.com/beyondimaginationtech/" target="_blank" rel="noopener noreferrer">Instagram @beyondimaginationtech</a><a href="https://www.snapchat.com/add/beyondapp" target="_blank" rel="noopener noreferrer">Snapchat @beyondapp</a></div>
</div>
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

// Featured Banner Carousel Auto-Slide (1.8 second interval)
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
  const slideIntervalMs = 1800; // 1.8 seconds auto slide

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

})();
</script>
<script src="assets/js/pwa-install.js" defer></script><script src="/assets/js/visitor-analytics.js?v=20261205-home-footer" defer></script>
<script>
(function () {
  function renderThemeBgAnimations(theme) {
    var container = document.getElementById('theme-animated-bg');
    if (!container) return;
    container.innerHTML = '';

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return;
    }

    // Edition wallpapers and the WebGL layer now supply the ambient motion.
    if (['fall', 'ocean', 'sunset', 'dark', 'sentinel'].includes(theme)) return;
    var isMobile = (window.innerWidth || document.documentElement.clientWidth) <= 768;

    var particleConfigs = {
      fall: { items: ['🍂', '🍁', '🍃'], count: isMobile ? 6 : 14, class: 'bg-particle-fall' },
      forest: {
        trees: isMobile ? ['🌲', '🌲', '🌲'] : ['🌲', '🌲', '🌲', '🌲', '🌲', '🌲'],
        spores: ['✨', '🍃', '🌱'],
        countSpores: isMobile ? 5 : 10,
        classTree: 'bg-particle-forest-tree',
        classSpore: 'bg-particle-forest-spore'
      },
      ocean: { items: ['🫧', '⚪', '💧'], count: isMobile ? 5 : 14, class: 'bg-particle-ocean' },
      sunset: { items: ['✨', '🟠', '🟡', '🧡'], count: isMobile ? 5 : 14, class: 'bg-particle-sunset' },
      dark: { items: ['⭐', '✨', '💫', '🌟'], count: isMobile ? 6 : 16, class: 'bg-particle-dark' },
      light: { items: ['☁️', '🌤️', '☁️'], count: isMobile ? 3 : 5, class: 'bg-particle-light' }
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
      p.style.left = (theme === 'winter' ? ((j * 37 + 7) % 96) : (Math.random() * 96)) + '%';
      if (theme === 'dark') {
        p.style.top = (Math.random() * 90) + '%';
      } else if (theme === 'light') {
        p.style.top = (5 + (j * 15) % 70) + '%';
      }
      if (theme === 'winter') {
        p.style.fontSize = (12 + (j % 4) * 4) + 'px';
        p.style.setProperty('--snow-drift', ((j % 2 ? -1 : 1) * (24 + (j % 5) * 9)) + 'px');
        p.style.setProperty('--snow-mid-drift', ((j % 2 ? -1 : 1) * (8 + (j % 3) * 6)) + 'px');
        p.style.setProperty('--snow-opacity', (0.42 + (j % 4) * 0.13).toFixed(2));
        p.style.setProperty('--dur', (9 + (j % 7) * 1.25) + 's');
        p.style.setProperty('--delay', (-((j * 1.73) % 13)) + 's');
      } else {
        p.style.setProperty('--dur', (6 + Math.random() * (theme === 'light' ? 16 : 8)) + 's');
        p.style.setProperty('--delay', (-Math.random() * 12) + 's');
      }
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
<script>
(function () {
  function removeBootOverlay() {
    var existing = document.getElementById('bitos-boot-overlay');
    if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
  }
  window.addEventListener('pageshow', removeBootOverlay);

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var link = e.target && e.target.closest ? e.target.closest('a[data-bitos-flavour]') : null;
    if (!link) return;
    e.preventDefault();

    var flavour = link.getAttribute('data-bitos-flavour') || 'Home';
    var label = link.getAttribute('data-bitos-label') || flavour;
    var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var cancelled = false;

    removeBootOverlay();
    var overlay = document.createElement('div');
    overlay.id = 'bitos-boot-overlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-live', 'polite');
    overlay.style.cssText = 'position:fixed;inset:0;z-index:999999;display:flex;align-items:center;justify-content:center;padding:24px;background:radial-gradient(circle at 50% 40%,#20134a 0%,#080518 75%);color:#fbf8ff;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;text-align:center;';

    var card = document.createElement('div');
    card.style.cssText = 'max-width:420px;width:100%;padding:36px;border-radius:20px;background:rgba(18,14,40,.72);border:1px solid rgba(168,129,255,.25);box-shadow:0 20px 60px rgba(0,0,0,.65);backdrop-filter:blur(24px);-webkit-backdrop-filter:blur(24px);';

    var icon = document.createElement('div');
    icon.textContent = 'B';
    icon.style.cssText = 'width:64px;height:64px;margin:0 auto 20px;border-radius:18px;background:linear-gradient(135deg,#45e7ff,#a881ff);display:grid;place-items:center;font-size:32px;font-weight:900;color:#080518;box-shadow:0 0 35px rgba(69,231,255,.5);';

    var title = document.createElement('h2');
    title.textContent = 'Connecting to BIT OS ' + label;
    title.style.cssText = 'font-size:20px;margin:0 0 8px;letter-spacing:-0.02em;color:#fbf8ff;';

    var detail = document.createElement('p');
    detail.textContent = 'Establishing secure low-latency session…';
    detail.style.cssText = 'font-size:13px;color:#9faecb;margin:0 0 24px;line-height:1.5;';

    var spinner = document.createElement('div');
    spinner.style.cssText = 'width:28px;height:28px;margin:0 auto 22px;border:3px solid rgba(255,255,255,.12);border-top-color:#45e7ff;border-radius:50%;animation:bitosBootSpin .9s linear infinite;';

    if (!document.getElementById('bitos-boot-keyframes')) {
      var style = document.createElement('style');
      style.id = 'bitos-boot-keyframes';
      style.textContent = '@keyframes bitosBootSpin{to{transform:rotate(360deg)}}';
      document.head.appendChild(style);
    }

    var cancelBtn = document.createElement('button');
    cancelBtn.type = 'button';
    cancelBtn.textContent = 'Cancel';
    cancelBtn.style.cssText = 'padding:7px 16px;border-radius:999px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.06);color:#cbd5e1;font-size:12px;font-weight:600;cursor:pointer;';
    cancelBtn.addEventListener('click', function () {
      cancelled = true;
      if (controller) controller.abort();
      removeBootOverlay();
    });

    card.appendChild(icon);
    card.appendChild(title);
    card.appendChild(detail);
    card.appendChild(spinner);
    card.appendChild(cancelBtn);
    overlay.appendChild(card);
    document.body.appendChild(overlay);

    var fetchOpts = { credentials: 'same-origin', cache: 'no-store' };
    if (controller) fetchOpts.signal = controller.signal;

    fetch('/beyond-webs/api/session.php?action=access-ticket&flavour=' + encodeURIComponent(flavour), fetchOpts)
      .then(function (resp) {
        if (!resp.ok) throw new Error('HTTP ' + resp.status);
        return resp.json();
      })
      .then(function (data) {
        if (cancelled) return;
        if (data && data.player_url) {
          window.location.assign(data.player_url);
          return;
        }
        if (data && data.gateway_origin && data.ticket) {
          detail.textContent = 'Waking cloud workstation…';
          var form = document.createElement('form');
          form.method = 'post';
          form.action = data.gateway_origin + '/auth/exchange';
          var input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'ticket';
          input.value = data.ticket;
          form.appendChild(input);
          document.body.appendChild(form);
          form.submit();
          return;
        }
        window.location.assign(link.href);
      })
      .catch(function (err) {
        if (cancelled || (err && err.name === 'AbortError')) return;
        window.location.assign(link.href);
      });
  });
})();
</script>
<script src="/assets/js/hero-lab-prototype.js?v=20261202-edition-motion" defer></script>
<script>
(function () {
  var editionNames = {
    fall: 'Academy', winter: 'Touché', forest: 'Home', ocean: 'Cyber',
    sunset: 'Creator', dark: 'Gaming', light: 'Core', sentinel: 'Sentinel'
  };
  function syncEditionName() {
    var edition = editionNames[document.documentElement.getAttribute('data-theme')] || 'Core';
    document.querySelectorAll('[data-edition-name]').forEach(function (node) {
      node.textContent = 'BIT OS ' + edition;
    });
  }
  new MutationObserver(syncEditionName).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['data-theme']
  });
  syncEditionName();
})();
</script>
</body>
</html>
