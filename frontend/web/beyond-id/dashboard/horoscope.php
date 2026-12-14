<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/db.php';

$uid = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT first_name, last_name, email FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['first_name' => 'Member', 'last_name' => '', 'email' => ''];

$signs = [
    ['name' => 'Aries', 'symbol' => '♈', 'dates' => 'Mar 21 – Apr 19', 'element' => 'Fire', 'energy' => 'Initiate'],
    ['name' => 'Taurus', 'symbol' => '♉', 'dates' => 'Apr 20 – May 20', 'element' => 'Earth', 'energy' => 'Ground'],
    ['name' => 'Gemini', 'symbol' => '♊', 'dates' => 'May 21 – Jun 20', 'element' => 'Air', 'energy' => 'Connect'],
    ['name' => 'Cancer', 'symbol' => '♋', 'dates' => 'Jun 21 – Jul 22', 'element' => 'Water', 'energy' => 'Nurture'],
    ['name' => 'Leo', 'symbol' => '♌', 'dates' => 'Jul 23 – Aug 22', 'element' => 'Fire', 'energy' => 'Radiate'],
    ['name' => 'Virgo', 'symbol' => '♍', 'dates' => 'Aug 23 – Sep 22', 'element' => 'Earth', 'energy' => 'Refine'],
    ['name' => 'Libra', 'symbol' => '♎', 'dates' => 'Sep 23 – Oct 22', 'element' => 'Air', 'energy' => 'Balance'],
    ['name' => 'Scorpio', 'symbol' => '♏', 'dates' => 'Oct 23 – Nov 21', 'element' => 'Water', 'energy' => 'Transform'],
    ['name' => 'Sagittarius', 'symbol' => '♐', 'dates' => 'Nov 22 – Dec 21', 'element' => 'Fire', 'energy' => 'Explore'],
    ['name' => 'Capricorn', 'symbol' => '♑', 'dates' => 'Dec 22 – Jan 19', 'element' => 'Earth', 'energy' => 'Build'],
    ['name' => 'Aquarius', 'symbol' => '♒', 'dates' => 'Jan 20 – Feb 18', 'element' => 'Air', 'energy' => 'Innovate'],
    ['name' => 'Pisces', 'symbol' => '♓', 'dates' => 'Feb 19 – Mar 20', 'element' => 'Water', 'energy' => 'Dream'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Beyond ID · Daily Horoscope</title>
<style>
:root{--bg:#f4f7fc;--surface:#fff;--ink:#172334;--quiet:#526176;--accent:#6366f1;--accent2:#0d9488;--edge:rgba(23,35,52,.12)}
*{box-sizing:border-box}
body{margin:0;background:radial-gradient(circle at 90% 0,#e0e7ff,transparent 35%),var(--bg);color:var(--ink);font-family:system-ui,-apple-system,sans-serif}
.shell{max-width:1180px;margin:auto;padding:22px}
.top{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-bottom:18px}
.brand{font-weight:900;font-size:18px;text-decoration:none;color:var(--ink)}
.actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:9px 14px;border-radius:12px;background:var(--surface);color:var(--ink);border:1px solid var(--edge);text-decoration:none;font-weight:700;cursor:pointer;font-size:13px}
.btn.primary{background:linear-gradient(90deg,var(--accent),var(--accent2));color:#fff;border:0}
.card{background:var(--surface);border:1px solid var(--edge);border-radius:22px;padding:22px;margin-bottom:20px;box-shadow:0 12px 32px rgba(23,35,52,.06)}
.card h2{margin:0 0 6px;font-size:20px}
.card p.sub{margin:0 0 16px;color:var(--quiet);font-size:14px}
.zodiac-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:18px}
.sign-btn{display:flex;flex-direction:column;align-items:center;gap:4px;padding:12px 8px;border-radius:14px;border:1px solid var(--edge);background:#fbfcfe;cursor:pointer;font:inherit;color:var(--ink);transition:all .15s}
.sign-btn b{font-size:22px;line-height:1}
.sign-btn span{font-size:12px;font-weight:700}
.sign-btn.active{background:var(--ink);color:#fff;border-color:var(--ink)}
.reading-box{padding:20px;border-radius:18px;background:linear-gradient(135deg,rgba(99,102,241,.08),rgba(13,148,136,.06));border:1px solid var(--edge)}
.reading-head{display:flex;align-items:center;gap:14px;margin-bottom:10px}
.reading-symbol{font-size:38px;line-height:1}
.reading-meta{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 12px}
.pill{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:800;background:var(--surface);border:1px solid var(--edge);color:var(--ink)}
.row-form{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}
.field{display:flex;flex-direction:column;gap:6px}
.field label{font-size:11px;font-weight:800;color:var(--quiet);text-transform:uppercase;letter-spacing:.05em}
.field input,.field select{padding:10px 12px;border-radius:10px;border:1px solid var(--edge);font:inherit;background:#fbfcfe}
.disclaimer{display:block;margin-top:12px;font-size:12px;color:var(--quiet)}
@media(max-width:780px){.zodiac-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>
</head>
<body>
<div class="shell">
  <header class="top">
    <a class="brand" href="index.php">Beyond ID · Horoscope</a>
    <div class="actions">
      <a class="btn" href="index.php">← Dashboard</a>
      <a class="btn primary" href="/beyond-space/#horoscope">Full Beyond Space App</a>
    </div>
  </header>

  <section class="card">
    <h2>Sun Sign Finder</h2>
    <p class="sub">Enter your birth date to jump to your Western sun sign. Your selection is remembered on this device.</p>
    <div class="row-form">
      <div class="field">
        <label for="birthDate">Birth Date</label>
        <input id="birthDate" type="date">
      </div>
      <button class="btn primary" id="findSign" type="button">Find My Sign</button>
      <output id="signResult" style="font-size:13px;font-weight:700;color:var(--accent)"></output>
    </div>
  </section>

  <section class="card">
    <h2>Daily Cosmic Reading</h2>
    <p class="sub">Powered by Beyond Space · For reflection and entertainment.</p>
    <div class="zodiac-grid" id="zodiacGrid">
      <?php foreach ($signs as $i => $s): ?>
        <button class="sign-btn<?= $i === 0 ? ' active' : '' ?>" type="button" data-index="<?= $i ?>" data-name="<?= e($s['name']) ?>">
          <b><?= $s['symbol'] ?></b>
          <span><?= e($s['name']) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
    <article class="reading-box" id="readingBox">
      <div class="reading-head">
        <span class="reading-symbol" id="rSymbol">♈</span>
        <div>
          <h3 id="rName" style="margin:0;font-size:22px">Aries</h3>
          <small id="rDates" style="color:var(--quiet);font-weight:600">Mar 21 – Apr 19</small>
        </div>
      </div>
      <div class="reading-meta">
        <span class="pill" id="rElement">Fire</span>
        <span class="pill" id="rMood">Energy: Initiate</span>
        <span class="pill" id="rDate"><?= e(date('M j, Y')) ?></span>
      </div>
      <div id="rBody" style="font-size:15px;line-height:1.55">Loading today's reading...</div>
      <small class="disclaimer" id="rDisclaimer">Astrology content is provided for reflection and entertainment, not as scientific, medical, legal, financial, or professional advice.</small>
    </article>
  </section>

  <section class="card">
    <h2>Compatibility Explorer</h2>
    <p class="sub">Compare two signs for a playful reflection on traditional element pairings.</p>
    <div class="row-form">
      <div class="field">
        <label for="compatOne">First Sign</label>
        <select id="compatOne">
          <?php foreach ($signs as $s): ?><option value="<?= e($s['name']) ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="compatTwo">Second Sign</label>
        <select id="compatTwo">
          <?php foreach ($signs as $s): ?><option value="<?= e($s['name']) ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <button class="btn primary" id="compareBtn" type="button">Compare</button>
    </div>
    <p id="compatResult" style="margin:14px 0 0;font-size:14px;font-weight:600;color:var(--ink)"></p>
  </section>
</div>

<script>
const SIGNS = <?= json_encode($signs, JSON_UNESCAPED_UNICODE) ?>;
let dailyItems = {};

function selectSign(index) {
  const s = SIGNS[index] || SIGNS[0];
  document.querySelectorAll('.sign-btn').forEach((b, i) => b.classList.toggle('active', i === index));
  document.getElementById('rSymbol').textContent = s.symbol;
  document.getElementById('rName').textContent = s.name;
  document.getElementById('rDates').textContent = s.dates;
  document.getElementById('rElement').textContent = s.element;
  const item = dailyItems[s.name];
  document.getElementById('rMood').textContent = item && item.mood ? item.mood : ('Energy: ' + s.energy);
  const body = document.getElementById('rBody');
  if (item && Array.isArray(item.paragraphs) && item.paragraphs.length) {
    body.innerHTML = item.paragraphs.map(p => `<p style="margin:0 0 8px">${p.replace(/</g, '&lt;')}</p>`).join('');
  } else {
    body.textContent = 'Take a quiet moment to focus on one meaningful step today.';
  }
  localStorage.setItem('beyond_id_horoscope_sign', String(index));
}

function sunSignIndex(month, day) {
  const md = month * 100 + day;
  if (md >= 321 && md <= 419) return 0;
  if (md >= 420 && md <= 520) return 1;
  if (md >= 521 && md <= 620) return 2;
  if (md >= 621 && md <= 722) return 3;
  if (md >= 723 && md <= 822) return 4;
  if (md >= 823 && md <= 922) return 5;
  if (md >= 923 && md <= 1022) return 6;
  if (md >= 1023 && md <= 1121) return 7;
  if (md >= 1122 && md <= 1221) return 8;
  if (md >= 1222 || md <= 119) return 9;
  if (md >= 120 && md <= 218) return 10;
  return 11;
}

document.getElementById('zodiacGrid').addEventListener('click', (e) => {
  const btn = e.target.closest('.sign-btn');
  if (btn) selectSign(Number(btn.dataset.index));
});

document.getElementById('findSign').addEventListener('click', () => {
  const val = document.getElementById('birthDate').value;
  if (!val) return;
  const [, m, d] = val.split('-').map(Number);
  const idx = sunSignIndex(m, d);
  selectSign(idx);
  document.getElementById('signResult').textContent = `Your sun sign is ${SIGNS[idx].symbol} ${SIGNS[idx].name}`;
});

document.getElementById('compareBtn').addEventListener('click', () => {
  const a = SIGNS.find(s => s.name === document.getElementById('compatOne').value);
  const b = SIGNS.find(s => s.name === document.getElementById('compatTwo').value);
  if (!a || !b) return;
  const sameEl = a.element === b.element;
  const msg = sameEl
    ? `${a.symbol} ${a.name} & ${b.symbol} ${b.name} share the ${a.element} element — natural rhythm and easy understanding.`
    : `${a.symbol} ${a.name} (${a.element}) & ${b.symbol} ${b.name} (${b.element}) bring complementary perspectives together.`;
  document.getElementById('compatResult').textContent = msg;
});

fetch('/beyond-space/api/daily-horoscope.php')
  .then(r => r.json())
  .then(data => {
    if (data && Array.isArray(data.items)) {
      data.items.forEach(item => { if (item.sign) dailyItems[item.sign] = item; });
    }
    const saved = Number(localStorage.getItem('beyond_id_horoscope_sign') || 0);
    selectSign(Number.isFinite(saved) ? saved : 0);
  })
  .catch(() => selectSign(0));
</script>
</body>
</html>
