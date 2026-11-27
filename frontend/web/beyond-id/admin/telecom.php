<?php
declare(strict_types=1);

require __DIR__ . '/../includes/admin-check.php';
require_once __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../beyond-phone/api/telecom-core.php';

$telecomDb = beyond_db();
telecom_init_schema($telecomDb);

$notice = '';
$noticeType = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'sim_incoming') {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $notice = 'Your security token expired. Refresh the page and try again.';
        $noticeType = 'danger';
    } else {
        $simFrom = telecom_normalize_e164((string)($_POST['from'] ?? '+16042586909'));
        if ($simFrom === '') {
            $simFrom = '+16042586909';
        }
        $simExt = preg_replace('/\D+/', '', (string)($_POST['ext'] ?? '6909')) ?? '6909';
        $simMode = (string)($_POST['routing_mode'] ?? 'gateway_extension');
        if (!in_array($simMode, ['gateway_extension', 'gateway_smart_match'], true)) {
            $simMode = 'gateway_extension';
        }
        $targetLine = telecom_lookup_destination($telecomDb, $simExt);
        if (is_array($targetLine)) {
            $targetUserId = (int)$targetLine['user_id'] > 0 ? (int)$targetLine['user_id'] : (int)($_SESSION['user_id'] ?? 0);
            $simSid = 'CA' . bin2hex(random_bytes(10));
            $simNotes = 'Admin simulated inbound call via ' . BEYOND_GATEWAY_DISPLAY . ' → EXT ' . $simExt;
            telecom_bind_gateway_session($telecomDb, $simFrom, $targetUserId, (string)$targetLine['e164_number'], $simExt, 'voice');
            $ins = $telecomDb->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, notes, started_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'ringing', 0, ?, ?)");
            $ins->execute([
                $simSid,
                $targetUserId,
                $simFrom,
                (string)$targetLine['e164_number'],
                $simExt,
                $simMode,
                $simNotes,
                gmdate('Y-m-d H:i:s'),
            ]);
            $notice = 'Simulated inbound call dispatched to EXT ' . $simExt . ' (' . $targetLine['formatted_number'] . ').';
        } else {
            $notice = 'Target extension ' . $simExt . ' was not found in active lines.';
            $noticeType = 'danger';
        }
    }
}

$rawNumbers = $telecomDb->query("SELECT * FROM beyond_telecom_numbers WHERE status = 'active' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$numbers = array_values(array_filter($rawNumbers, static function (array $row): bool {
    return !preg_match('/^\+1\d{3}555\d{4}$/', (string)($row['e164_number'] ?? ''));
}));

$calls = $telecomDb->query("SELECT * FROM beyond_telecom_calls ORDER BY id DESC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC);
$sessions = $telecomDb->query("SELECT * FROM beyond_telecom_sessions ORDER BY last_activity_at DESC LIMIT 25")->fetchAll(PDO::FETCH_ASSOC);

$totalCalls = (int)$telecomDb->query("SELECT COUNT(*) FROM beyond_telecom_calls")->fetchColumn();
$activeCalls = (int)$telecomDb->query("SELECT COUNT(*) FROM beyond_telecom_calls WHERE status IN ('ringing','queued','in_progress')")->fetchColumn();
$completedCalls = (int)$telecomDb->query("SELECT COUNT(*) FROM beyond_telecom_calls WHERE status = 'completed'")->fetchColumn();

$title = 'Telecom Switchboard';
require __DIR__ . '/../includes/admin-header.php';
require __DIR__ . '/../includes/admin-sidebar.php';
?>
<style>
.telecom-admin-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:14px; margin:20px 0; }
.telecom-arch-strip { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; padding:16px 18px; border:1px solid var(--border); border-radius:14px; background:var(--panel2); margin-bottom:20px; }
.telecom-arch-node strong { display:block; font-size:14px; }
.telecom-arch-node small { color:var(--muted); font-size:12px; }
.telecom-table-wrap { overflow-x:auto; }
.telecom-table { width:100%; border-collapse:collapse; font-size:13px; }
.telecom-table th, .telecom-table td { padding:10px 12px; text-align:left; border-bottom:1px solid var(--border); }
.telecom-table th { color:var(--muted); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; }
.telecom-sim-form { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:12px; align-items:end; margin-top:14px; }
.telecom-sim-form label { display:block; font-size:12px; color:var(--muted); margin-bottom:6px; font-weight:600; }
.telecom-sim-form input, .telecom-sim-form select { width:100%; padding:10px 12px; border-radius:10px; border:1px solid var(--border); background:var(--bg); color:var(--text); }
.telecom-pill { display:inline-block; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.telecom-pill.active { background:rgba(16,185,129,.16); color:#34d399; }
.telecom-pill.pending { background:rgba(245,158,11,.16); color:#fbbf24; }
.telecom-pill.missed { background:rgba(239,68,68,.16); color:#f87171; }
.telecom-pill.completed { background:rgba(56,189,248,.16); color:#38bdf8; }
</style>
<section class="content">
  <div class="page-heading" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
    <div>
      <p class="eyebrow">Operations · Carrier Switchboard</p>
      <h1>Beyond Phone Gateway Switchboard &amp; Call History</h1>
      <p class="muted">Private administrator console for Telnyx carrier lines, PSTN routing, smart-match sessions, and full call history.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      <a class="btn btn-secondary" href="/beyond-phone/" target="_blank" rel="noopener">Open Dialer ↗</a>
      <a class="btn btn-secondary" href="telecom.php">↻ Refresh</a>
    </div>
  </div>

  <?php if ($notice !== ''): ?>
    <div class="card" role="status" style="margin-bottom:18px;border-color:var(--<?= e($noticeType === 'ok' ? 'good' : 'bad') ?>);">
      <?= e($notice) ?>
    </div>
  <?php endif; ?>

  <div class="telecom-admin-grid" aria-label="Switchboard metrics">
    <article class="tile">
      <div class="tile-head"><span class="metric-trend">Carrier Pool</span></div>
      <div class="metric-value"><?= count($numbers) ?></div>
      <p>Configured Telecom Lines</p>
    </article>
    <article class="tile">
      <div class="tile-head"><span class="metric-trend">Live</span></div>
      <div class="metric-value"><?= $activeCalls ?></div>
      <p>Active / Ringing Calls</p>
    </article>
    <article class="tile">
      <div class="tile-head"><span class="metric-trend">Connected</span></div>
      <div class="metric-value"><?= $completedCalls ?></div>
      <p>Completed Calls</p>
    </article>
    <article class="tile">
      <div class="tile-head"><span class="metric-trend">All-Time</span></div>
      <div class="metric-value"><?= $totalCalls ?></div>
      <p>Total Logged Calls</p>
    </article>
  </div>

  <section class="card" style="margin-bottom:22px;">
    <div class="card-heading"><h2>Gateway Switchboard Architecture &amp; Carrier Trunk Inventory</h2></div>
    <div class="telecom-arch-strip">
      <div class="telecom-arch-node">
        <strong>Outside PSTN Caller</strong>
        <small>Toll-Free +1 (833) 777-0504 · CAN/US West +1 (604) 258-6909 · Direct +1 (236) 482-0613</small>
      </div>
      <div>➔</div>
      <div class="telecom-arch-node">
        <strong>Beyond Carrier Switchboard</strong>
        <small>Telnyx Call Control (3101708124050949959) + WebRTC SIP (3102607687175636245)</small>
      </div>
      <div>➔</div>
      <div class="telecom-arch-node">
        <strong>CAN/US East Expansion</strong>
        <small>+1 (613) 304-7810 · Port Order Confirmed (Pending Carrier Cutover)</small>
      </div>
    </div>

    <div class="telecom-table-wrap">
      <table class="telecom-table">
        <thead>
          <tr>
            <th>Phone Number</th>
            <th>Line Role &amp; Region</th>
            <th>Extension</th>
            <th>Line Type</th>
            <th>Carrier Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($numbers as $num): ?>
            <?php $isPendingPort = ((string)$num['e164_number'] === '+16133047810'); ?>
            <tr>
              <td><strong><?= e((string)$num['formatted_number']) ?></strong></td>
              <td><?= e((string)$num['label']) ?></td>
              <td><code>EXT <?= e((string)$num['extension']) ?></code></td>
              <td><?= e(strtoupper((string)$num['line_type'])) ?></td>
              <td>
                <?php if ($isPendingPort): ?>
                  <span class="telecom-pill pending">Pending Port (FOC Confirmed)</span>
                <?php else: ?>
                  <span class="telecom-pill active">Active on Telnyx</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card" style="margin-bottom:22px;">
    <div class="card-heading"><h2>Inbound Gateway Call Simulator</h2></div>
    <p class="muted" style="margin:6px 0 0;">Test incoming IVR extension or smart-match queue routing to any softphone extension.</p>
    <form method="post" class="telecom-sim-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="sim_incoming">
      <div>
        <label for="simFrom">Outside Caller E.164</label>
        <input id="simFrom" type="text" name="from" value="+1 (604) 258-6909">
      </div>
      <div>
        <label for="simMode">Routing Mode</label>
        <select id="simMode" name="routing_mode">
          <option value="gateway_extension">4-Digit IVR Extension</option>
          <option value="gateway_smart_match">Smart Session Caller-ID Match</option>
        </select>
      </div>
      <div>
        <label for="simExt">Target Extension</label>
        <select id="simExt" name="ext">
          <?php foreach ($numbers as $num): ?>
            <option value="<?= e((string)$num['extension']) ?>">EXT <?= e((string)$num['extension']) ?> — <?= e((string)$num['formatted_number']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button type="submit">⚡ Ring Softphone Queue</button>
      </div>
    </form>
  </section>

  <section class="card" style="margin-bottom:22px;">
    <div class="card-heading"><h2>Active Smart-Matching Gateway Sessions</h2></div>
    <div class="telecom-table-wrap">
      <table class="telecom-table">
        <thead>
          <tr>
            <th>Outside Caller</th>
            <th>Gateway Trunk</th>
            <th>Matched Line</th>
            <th>Extension</th>
            <th>Channel</th>
            <th>Last Activity (UTC)</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($sessions)): ?>
            <tr><td colspan="6" class="muted">No active external caller sticky sessions recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($sessions as $s): ?>
              <tr>
                <td><strong><?= e(telecom_format_display((string)$s['external_number'])) ?></strong></td>
                <td><?= e(telecom_format_display((string)$s['gateway_number'])) ?></td>
                <td><?= e(telecom_format_display((string)$s['virtual_number'])) ?></td>
                <td><code>EXT <?= e((string)$s['extension']) ?></code></td>
                <td><?= e(strtoupper((string)$s['channel'])) ?></td>
                <td><?= e((string)$s['last_activity_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <div class="card-heading"><h2>Call History &amp; Switchboard Telemetry</h2></div>
    <div class="telecom-table-wrap">
      <table class="telecom-table">
        <thead>
          <tr>
            <th>Call SID</th>
            <th>From</th>
            <th>To</th>
            <th>Mode</th>
            <th>Status</th>
            <th>Duration</th>
            <th>Notes</th>
            <th>Started (UTC)</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($calls)): ?>
            <tr><td colspan="8" class="muted">No calls recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($calls as $call): ?>
              <?php
              $st = (string)$call['status'];
              $pillClass = match ($st) {
                  'in_progress' => 'active',
                  'completed' => 'completed',
                  'ringing', 'queued' => 'pending',
                  default => 'missed',
              };
              $sec = (int)$call['duration_seconds'];
              $dur = sprintf('%02d:%02d', intdiv($sec, 60), $sec % 60);
              ?>
              <tr>
                <td><code><?= e(substr((string)$call['call_sid'], 0, 16)) ?>…</code></td>
                <td><strong><?= e(telecom_format_display((string)$call['from_number'])) ?></strong></td>
                <td><strong><?= e(telecom_format_display((string)$call['to_number'])) ?></strong></td>
                <td><code><?= e((string)$call['routing_mode']) ?></code></td>
                <td><span class="telecom-pill <?= e($pillClass) ?>"><?= e(strtoupper($st)) ?></span></td>
                <td><code><?= e($dur) ?></code></td>
                <td style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e((string)$call['notes']) ?>"><?= e((string)$call['notes']) ?></td>
                <td><?= e((string)$call['started_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
