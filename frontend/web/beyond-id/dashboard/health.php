<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/db.php';

$uid = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT first_name, last_name, email FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['first_name' => 'Member', 'last_name' => '', 'email' => ''];

$walletBalance = 0.0;
try {
    $w = $pdo->prepare('SELECT balance FROM beyond_wallets WHERE user_id = ? LIMIT 1');
    $w->execute([$uid]);
    $walletBalance = (float)($w->fetchColumn() ?: 0);
} catch (Throwable $e) {
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Beyond Health Profile &amp; YTD Trackers — Beyond ID</title>
<style>
:root{--bg:#f4f7fc;--surface:#fff;--ink:#172334;--quiet:#526176;--accent:#0d9488;--purple:#6366f1;--edge:rgba(23,35,52,.12)}
*{box-sizing:border-box}
body{margin:0;background:radial-gradient(circle at 90% 0,#dff7f3,transparent 35%),var(--bg);color:var(--ink);font-family:system-ui,-apple-system,sans-serif}
.shell{max-width:1120px;margin:auto;padding:22px}
.top{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-bottom:20px}
.brand{font-weight:900;font-size:18px;text-decoration:none;color:var(--ink)}
.actions{display:flex;gap:8px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:10px 15px;border-radius:12px;background:var(--surface);color:var(--ink);border:1px solid var(--edge);text-decoration:none;font-weight:700;cursor:pointer;font-size:14px}
.btn.primary{background:linear-gradient(90deg,var(--accent),var(--purple));color:#fff;border:0}
.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}
.stat{background:var(--surface);border:1px solid var(--edge);border-radius:18px;padding:18px;box-shadow:0 8px 24px rgba(23,35,52,.05)}
.stat small{display:block;color:var(--quiet);font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
.stat strong{display:block;font-size:28px;margin:6px 0 2px;font-weight:900}
.stat span{font-size:12px;color:var(--quiet)}
.card{background:var(--surface);border:1px solid var(--edge);border-radius:22px;padding:24px;margin-bottom:20px;box-shadow:0 12px 32px rgba(23,35,52,.06)}
.card h2{margin:0 0 6px;font-size:20px}
.card p.sub{margin:0 0 18px;color:var(--quiet);font-size:14px}
.form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.field{display:flex;flex-direction:column;gap:6px}
.field.full{grid-column:1/-1}
.field label{font-size:12px;font-weight:800;color:var(--quiet);text-transform:uppercase;letter-spacing:.04em}
.field input,.field select,.field textarea{padding:11px 12px;border-radius:10px;border:1px solid var(--edge);font:inherit;background:#fbfcfe}
.field textarea{min-height:70px;resize:vertical}
.row-actions{display:flex;align-items:center;gap:12px;margin-top:18px;flex-wrap:wrap}
.status-msg{font-size:13px;font-weight:700;color:var(--accent)}
@media(max-width:900px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.grid,.form-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="shell">
    <header class="top">
        <a class="brand" href="index.php">← Beyond ID Dashboard</a>
        <div class="actions">
            <span class="btn" id="wallet-pill"><?= number_format($walletBalance, 2) ?> BIT$</span>
            <a class="btn primary" href="/beyond-health/">Open Full Beyond Health App</a>
        </div>
    </header>

    <section class="grid" aria-label="Year-to-date and past-year health trackers">
        <article class="stat">
            <small>Water (Past 365 Days)</small>
            <strong id="ytd-water-oz">0 oz</strong>
            <span id="ytd-water-bottles">0.0 × 32 oz bottles · 0 glasses</span>
            <div class="row-actions" style="margin-top:10px">
                <button class="btn" type="button" onclick="logWater(1)">+8 oz</button>
                <button class="btn" type="button" onclick="logWater(4)">+32 oz</button>
            </div>
        </article>
        <article class="stat">
            <small>Steps (YTD)</small>
            <strong id="ytd-steps">0</strong>
            <span id="ytd-distance">0.00 miles · 0 kcal</span>
        </article>
        <article class="stat">
            <small>Dental Sessions (YTD)</small>
            <strong id="ytd-dental">0</strong>
            <span>Brushing &amp; hygiene logs</span>
        </article>
        <article class="stat">
            <small>Check-ins (YTD)</small>
            <strong id="ytd-checkins">0</strong>
            <span>Daily mood, energy &amp; sleep</span>
        </article>
    </section>

    <section class="card">
        <h2>Ecosystem Recommendations</h2>
        <p class="sub">Connected across Beyond Health, Beyond Kitchen, Daily Breath, and Beyond Calendar.</p>
        <div class="grid" style="margin-bottom:0">
            <article class="stat">
                <small>Missing Calorie Intake (Beyond Kitchen)</small>
                <strong id="rec-missing-cal">2,200 kcal</strong>
                <span id="rec-cal-detail">0 / 2,200 kcal logged today</span>
                <div class="row-actions" style="margin-top:10px">
                    <a class="btn" href="/recipe/">Open Beyond Kitchen</a>
                </div>
            </article>
            <article class="stat">
                <small>Recommended Wake-Up</small>
                <strong id="rec-wake">05:45 AM</strong>
                <span id="rec-winddown">Wind down at 10:00 PM · Daily Breath</span>
                <div class="row-actions" style="margin-top:10px">
                    <a class="btn" href="/dailybreath/">Daily Breath</a>
                </div>
            </article>
            <article class="stat" style="grid-column:span 2">
                <small>Bus Schedule &amp; Transit Alert</small>
                <strong id="rec-bus" style="font-size:18px;line-height:1.3">3:45 PM pack-up · 4:00 PM #40 Bus (VIU → 19 Nicol St)</strong>
                <span>Arrives home in time for 5:00 PM dinner</span>
                <div class="row-actions" style="margin-top:10px">
                    <a class="btn" href="/beyond-health/#schedule">View Full Rhythm</a>
                </div>
            </article>
        </div>
    </section>

    <section class="card">
        <h2>Beyond ID Health Profile</h2>
        <p class="sub">Your core medical baseline tied to your Beyond ID account (<?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?>).</p>
        <form id="medical-profile-form" class="form-grid">
            <div class="field">
                <label for="mp-age">Age</label>
                <input id="mp-age" type="number" min="0" max="130" placeholder="e.g. 34">
            </div>
            <div class="field">
                <label for="mp-dob">Date of Birth</label>
                <input id="mp-dob" type="date">
            </div>
            <div class="field">
                <label for="mp-blood">Blood Type</label>
                <select id="mp-blood">
                    <option value="Unknown">Unknown</option>
                    <option value="O+">O+</option>
                    <option value="O-">O-</option>
                    <option value="A+">A+</option>
                    <option value="A-">A-</option>
                    <option value="B+">B+</option>
                    <option value="B-">B-</option>
                    <option value="AB+">AB+</option>
                    <option value="AB-">AB-</option>
                </select>
            </div>
            <div class="field">
                <label for="mp-height">Height (cm)</label>
                <input id="mp-height" type="number" step="0.1" placeholder="e.g. 178">
            </div>
            <div class="field">
                <label for="mp-weight">Weight (kg)</label>
                <input id="mp-weight" type="number" step="0.1" placeholder="e.g. 76.5">
            </div>
            <div class="field">
                <label for="mp-clinic">Primary Clinic / Doctor</label>
                <input id="mp-clinic" type="text" placeholder="e.g. Nanaimo UPCC / Family Doctor">
            </div>
            <div class="field full">
                <label for="mp-emergency">Emergency Contact</label>
                <input id="mp-emergency" type="text" placeholder="Name &amp; phone number">
            </div>
            <div class="field">
                <label for="mp-allergies">Allergies</label>
                <textarea id="mp-allergies" placeholder="None known"></textarea>
            </div>
            <div class="field">
                <label for="mp-medications">Current Medications</label>
                <textarea id="mp-medications" placeholder="List active prescriptions or supplements"></textarea>
            </div>
            <div class="field">
                <label for="mp-conditions">Medical Conditions</label>
                <textarea id="mp-conditions" placeholder="Ongoing conditions or notes"></textarea>
            </div>
            <div class="field full row-actions">
                <button class="btn primary" type="submit">Save Health Profile</button>
                <span class="status-msg" id="save-status"></span>
            </div>
        </form>
    </section>
</div>

<script>
const API_URL = '../api/health.php';

async function loadHealthData() {
    try {
        const res = await fetch(API_URL + '?action=load', { credentials: 'same-origin' });
        const data = await res.json();
        if (!data.ok) return;

        const ytd = data.ytd || {};
        document.getElementById('ytd-water-oz').textContent = (ytd.waterOzPastYear || 0).toLocaleString() + ' oz';
        document.getElementById('ytd-water-bottles').textContent =
            (ytd.waterBottlesPastYear || 0) + ' × 32 oz bottles · ' + (ytd.waterGlassesPastYear || 0) + ' glasses';
        document.getElementById('ytd-steps').textContent = (ytd.stepsYtd || 0).toLocaleString();
        document.getElementById('ytd-distance').textContent =
            (ytd.distanceMilesYtd || 0) + ' miles · ' + (ytd.caloriesYtd || 0).toLocaleString() + ' kcal';
        document.getElementById('ytd-dental').textContent = (ytd.dentalSessionsYtd || 0).toLocaleString();
        document.getElementById('ytd-checkins').textContent = (ytd.checkinsYtd || 0).toLocaleString();

        if (typeof data.walletBalance === 'number') {
            document.getElementById('wallet-pill').textContent = data.walletBalance.toFixed(2) + ' BIT$';
        }

        const rec = data.recommendations || {};
        if (rec.missingCalories !== undefined) {
            document.getElementById('rec-missing-cal').textContent = (rec.missingCalories || 0).toLocaleString() + ' kcal';
            document.getElementById('rec-cal-detail').textContent =
                (rec.consumedCalories || 0).toLocaleString() + ' / ' + (rec.targetCalories || 2200).toLocaleString() + ' kcal logged today';
        }
        if (rec.wakeUpTime) document.getElementById('rec-wake').textContent = rec.wakeUpTime;
        if (rec.windDownTime) document.getElementById('rec-winddown').textContent = 'Wind down at ' + rec.windDownTime + ' · Daily Breath';
        if (rec.busSchedule) document.getElementById('rec-bus').textContent = rec.busSchedule;

        const mp = data.medicalProfile || {};
        if (mp.age !== null && mp.age !== undefined) document.getElementById('mp-age').value = mp.age;
        if (mp.dateOfBirth) document.getElementById('mp-dob').value = mp.dateOfBirth;
        if (mp.bloodType) document.getElementById('mp-blood').value = mp.bloodType;
        if (mp.heightCm !== null && mp.heightCm !== undefined) document.getElementById('mp-height').value = mp.heightCm;
        if (mp.weightKg !== null && mp.weightKg !== undefined) document.getElementById('mp-weight').value = mp.weightKg;
        if (mp.primaryClinic) document.getElementById('mp-clinic').value = mp.primaryClinic;
        if (mp.emergencyContact) document.getElementById('mp-emergency').value = mp.emergencyContact;
        if (mp.allergies) document.getElementById('mp-allergies').value = mp.allergies;
        if (mp.medications) document.getElementById('mp-medications').value = mp.medications;
        if (mp.conditions) document.getElementById('mp-conditions').value = mp.conditions;
    } catch (err) {
        console.error('Failed to load Beyond ID health data', err);
    }
}

async function logWater(glasses) {
    const today = new Date().toISOString().slice(0, 10);
    await fetch(API_URL + '?action=sync', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ waterLog: { glasses, date: today, memberID: 'self' } })
    });
    loadHealthData();
}

document.getElementById('medical-profile-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const status = document.getElementById('save-status');
    status.textContent = 'Saving…';
    const payload = {
        medicalProfile: {
            age: document.getElementById('mp-age').value,
            dateOfBirth: document.getElementById('mp-dob').value,
            bloodType: document.getElementById('mp-blood').value,
            heightCm: document.getElementById('mp-height').value,
            weightKg: document.getElementById('mp-weight').value,
            primaryClinic: document.getElementById('mp-clinic').value,
            emergencyContact: document.getElementById('mp-emergency').value,
            allergies: document.getElementById('mp-allergies').value,
            medications: document.getElementById('mp-medications').value,
            conditions: document.getElementById('mp-conditions').value
        }
    };
    const res = await fetch(API_URL + '?action=sync', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const out = await res.json();
    status.textContent = out.ok ? 'Saved to Beyond ID ✓' : ('Error: ' + (out.error || 'Failed'));
    setTimeout(() => { status.textContent = ''; }, 3000);
});

loadHealthData();
</script>
<?php require __DIR__ . '/../includes/dashboard-footer.php'; ?>
</body>
</html>
