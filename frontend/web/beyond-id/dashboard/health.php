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
<title>Beyond ID · Connected Health &amp; Kitchen Profile</title>
<style>
:root{--bg:#f4f7fc;--surface:#fff;--ink:#172334;--quiet:#526176;--accent:#0d9488;--purple:#6366f1;--green:#405b42;--edge:rgba(23,35,52,.12)}
*{box-sizing:border-box}
body{margin:0;background:radial-gradient(circle at 90% 0,#dff7f3,transparent 35%),var(--bg);color:var(--ink);font-family:system-ui,-apple-system,sans-serif}
.shell{max-width:1180px;margin:auto;padding:22px}
.top{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-bottom:18px}
.brand{font-weight:900;font-size:18px;text-decoration:none;color:var(--ink)}
.actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:9px 14px;border-radius:12px;background:var(--surface);color:var(--ink);border:1px solid var(--edge);text-decoration:none;font-weight:700;cursor:pointer;font-size:13px}
.btn.primary{background:linear-gradient(90deg,var(--accent),var(--purple));color:#fff;border:0}
.btn.kitchen{background:var(--green);color:#fff;border:0}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
.tab-btn{padding:10px 16px;border-radius:999px;border:1px solid var(--edge);background:var(--surface);font:inherit;font-size:13px;font-weight:800;cursor:pointer;color:var(--quiet)}
.tab-btn.active{background:var(--ink);color:#fff;border-color:var(--ink)}
.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}
.grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:20px}
.grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.stat{background:var(--surface);border:1px solid var(--edge);border-radius:18px;padding:18px;box-shadow:0 8px 24px rgba(23,35,52,.05)}
.stat small{display:block;color:var(--quiet);font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.05em}
.stat strong{display:block;font-size:26px;margin:6px 0 3px;font-weight:900}
.stat span{font-size:12px;color:var(--quiet)}
.card{background:var(--surface);border:1px solid var(--edge);border-radius:22px;padding:22px;margin-bottom:20px;box-shadow:0 12px 32px rgba(23,35,52,.06)}
.card h2{margin:0 0 6px;font-size:20px}
.card p.sub{margin:0 0 16px;color:var(--quiet);font-size:14px}
.svc-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:800;background:#e6f7ee;color:#146c43}
.svc-pill.ready{background:#eef2ff;color:#4338ca}
.form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.field{display:flex;flex-direction:column;gap:6px}
.field.full{grid-column:1/-1}
.field label{font-size:11px;font-weight:800;color:var(--quiet);text-transform:uppercase;letter-spacing:.05em}
.field input,.field select,.field textarea{padding:10px 12px;border-radius:10px;border:1px solid var(--edge);font:inherit;background:#fbfcfe}
.field textarea{min-height:68px;resize:vertical}
.row-actions{display:flex;align-items:center;gap:10px;margin-top:14px;flex-wrap:wrap}
.status-msg{font-size:13px;font-weight:700;color:var(--accent)}
.list{list-style:none;margin:0;padding:0;display:grid;gap:8px}
.list li{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:11px 14px;border-radius:12px;border:1px solid var(--edge);background:#fbfcfe;font-size:13px}
.list li small{display:block;color:var(--quiet);font-size:12px}
.recipe-mini{display:flex;flex-direction:column;gap:8px;padding:14px;border-radius:14px;border:1px solid var(--edge);background:#fbfcfe}
.recipe-mini strong{font-size:15px}
.recipe-mini p{margin:0;font-size:12px;color:var(--quiet);line-height:1.4}
.bridge-box{padding:16px;border-radius:16px;border:1px solid #bfd3bf;background:linear-gradient(180deg,#f9fcf8 0%,#eff6ec 100%);margin-bottom:16px}
.bridge-top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px}
.bridge-top strong{font-size:18px;color:var(--green)}
.panel-section[hidden]{display:none}
@media(max-width:960px){.grid,.grid-3{grid-template-columns:repeat(2,minmax(0,1fr))}.grid-2,.form-grid{grid-template-columns:1fr}}
@media(max-width:560px){.grid,.grid-3{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="shell">
    <header class="top">
        <a class="brand" href="index.php">← Beyond ID Dashboard</a>
        <div class="actions">
            <span class="btn" id="wallet-pill"><?= number_format($walletBalance, 2) ?> BIT$</span>
            <a class="btn" href="wallet.php">Beyond Pay Wallet</a>
            <a class="btn kitchen" href="/recipe/">Full Kitchen Planner ↗</a>
            <a class="btn primary" href="/beyond-health/">Beyond Health Mobile ↗</a>
        </div>
    </header>

    <section class="card" style="padding:20px 24px">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:14px;flex-wrap:wrap">
            <div>
                <small style="font-weight:800;letter-spacing:.08em;color:var(--accent);text-transform:uppercase">Unified Beyond ID Profile</small>
                <h1 style="margin:4px 0 6px;font-size:clamp(24px,4vw,34px)">Connected Health &amp; Kitchen Hub</h1>
                <p class="sub" style="margin:0">Signed in as <strong><?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?></strong>. Every connected health service, meal/calorie log, Flashfood deal, and your Bridge Budget live here.</p>
            </div>
        </div>
    </section>

    <div class="tabs" role="tablist" aria-label="Beyond ID Health & Kitchen sections">
        <button type="button" class="tab-btn active" data-tab="overview">Connected Services</button>
        <button type="button" class="tab-btn" data-tab="kitchen">Kitchen, Calories &amp; Bridge Budget</button>
        <button type="button" class="tab-btn" data-tab="health">Check-ins, Vision &amp; Care</button>
        <button type="button" class="tab-btn" data-tab="profile">Medical Baseline</button>
    </div>

    <div class="panel-section" data-panel="overview">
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
                <small>Calories Today (Kitchen)</small>
                <strong id="rec-missing-cal">2,200 kcal</strong>
                <span id="rec-cal-detail">0 / 2,200 kcal logged today</span>
            </article>
            <article class="stat">
                <small>Dental &amp; Check-ins (YTD)</small>
                <strong id="ytd-dental">0 · 0</strong>
                <span id="ytd-checkins">0 dental · 0 check-ins</span>
            </article>
        </section>

        <section class="card">
            <h2>All Connected Health &amp; Kitchen Services</h2>
            <p class="sub">Live connection state across Beyond Health, Beyond Kitchen, Daily Breath, and Beyond Pay Wallet.</p>
            <div class="grid" id="connected-services-grid" style="margin-bottom:0"></div>
        </section>

        <section class="card">
            <h2>Daily Ecosystem Recommendations</h2>
            <div class="grid-3">
                <article class="stat">
                    <small>Nutrition &amp; Kitchen</small>
                    <strong id="rec-kitchen-headline" style="font-size:17px">Loading…</strong>
                    <span id="rec-protein-detail">0g protein logged today</span>
                </article>
                <article class="stat">
                    <small>Recommended Wake-Up</small>
                    <strong id="rec-wake" style="font-size:20px">05:45 AM</strong>
                    <span id="rec-winddown">Wind down at 10:00 PM · Daily Breath</span>
                </article>
                <article class="stat">
                    <small>Transit &amp; Dinner Rhythm</small>
                    <strong id="rec-bus" style="font-size:15px;line-height:1.35">3:45 PM pack-up · 4:00 PM #40 Bus</strong>
                    <span>Arrives home in time for 5:00 PM dinner</span>
                </article>
            </div>
        </section>
    </div>

    <div class="panel-section" data-panel="kitchen" hidden>
        <div class="grid-2">
            <section class="card">
                <h2>Log Food &amp; Calories to Beyond ID</h2>
                <p class="sub">Every meal logged here updates your Beyond ID daily calorie &amp; protein target.</p>
                <form id="food-log-form" class="form-grid" style="grid-template-columns:1fr 1fr">
                    <div class="field" style="grid-column:1/-1">
                        <label for="fl-title">Meal / Food Item</label>
                        <input id="fl-title" type="text" required placeholder="e.g. Amooza Twist Cheese (4 sticks) + Reese's">
                    </div>
                    <div class="field">
                        <label for="fl-cals">Calories (kcal)</label>
                        <input id="fl-cals" type="number" min="0" max="5000" required placeholder="e.g. 520">
                    </div>
                    <div class="field">
                        <label for="fl-protein">Protein (g)</label>
                        <input id="fl-protein" type="number" min="0" max="300" placeholder="e.g. 24">
                    </div>
                    <div class="field full row-actions" style="margin-top:4px">
                        <button class="btn kitchen" type="submit">Log Meal to Health Profile</button>
                        <span class="status-msg" id="food-status"></span>
                    </div>
                </form>
                <h3 style="margin:18px 0 8px;font-size:15px">Recent Food Logs</h3>
                <ul class="list" id="food-logs-list"></ul>
            </section>

            <section class="card">
                <h2>Signed-In Bridge Budget &amp; Travel Plan</h2>
                <p class="sub">Synced with Beyond Pay Wallet (`$45.97` TD + `$110` Cash + `$1,060` − `$20` − `$750` Rent).</p>
                <div class="bridge-box" id="id-bridge-summary">Loading bridge budget…</div>
                <h3 style="margin:14px 0 8px;font-size:15px">Flashfood 50%+ Off Rescue Deals</h3>
                <ul class="list" id="id-flashfood-list"></ul>
            </section>
        </div>

        <section class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                <div>
                    <h2 style="margin:0 0 4px">Beyond Kitchen Recipes</h2>
                    <p class="sub" style="margin:0">Pick a budget-friendly recipe and log it straight to your Beyond ID calorie tracker.</p>
                </div>
                <input id="id-recipe-search" type="search" placeholder="Search recipes or ingredients…" style="padding:9px 12px;border-radius:10px;border:1px solid var(--edge);min-width:220px">
            </div>
            <div class="grid-3" id="id-recipes-grid"></div>
        </section>
    </div>

    <div class="panel-section" data-panel="health" hidden>
        <div class="grid-2">
            <section class="card">
                <h2>Daily Check-In</h2>
                <p class="sub">Log mood, energy, stress, and sleep directly to your Beyond ID health timeline.</p>
                <form id="checkin-form" class="form-grid" style="grid-template-columns:1fr 1fr">
                    <div class="field">
                        <label for="ck-mood">Mood</label>
                        <select id="ck-mood">
                            <option value="Calm">Calm</option>
                            <option value="Focused">Focused</option>
                            <option value="Energized">Energized</option>
                            <option value="Tired">Tired</option>
                            <option value="Stressed">Stressed</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="ck-energy">Energy (1–5)</label>
                        <input id="ck-energy" type="number" min="1" max="5" value="4">
                    </div>
                    <div class="field">
                        <label for="ck-stress">Stress (1–5)</label>
                        <input id="ck-stress" type="number" min="1" max="5" value="2">
                    </div>
                    <div class="field">
                        <label for="ck-sleep">Sleep (1–5)</label>
                        <input id="ck-sleep" type="number" min="1" max="5" value="4">
                    </div>
                    <div class="field full">
                        <label for="ck-note">Note</label>
                        <input id="ck-note" type="text" placeholder="Optional check-in note">
                    </div>
                    <div class="field full row-actions" style="margin-top:4px">
                        <button class="btn primary" type="submit">Save Check-In</button>
                        <span class="status-msg" id="checkin-status"></span>
                    </div>
                </form>
                <h3 style="margin:18px 0 8px;font-size:15px">Recent Check-Ins</h3>
                <ul class="list" id="checkins-list"></ul>
            </section>

            <section class="card">
                <h2>Daily Routines &amp; Practitioner Q&amp;A</h2>
                <p class="sub">Synced routines, vision prescriptions, and doctor/dentist questions.</p>
                <h3 style="margin:0 0 8px;font-size:14px">Routines</h3>
                <ul class="list" id="routines-list" style="margin-bottom:16px"></ul>
                <h3 style="margin:0 0 8px;font-size:14px">Vision Prescriptions</h3>
                <ul class="list" id="vision-list" style="margin-bottom:16px"></ul>
                <h3 style="margin:0 0 8px;font-size:14px">Practitioner Questions</h3>
                <ul class="list" id="questions-list"></ul>
            </section>
        </div>
    </div>

    <div class="panel-section" data-panel="profile" hidden>
        <section class="card">
            <h2>Beyond ID Medical Baseline</h2>
            <p class="sub">Your core medical profile tied to your Beyond ID account (<?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?>).</p>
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
</div>

<script>
const API_URL = '../api/health.php';
let loadedRecipes = [];
let loadedFlashfood = [];

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

document.querySelectorAll('.tab-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.tab;
        document.querySelectorAll('.tab-btn').forEach((b) => b.classList.toggle('active', b === btn));
        document.querySelectorAll('.panel-section').forEach((p) => { p.hidden = p.dataset.panel !== target; });
    });
});

function renderConnectedServices(services) {
    const grid = document.getElementById('connected-services-grid');
    if (!grid) return;
    grid.innerHTML = (services || []).map((svc) => `
        <article class="stat">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px">
                <small style="margin:0">${esc(svc.name)}</small>
                <span class="svc-pill ${svc.status === 'Connected' ? '' : 'ready'}">${esc(svc.status)}</span>
            </div>
            <strong style="font-size:17px">${esc(svc.summary)}</strong>
        </article>
    `).join('');
}

function renderBridgeSummary(plan) {
    const box = document.getElementById('id-bridge-summary');
    if (!box) return;
    if (!plan) {
        box.textContent = 'Bridge plan unavailable.';
        return;
    }
    const envelopes = Array.isArray(plan.envelopes) ? plan.envelopes : [];
    const totalSpentOrCap = envelopes.reduce((sum, e) => {
        const val = (e.actual !== null && e.actual !== undefined && e.actual !== '') ? Number(e.actual) : Number(e.cap || 0);
        return sum + (Number.isFinite(val) ? val : 0);
    }, 0);
    const bal = Number(plan.running_balance || 445.97);
    const buffer = bal - totalSpentOrCap;
    box.innerHTML = `
        <div class="bridge-top">
            <div>
                <div style="font-size:12px;font-weight:800;color:var(--green)">${esc(plan.title || 'Bridge Budget')}</div>
                <strong>${buffer >= 0 ? '+' : '-'}$${Math.abs(buffer).toFixed(2)} ${esc(plan.currency || 'CAD')} Jan 6 Buffer</strong>
            </div>
            <a class="btn kitchen" href="/recipe/#bridgePlanCard">Edit in Kitchen ↗</a>
        </div>
        <div style="font-size:12px;color:var(--quiet);margin-bottom:8px">
            Running balance: <strong>$${bal.toFixed(2)}</strong> · Planned/Actual spend: <strong>$${totalSpentOrCap.toFixed(2)}</strong> · Uber One: <strong>${plan.uber_one_active ? 'Active ($0 delivery)' : 'Off'}</strong>
        </div>
        <ul class="list">
            ${envelopes.map((e) => `<li><span>${esc(e.label)}</span><strong>$${Number(e.actual ?? e.cap ?? 0).toFixed(2)}</strong></li>`).join('')}
        </ul>
    `;
}

function renderRecipesList(query = '') {
    const grid = document.getElementById('id-recipes-grid');
    if (!grid) return;
    const q = query.trim().toLowerCase();
    const items = loadedRecipes.filter((r) => !q || r.name.toLowerCase().includes(q) || (r.description || '').toLowerCase().includes(q));
    grid.innerHTML = items.slice(0, 9).map((r) => `
        <article class="recipe-mini">
            <strong>${esc(r.name)}</strong>
            <p>${esc(r.description || '')}</p>
            <div style="font-size:11px;color:var(--quiet)">${r.timeMinutes} min · ${r.servings} servings · ~550 kcal/serving</div>
            <div class="row-actions" style="margin-top:auto">
                <button type="button" class="btn kitchen" onclick="quickLogRecipe('${esc(r.name)}', 550, 28)">Log 1 Serving</button>
                <a class="btn" href="/recipe/#recipes">View</a>
            </div>
        </article>
    `).join('');
}

async function quickLogRecipe(title, calories, proteinGrams) {
    await fetch(API_URL + '?action=sync', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            foodLog: { title, calories, proteinGrams, detail: 'Logged from Beyond ID Kitchen Hub', date: new Date().toISOString() }
        })
    });
    loadHealthData();
}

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
        document.getElementById('ytd-dental').textContent = (ytd.dentalSessionsYtd || 0) + ' · ' + (ytd.checkinsYtd || 0);
        document.getElementById('ytd-checkins').textContent =
            (ytd.dentalSessionsYtd || 0) + ' dental · ' + (ytd.checkinsYtd || 0) + ' check-ins';

        if (typeof data.walletBalance === 'number') {
            document.getElementById('wallet-pill').textContent = data.walletBalance.toFixed(2) + ' BIT$';
        }

        const rec = data.recommendations || {};
        if (rec.missingCalories !== undefined) {
            document.getElementById('rec-missing-cal').textContent = (rec.missingCalories || 0).toLocaleString() + ' kcal left';
            document.getElementById('rec-cal-detail').textContent =
                (rec.consumedCalories || 0).toLocaleString() + ' / ' + (rec.targetCalories || 2200).toLocaleString() + ' kcal logged today';
            document.getElementById('rec-kitchen-headline').textContent = rec.kitchenSuggestion || 'Balanced nutrition';
            document.getElementById('rec-protein-detail').textContent = (rec.consumedProtein || 0) + 'g protein logged today';
        }
        if (rec.wakeUpTime) document.getElementById('rec-wake').textContent = rec.wakeUpTime;
        if (rec.windDownTime) document.getElementById('rec-winddown').textContent = 'Wind down at ' + rec.windDownTime + ' · Daily Breath';
        if (rec.busSchedule) document.getElementById('rec-bus').textContent = rec.busSchedule;

        renderConnectedServices(data.connectedServices || []);
        renderBridgeSummary(data.bridgePlan || null);

        const foodList = document.getElementById('food-logs-list');
        const foodLogs = data.foodLogs || [];
        foodList.innerHTML = foodLogs.length
            ? foodLogs.slice(0, 8).map((f) => `<li><div><strong>${esc(f.title)}</strong><small>${esc((f.date || '').slice(0, 10))}</small></div><strong>${f.calories} kcal</strong></li>`).join('')
            : '<li><span>No meals logged yet today.</span><strong>0 kcal</strong></li>';

        const checkinsList = document.getElementById('checkins-list');
        checkinsList.innerHTML = (data.checkins || []).slice(0, 6).map((c) =>
            `<li><div><strong>${esc(c.mood)} · Energy ${c.energy}/5 · Sleep ${c.sleepRating}/5</strong><small>${esc(c.date)} ${c.note ? '· ' + esc(c.note) : ''}</small></div></li>`
        ).join('') || '<li><span>No check-ins logged yet.</span></li>';

        const routinesList = document.getElementById('routines-list');
        routinesList.innerHTML = (data.routines || []).slice(0, 6).map((r) =>
            `<li><span>${r.isComplete ? '✓ ' : ''}${esc(r.title)}</span><small>${esc(r.dueTime)}</small></li>`
        ).join('') || '<li><span>No routines synced yet.</span></li>';

        const visionList = document.getElementById('vision-list');
        visionList.innerHTML = (data.visionPrescriptions || []).slice(0, 4).map((v) =>
            `<li><div><strong>${esc(v.clinic)} (${esc(v.glassesType)})</strong><small>OD ${v.odSphere}/${v.odCylinder} · OS ${v.osSphere}/${v.osCylinder} · PD ${v.pupillaryDistance}</small></div><small>${esc(v.prescriptionDate)}</small></li>`
        ).join('') || '<li><span>No vision prescriptions synced yet.</span></li>';

        const qList = document.getElementById('questions-list');
        qList.innerHTML = (data.practitionerQuestions || []).slice(0, 6).map((q) =>
            `<li><div><strong>${esc(q.practitionerType)}</strong><small>${esc(q.question)}</small></div><span>${q.isDiscussed ? 'Discussed' : 'Open'}</span></li>`
        ).join('') || '<li><span>No practitioner questions saved yet.</span></li>';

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

async function loadKitchenAssets() {
    try {
        const [rRes, fRes] = await Promise.all([
            fetch('/recipe/data/recipes.json'),
            fetch('/recipe/data/flashfood-deals.json')
        ]);
        if (rRes.ok) {
            loadedRecipes = await rRes.json();
            renderRecipesList();
        }
        if (fRes.ok) {
            loadedFlashfood = await fRes.json();
            const ffList = document.getElementById('id-flashfood-list');
            if (ffList) {
                ffList.innerHTML = loadedFlashfood.slice(0, 4).map((d) =>
                    `<li><div><strong>${esc(d.title)}</strong><small>${esc(d.pickupWindow)} · -${d.discountPercent}% off</small></div><strong>$${Number(d.flashfoodPrice).toFixed(2)}</strong></li>`
                ).join('');
            }
        }
    } catch (e) {}
}

document.getElementById('id-recipe-search')?.addEventListener('input', (e) => {
    renderRecipesList(e.target.value);
});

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

document.getElementById('food-log-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const status = document.getElementById('food-status');
    status.textContent = 'Logging…';
    const res = await fetch(API_URL + '?action=sync', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            foodLog: {
                title: document.getElementById('fl-title').value,
                calories: Number(document.getElementById('fl-cals').value || 0),
                proteinGrams: Number(document.getElementById('fl-protein').value || 0),
                date: new Date().toISOString()
            }
        })
    });
    const out = await res.json();
    status.textContent = out.ok ? 'Logged to Beyond ID ✓' : ('Error: ' + (out.error || 'Failed'));
    if (out.ok) {
        e.target.reset();
        loadHealthData();
    }
    setTimeout(() => { status.textContent = ''; }, 3000);
});

document.getElementById('checkin-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const status = document.getElementById('checkin-status');
    status.textContent = 'Saving…';
    const res = await fetch(API_URL + '?action=sync', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            checkins: [{
                id: 'chk_' + Date.now(),
                memberID: 'self',
                mood: document.getElementById('ck-mood').value,
                energy: Number(document.getElementById('ck-energy').value || 3),
                stress: Number(document.getElementById('ck-stress').value || 2),
                sleepRating: Number(document.getElementById('ck-sleep').value || 3),
                note: document.getElementById('ck-note').value,
                date: new Date().toISOString().slice(0, 10)
            }]
        })
    });
    const out = await res.json();
    status.textContent = out.ok ? 'Check-in saved ✓' : ('Error: ' + (out.error || 'Failed'));
    if (out.ok) loadHealthData();
    setTimeout(() => { status.textContent = ''; }, 3000);
});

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
loadKitchenAssets();
</script>
<?php require __DIR__ . '/../includes/dashboard-footer.php'; ?>
</body>
</html>
