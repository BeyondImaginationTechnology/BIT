<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/ecosystem.php';

beyond_nav_bootstrap('Beyond Health', ['balance' => 0, 'currency' => 'BITS', 'status' => 'v1.0']);

$sessionUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$sessionUserName = trim((string)($_SESSION['name'] ?? ''));
$sessionFirstName = $sessionUserName !== '' ? explode(' ', $sessionUserName)[0] : '';

// SQLite Helper with private var fallback and auto-migration
function beyond_health_db(): ?PDO {
    static $db = null;
    if ($db !== null) {
        return $db;
    }
    try {
        $dbPath = null;
        if (function_exists('beyond_private_file')) {
            $dbPath = beyond_private_file('db/beyond-health.sqlite', 'beyond-health.sqlite');
        } else {
            $candidates = [
                dirname(__DIR__, 3) . '/backend/db/beyond-health.sqlite',
                dirname(__DIR__, 2) . '/backend/db/beyond-health.sqlite',
                __DIR__ . '/beyond-health.sqlite'
            ];
            foreach ($candidates as $cand) {
                if (file_exists($cand) || is_dir(dirname($cand))) {
                    $dbPath = $cand;
                    break;
                }
            }
        }
        if (!$dbPath) return null;
        if (!is_dir(dirname($dbPath))) {
            @mkdir(dirname($dbPath), 0755, true);
        }
        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA journal_mode=WAL;');
        $pdo->exec("DROP TABLE IF EXISTS early_access_subscribers;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS health_profiles (
            user_id INTEGER NOT NULL DEFAULT 0,
            id TEXT NOT NULL,
            name TEXT NOT NULL,
            relationship TEXT NOT NULL,
            age_summary TEXT NOT NULL,
            accent TEXT NOT NULL DEFAULT 'teal',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, id)
        );");
        $pdo->exec("CREATE TABLE IF NOT EXISTS health_logs (
            user_id INTEGER NOT NULL DEFAULT 0,
            id TEXT NOT NULL,
            member_id TEXT NOT NULL,
            category TEXT NOT NULL,
            title TEXT NOT NULL,
            detail TEXT NOT NULL,
            attachment_label TEXT,
            metrics_json TEXT,
            logged_at TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, id)
        );");
        $pdo->exec("CREATE TABLE IF NOT EXISTS health_checkins (
            user_id INTEGER NOT NULL DEFAULT 0,
            id TEXT NOT NULL,
            member_id TEXT NOT NULL,
            mood TEXT NOT NULL,
            energy INTEGER NOT NULL,
            stress INTEGER NOT NULL,
            sleep_rating INTEGER NOT NULL,
            note TEXT,
            logged_date TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, id)
        );");
        $pdo->exec("CREATE TABLE IF NOT EXISTS health_routines (
            user_id INTEGER NOT NULL DEFAULT 0,
            id TEXT NOT NULL,
            member_id TEXT NOT NULL,
            title TEXT NOT NULL,
            category TEXT NOT NULL,
            due_time TEXT NOT NULL,
            is_complete INTEGER NOT NULL DEFAULT 0,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, id)
        );");
        $pdo->exec("CREATE TABLE IF NOT EXISTS health_water_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL DEFAULT 0,
            member_id TEXT NOT NULL DEFAULT 'self',
            glasses INTEGER NOT NULL DEFAULT 1,
            is_overnight INTEGER NOT NULL DEFAULT 0,
            logged_date TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );");
        // Helpful indices for user queries
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_health_profiles_user ON health_profiles(user_id);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_health_logs_user ON health_logs(user_id, logged_at);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_health_checkins_user ON health_checkins(user_id, logged_date);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_health_routines_user ON health_routines(user_id, member_id);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_health_water_user ON health_water_logs(user_id, logged_date);");
        // Purge any legacy scaffold rows if present
        $pdo->exec("DELETE FROM health_logs WHERE id LIKE 'seed-%' OR member_id IN ('mia','zak','nana');");
        $pdo->exec("DELETE FROM health_checkins WHERE member_id IN ('mia','zak','nana');");
        $pdo->exec("DELETE FROM health_routines WHERE member_id IN ('mia','zak','nana');");
        $db = $pdo;
        return $db;
    } catch (Throwable $e) {
        return null;
    }
}

// REST Sync Endpoints
if (isset($_GET['api'])) {
    header('Content-Type: application/json; charset=utf-8');
    $db = beyond_health_db();
    $action = $_GET['api'];

    if ($action === 'status') {
        echo json_encode([
            'status' => 'ok',
            'version' => '1.0.0',
            'database' => $db ? 'connected' : 'local_storage_fallback',
            'user' => [
                'id' => $sessionUserId,
                'name' => $sessionUserName,
                'firstName' => $sessionFirstName
            ]
        ]);
        exit;
    }

    if ($action === 'load') {
        if (!$db) {
            echo json_encode(['error' => 'Database unavailable', 'members' => [], 'entries' => [], 'checkins' => [], 'routines' => []]);
            exit;
        }
        try {
            $stmtM = $db->prepare("SELECT id, name, relationship, age_summary AS ageSummary, accent FROM health_profiles WHERE user_id = ? ORDER BY created_at ASC");
            $stmtM->execute([$sessionUserId]);
            $members = $stmtM->fetchAll();

            $stmtE = $db->prepare("SELECT id, member_id AS memberID, category, title, detail, attachment_label AS attachmentLabel, metrics_json, logged_at AS date FROM health_logs WHERE user_id = ? ORDER BY logged_at DESC LIMIT 500");
            $stmtE->execute([$sessionUserId]);
            $entries = [];
            while ($row = $stmtE->fetch()) {
                if (!empty($row['metrics_json'])) {
                    $row['metrics'] = json_decode($row['metrics_json'], true);
                }
                unset($row['metrics_json']);
                $entries[] = $row;
            }

            $stmtC = $db->prepare("SELECT id, member_id AS memberID, mood, energy, stress, sleep_rating AS sleepRating, note, logged_date AS date FROM health_checkins WHERE user_id = ? ORDER BY logged_date DESC LIMIT 120");
            $stmtC->execute([$sessionUserId]);
            $checkins = $stmtC->fetchAll();

            $stmtR = $db->prepare("SELECT id, member_id AS memberID, title, category, due_time AS dueTime, is_complete AS isComplete FROM health_routines WHERE user_id = ? ORDER BY due_time ASC");
            $stmtR->execute([$sessionUserId]);
            $routines = [];
            while ($row = $stmtR->fetch()) {
                $row['isComplete'] = (bool)$row['isComplete'];
                $routines[] = $row;
            }

            echo json_encode([
                'success' => true,
                'user_id' => $sessionUserId,
                'members' => $members,
                'entries' => $entries,
                'checkins' => $checkins,
                'routines' => $routines
            ]);
            exit;
        } catch (Throwable $t) {
            http_response_code(500);
            echo json_encode(['error' => $t->getMessage()]);
            exit;
        }
    }

    if ($action === 'clear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($sessionUserId <= 0) {
            // Guest session: signal client clear
            echo json_encode(['cleared' => true, 'guest' => true]);
            exit;
        }
        if ($db) {
            try {
                $db->beginTransaction();
                $db->prepare("DELETE FROM health_profiles WHERE user_id = ?")->execute([$sessionUserId]);
                $db->prepare("DELETE FROM health_logs WHERE user_id = ?")->execute([$sessionUserId]);
                $db->prepare("DELETE FROM health_checkins WHERE user_id = ?")->execute([$sessionUserId]);
                $db->prepare("DELETE FROM health_routines WHERE user_id = ?")->execute([$sessionUserId]);
                $db->prepare("DELETE FROM health_water_logs WHERE user_id = ?")->execute([$sessionUserId]);
                $db->commit();
                echo json_encode(['cleared' => true, 'user_id' => $sessionUserId]);
                exit;
            } catch (Throwable $t) {
                if ($db->inTransaction()) $db->rollBack();
                http_response_code(500);
                echo json_encode(['cleared' => false, 'error' => $t->getMessage()]);
                exit;
            }
        }
        echo json_encode(['cleared' => true]);
        exit;
    }

    if ($action === 'sync' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON payload']);
            exit;
        }

        if ($db) {
            try {
                $db->beginTransaction();
                if (!empty($input['members']) && is_array($input['members'])) {
                    $stmt = $db->prepare("INSERT OR REPLACE INTO health_profiles (user_id, id, name, relationship, age_summary, accent) VALUES (?, ?, ?, ?, ?, ?)");
                    foreach ($input['members'] as $m) {
                        $stmt->execute([
                            $sessionUserId,
                            (string)($m['id'] ?? 'self'),
                            (string)($m['name'] ?? 'Me'),
                            (string)($m['relationship'] ?? 'You'),
                            (string)($m['ageSummary'] ?? 'Adult'),
                            (string)($m['accent'] ?? 'teal')
                        ]);
                    }
                }
                if (!empty($input['checkins']) && is_array($input['checkins'])) {
                    $stmt = $db->prepare("INSERT OR REPLACE INTO health_checkins (user_id, id, member_id, mood, energy, stress, sleep_rating, note, logged_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    foreach ($input['checkins'] as $c) {
                        $dateStr = substr((string)($c['date'] ?? $c['at'] ?? date('c')), 0, 10);
                        $stmt->execute([
                            $sessionUserId,
                            (string)($c['id'] ?? uniqid('c_')),
                            (string)($c['memberID'] ?? 'self'),
                            (string)($c['mood'] ?? 'Grounded'),
                            (int)($c['energy'] ?? 3),
                            (int)($c['stress'] ?? 3),
                            (int)($c['sleepRating'] ?? $c['sleep'] ?? 3),
                            (string)($c['note'] ?? ''),
                            $dateStr
                        ]);
                    }
                }
                if (!empty($input['entries']) && is_array($input['entries'])) {
                    $stmt = $db->prepare("INSERT OR REPLACE INTO health_logs (user_id, id, member_id, category, title, detail, attachment_label, metrics_json, logged_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    foreach ($input['entries'] as $entry) {
                        $stmt->execute([
                            $sessionUserId,
                            (string)($entry['id'] ?? uniqid('log_')),
                            (string)($entry['memberID'] ?? 'self'),
                            (string)($entry['category'] ?? 'Body'),
                            (string)($entry['title'] ?? 'Log'),
                            (string)($entry['detail'] ?? ''),
                            $entry['attachmentLabel'] ?? null,
                            isset($entry['metrics']) ? json_encode($entry['metrics']) : null,
                            (string)($entry['date'] ?? $entry['at'] ?? date('c'))
                        ]);
                    }
                }
                if (!empty($input['routines']) && is_array($input['routines'])) {
                    $stmt = $db->prepare("INSERT OR REPLACE INTO health_routines (user_id, id, member_id, title, category, due_time, is_complete) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    foreach ($input['routines'] as $rt) {
                        $stmt->execute([
                            $sessionUserId,
                            (string)($rt['id'] ?? uniqid('rt_')),
                            (string)($rt['memberID'] ?? 'self'),
                            (string)($rt['title'] ?? 'Routine'),
                            (string)($rt['category'] ?? 'Care'),
                            (string)($rt['dueTime'] ?? '8:00 AM'),
                            !empty($rt['isComplete']) ? 1 : 0
                        ]);
                    }
                }
                $db->commit();
                echo json_encode(['synced' => true, 'timestamp' => gmdate('c'), 'user_id' => $sessionUserId]);
                exit;
            } catch (Throwable $t) {
                if ($db->inTransaction()) $db->rollBack();
                echo json_encode(['synced' => false, 'error' => $t->getMessage()]);
                exit;
            }
        } else {
            echo json_encode(['synced' => true, 'storage' => 'client_persisted']);
            exit;
        }
    }

    if ($action === 'export_csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=beyond-health-export-' . date('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Member', 'Category', 'Title', 'Detail', 'Date']);
        if ($db) {
            $stmtExp = $db->prepare("SELECT id, member_id, category, title, detail, logged_at FROM health_logs WHERE user_id = ? ORDER BY logged_at DESC LIMIT 1000");
            $stmtExp->execute([$sessionUserId]);
            while ($r = $stmtExp->fetch()) {
                fputcsv($out, [$r['id'], $r['member_id'], $r['category'], $r['title'], $r['detail'], $r['logged_at']]);
            }
        }
        fclose($out);
        exit;
    }
}
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#0d1212">
  <meta name="description" content="Beyond Health 1.0 — Mind, Body & Family daily health companion.">
  <title>Beyond Health 1.0</title>
  <style>
    :root {
      --bg: #0d1212;
      --panel: #1a2221;
      --panel-soft: #253130;
      --line: #2e3d3b;
      --ink: #f0f7f5;
      --muted: #8ba29d;
      --teal: #29c2ad;
      --gold: #f2b347;
      --rose: #f05c7a;
      --sky: #5ca8f5;
      --leaf: #70c759;
      --smoke: #adadb8;
      --lavender: #a98af5;
      --radius: 12px;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      background: var(--bg);
      color: var(--ink);
      font: 14px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .shell { width: min(1200px, calc(100% - 32px)); margin: auto; }
    .top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 0;
      border-bottom: 1px solid var(--line);
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      font-weight: 900;
      font-size: 1.15rem;
      letter-spacing: -0.03em;
    }
    .mark {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: linear-gradient(135deg, var(--teal), var(--gold));
      display: grid;
      place-items: center;
      font-size: 20px;
      color: #0d1212;
    }
    .badge-v1 {
      background: var(--panel-soft);
      color: var(--teal);
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 0.72rem;
      font-weight: 800;
    }
    .app {
      display: grid;
      grid-template-columns: 210px 1fr;
      gap: 24px;
      padding: 20px 0 60px;
    }
    .side {
      background: var(--panel);
      border: 1px solid var(--line);
      border-radius: var(--radius);
      padding: 16px;
      height: max-content;
      position: sticky;
      top: 16px;
    }
    .eyebrow {
      display: block;
      color: var(--gold);
      font-size: 0.68rem;
      font-weight: 900;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      margin-bottom: 8px;
    }
    .nav { display: grid; gap: 4px; }
    .nav button {
      border: 0;
      background: transparent;
      text-align: left;
      border-radius: 8px;
      padding: 10px 12px;
      color: var(--muted);
      font: inherit;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .nav button.active, .nav button:hover {
      background: var(--panel-soft);
      color: var(--teal);
    }
    .family-bar {
      display: flex;
      gap: 8px;
      overflow-x: auto;
      padding-bottom: 8px;
      margin-bottom: 16px;
      align-items: center;
    }
    .family-chip {
      background: var(--panel);
      border: 1px solid var(--line);
      border-radius: 8px;
      padding: 8px 12px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 8px;
      color: var(--ink);
      font: inherit;
      font-size: 0.82rem;
      font-weight: 700;
      white-space: nowrap;
    }
    .family-chip.active {
      background: var(--panel-soft);
      border-color: var(--teal);
    }
    .family-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
    }
    .view { display: none; }
    .view.active { display: block; }
    .card {
      background: var(--panel);
      border: 1px solid var(--line);
      border-radius: var(--radius);
      padding: 20px;
      margin-bottom: 16px;
    }
    .card h2 {
      font-size: 1.35rem;
      letter-spacing: -0.03em;
      margin: 4px 0 10px;
    }
    .grid-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }
    .grid-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
    }
    .stat-tile {
      background: var(--panel-soft);
      padding: 12px 14px;
      border-radius: 8px;
    }
    .stat-tile small {
      display: block;
      color: var(--muted);
      font-size: 0.7rem;
      font-weight: 800;
      text-transform: uppercase;
    }
    .stat-tile strong {
      display: block;
      font-size: 1.25rem;
      font-weight: 900;
      margin-top: 2px;
    }
    .choices { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
    .choice-btn {
      border: 1px solid var(--line);
      background: var(--panel-soft);
      color: var(--ink);
      border-radius: 999px;
      padding: 7px 14px;
      font: inherit;
      font-size: 0.8rem;
      font-weight: 700;
      cursor: pointer;
    }
    .choice-btn.active {
      background: var(--gold);
      color: #0d1212;
      border-color: var(--gold);
    }
    .sliders {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin: 16px 0;
    }
    .slider-box {
      background: var(--panel-soft);
      padding: 10px 12px;
      border-radius: 8px;
    }
    .slider-box label {
      display: flex;
      justify-content: space-between;
      font-size: 0.74rem;
      font-weight: 800;
      color: var(--muted);
    }
    .slider-box output { color: var(--teal); font-weight: 900; }
    input[type=range] { width: 100%; accent-color: var(--teal); margin-top: 8px; }
    button.primary {
      background: var(--teal);
      color: #0d1212;
      border: 0;
      border-radius: 8px;
      padding: 10px 18px;
      font: inherit;
      font-weight: 800;
      cursor: pointer;
    }
    button.secondary {
      background: var(--panel-soft);
      color: var(--ink);
      border: 1px solid var(--line);
      border-radius: 8px;
      padding: 8px 14px;
      font: inherit;
      font-weight: 700;
      cursor: pointer;
    }
    button.secondary:hover { border-color: var(--teal); color: var(--teal); }
    .quick-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 0;
      border-bottom: 1px solid var(--line);
    }
    .quick-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .cat-pill {
      font-size: 0.7rem;
      font-weight: 800;
      padding: 4px 8px;
      border-radius: 999px;
      text-transform: uppercase;
    }
    .cat-Body { background: rgba(240,92,122,0.18); color: var(--rose); }
    .cat-Food { background: rgba(112,199,89,0.18); color: var(--leaf); }
    .cat-Sleep { background: rgba(92,168,245,0.18); color: var(--sky); }
    .cat-Meds { background: rgba(242,179,71,0.18); color: var(--gold); }
    .cat-Smoke { background: rgba(173,173,184,0.18); color: var(--smoke); }
    .cat-Workout { background: rgba(41,194,173,0.18); color: var(--teal); }
    .cat-Care { background: rgba(169,138,245,0.18); color: var(--lavender); }

    .timeline-item {
      display: grid;
      grid-template-columns: 36px 1fr auto;
      gap: 12px;
      align-items: center;
      padding: 12px 0;
      border-bottom: 1px solid var(--line);
    }
    .timeline-item:last-child { border-bottom: 0; }
    .timeline-icon {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      background: var(--panel-soft);
      display: grid;
      place-items: center;
      font-size: 16px;
    }
    .routine-row {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 0;
      border-bottom: 1px solid var(--line);
      cursor: pointer;
    }
    .routine-row.done span.title {
      text-decoration: line-through;
      color: var(--muted);
    }
    .routine-check {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      border: 2px solid var(--muted);
      display: grid;
      place-items: center;
      font-size: 12px;
    }
    .routine-row.done .routine-check {
      background: var(--teal);
      border-color: var(--teal);
      color: #0d1212;
      font-weight: 900;
    }
    /* Breathing Box Animation */
    .breathe-container {
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 30px 0;
    }
    .breathe-box {
      width: 140px;
      height: 140px;
      border: 4px solid var(--teal);
      border-radius: 50%;
      display: grid;
      place-items: center;
      font-size: 1.1rem;
      font-weight: 800;
      color: var(--teal);
      transition: transform 4s ease-in-out;
      background: rgba(41,194,173,0.1);
    }
    .breathe-box.expand { transform: scale(1.4); }
    .breathe-box.contract { transform: scale(0.9); }

    /* Onboarding Modal Overlay */
    .onboarding-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(8, 12, 12, 0.88);
      backdrop-filter: blur(10px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 9000;
      padding: 16px;
    }
    .onboarding-backdrop.open { display: flex; }
    .onboarding-modal {
      background: var(--panel);
      border: 1px solid var(--line);
      border-radius: 16px;
      width: min(640px, 100%);
      max-height: 90vh;
      overflow-y: auto;
      padding: 28px;
      box-shadow: 0 24px 64px rgba(0,0,0,0.6);
    }
    .ob-steps {
      display: flex;
      gap: 8px;
      margin-bottom: 20px;
    }
    .ob-step-pill {
      flex: 1;
      height: 5px;
      border-radius: 99px;
      background: var(--panel-soft);
    }
    .ob-step-pill.active { background: var(--teal); }
    .ob-field {
      margin-bottom: 14px;
    }
    .ob-field label {
      display: block;
      font-size: 0.74rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--muted);
      margin-bottom: 6px;
    }
    .ob-input, .ob-select {
      width: 100%;
      background: var(--panel-soft);
      color: var(--ink);
      border: 1px solid var(--line);
      border-radius: 8px;
      padding: 11px 12px;
      font: inherit;
    }
    .ob-check-card {
      display: flex;
      align-items: center;
      gap: 12px;
      background: var(--panel-soft);
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 12px 14px;
      margin-bottom: 8px;
      cursor: pointer;
    }
    .ob-check-card input[type=checkbox] {
      width: 18px;
      height: 18px;
      accent-color: var(--teal);
    }
    .accent-swatch {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      border: 2px solid transparent;
      cursor: pointer;
    }
    .accent-swatch.active {
      border-color: #fff;
      transform: scale(1.12);
    }
    .toast {
      position: fixed;
      bottom: 24px;
      left: 50%;
      transform: translate(-50%, 120px);
      background: var(--ink);
      color: #0d1212;
      border-radius: 999px;
      padding: 12px 20px;
      font-weight: 800;
      transition: 0.25s;
      z-index: 9999;
    }
    .toast.show { transform: translate(-50%, 0); }
    @media (max-width: 820px) {
      .app { grid-template-columns: 1fr; }
      .side { position: static; }
      .nav { grid-template-columns: repeat(5, 1fr); }
      .grid-2, .grid-3, .sliders { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
<div class="shell top">
  <div class="brand">
    <span class="mark">♥</span>
    <span>Beyond Health</span>
    <span class="badge-v1">v1.0 Mind + Body + Family</span>
  </div>
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <button class="secondary" id="btnOpenOnboarding">Setup Wizard</button>
    <button class="secondary" id="btnExportJson">Export JSON</button>
    <a href="?api=export_csv" class="secondary" style="text-decoration:none;display:inline-block;">Export CSV</a>
    <button class="secondary" id="btnClearAllData" style="color:var(--rose);border-color:rgba(239,68,68,0.4);" title="Erase health data for this profile">Delete My Data</button>
  </div>
</div>

<!-- ONBOARDING WIZARD MODAL (No fake family or scaffold data) -->
<div class="onboarding-backdrop" id="onboardingModal" role="dialog" aria-modal="true" aria-labelledby="obTitle">
  <div class="onboarding-modal">
    <div class="ob-steps">
      <div class="ob-step-pill active" id="obPill1"></div>
      <div class="ob-step-pill" id="obPill2"></div>
      <div class="ob-step-pill" id="obPill3"></div>
    </div>

    <!-- STEP 1: Primary Profile -->
    <div id="obStep1">
      <span class="eyebrow">Welcome to Beyond Health 1.0</span>
      <h2 id="obTitle" style="font-size:1.65rem;margin:4px 0 8px;">Let’s set up your personal health space</h2>
      <p style="color:var(--muted);margin:0 0 20px;">No placeholder profiles or sample clutter—your timeline starts clean and tailored to you.</p>

      <div class="ob-field">
        <label for="obSelfName">Your Name</label>
        <input type="text" id="obSelfName" class="ob-input" placeholder="e.g. <?= e($sessionFirstName !== '' ? $sessionFirstName : 'Alex') ?>" value="<?= e($sessionFirstName) ?>">
      </div>

      <div class="grid-2">
        <div class="ob-field">
          <label for="obSelfAge">Life Stage or Age</label>
          <input type="text" id="obSelfAge" class="ob-input" placeholder="e.g. Adult, 32 years" value="Adult">
        </div>
        <div class="ob-field">
          <label>Profile Accent</label>
          <div style="display:flex;gap:10px;align-items:center;padding-top:6px;" id="obAccentPicker">
            <button type="button" class="accent-swatch active" data-accent="teal" style="background:var(--teal)" aria-label="Teal"></button>
            <button type="button" class="accent-swatch" data-accent="gold" style="background:var(--gold)" aria-label="Gold"></button>
            <button type="button" class="accent-swatch" data-accent="sky" style="background:var(--sky)" aria-label="Sky"></button>
            <button type="button" class="accent-swatch" data-accent="rose" style="background:var(--rose)" aria-label="Rose"></button>
            <button type="button" class="accent-swatch" data-accent="leaf" style="background:var(--leaf)" aria-label="Leaf"></button>
            <button type="button" class="accent-swatch" data-accent="lavender" style="background:var(--lavender)" aria-label="Lavender"></button>
          </div>
        </div>
      </div>

      <div class="ob-field">
        <label>Who are you tracking for?</label>
        <div class="choices" id="obModeChoices">
          <button type="button" class="choice-btn active" data-mode="solo">Just Me (Solo)</button>
          <button type="button" class="choice-btn" data-mode="family">Me + Family / Household</button>
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end;margin-top:22px;">
        <button type="button" class="primary" id="btnObNext1">Continue →</button>
      </div>
    </div>

    <!-- STEP 2: Optional Family / Household Members -->
    <div id="obStep2" style="display:none;">
      <span class="eyebrow">Step 2 of 3 · Household Profiles</span>
      <h2 style="font-size:1.5rem;margin:4px 0 8px;">Add family or household members</h2>
      <p style="color:var(--muted);margin:0 0 16px;">Each person gets their own separate timeline, routines, and insights. You can also add or edit profiles anytime later.</p>

      <div style="background:var(--panel-soft);padding:14px;border-radius:10px;margin-bottom:14px;">
        <div class="grid-3" style="margin-bottom:10px;">
          <input type="text" id="obFamName" class="ob-input" placeholder="Name" style="background:var(--bg)">
          <input type="text" id="obFamRel" class="ob-input" placeholder="Relationship (Partner, Child…)" style="background:var(--bg)">
          <input type="text" id="obFamAge" class="ob-input" placeholder="Age (e.g. 8 yrs, Adult)" style="background:var(--bg)">
        </div>
        <button type="button" class="secondary" id="btnObAddFamMember">+ Add to Household</button>
      </div>

      <div id="obFamDraftList" style="margin-bottom:18px;"></div>

      <div style="display:flex;justify-content:space-between;margin-top:22px;">
        <button type="button" class="secondary" id="btnObBack2">← Back</button>
        <button type="button" class="primary" id="btnObNext2">Continue →</button>
      </div>
    </div>

    <!-- STEP 3: Daily Routines & Baseline -->
    <div id="obStep3" style="display:none;">
      <span class="eyebrow">Step 3 of 3 · Daily Rhythm</span>
      <h2 style="font-size:1.5rem;margin:4px 0 8px;">Choose your daily checklist routines</h2>
      <p style="color:var(--muted);margin:0 0 16px;">Select the habits you want on your daily checklist. Everything starts fresh today.</p>

      <label class="ob-check-card">
        <input type="checkbox" class="ob-routine-opt" checked data-title="Brush teeth (AM)" data-cat="Care" data-time="8:00 AM">
        <div>
          <strong>Morning Teeth Brushing</strong>
          <div style="color:var(--muted);font-size:0.78rem;">Care · 8:00 AM</div>
        </div>
      </label>

      <label class="ob-check-card">
        <input type="checkbox" class="ob-routine-opt" checked data-title="Brush teeth (PM)" data-cat="Care" data-time="9:30 PM">
        <div>
          <strong>Evening Teeth Brushing</strong>
          <div style="color:var(--muted);font-size:0.78rem;">Care · 9:30 PM</div>
        </div>
      </label>

      <label class="ob-check-card">
        <input type="checkbox" class="ob-routine-opt" checked data-title="Daytime hydration goal" data-cat="Body" data-time="2:00 PM">
        <div>
          <strong>Daytime Hydration Check</strong>
          <div style="color:var(--muted);font-size:0.78rem;">Body · 2:00 PM</div>
        </div>
      </label>

      <label class="ob-check-card">
        <input type="checkbox" class="ob-routine-opt" checked data-title="20 minute movement or walk" data-cat="Workout" data-time="5:00 PM">
        <div>
          <strong>Daily Movement / Walk (20 min)</strong>
          <div style="color:var(--muted);font-size:0.78rem;">Workout · 5:00 PM</div>
        </div>
      </label>

      <label class="ob-check-card">
        <input type="checkbox" id="obMedToggle" data-title="Daily medication / supplement" data-cat="Meds" data-time="9:00 AM">
        <div style="flex:1;">
          <strong>Daily Medication or Supplement</strong>
          <div style="color:var(--muted);font-size:0.78rem;">Meds · Custom name & time</div>
        </div>
      </label>

      <div id="obMedCustomRow" style="display:none;margin:6px 0 14px;padding:12px;background:var(--panel-soft);border-radius:8px;">
        <div class="grid-2">
          <input type="text" id="obMedName" class="ob-input" placeholder="e.g. Vitamin D, Morning Rx" style="background:var(--bg)">
          <input type="text" id="obMedTime" class="ob-input" placeholder="Time (e.g. 8:30 AM)" value="8:30 AM" style="background:var(--bg)">
        </div>
      </div>

      <div style="display:flex;justify-content:space-between;margin-top:22px;">
        <button type="button" class="secondary" id="btnObBack3">← Back</button>
        <button type="button" class="primary" id="btnObFinish">Launch Beyond Health ✓</button>
      </div>
    </div>
  </div>
</div>

<main class="shell app">
  <!-- Sidebar Navigation -->
  <aside class="side">
    <span class="eyebrow">Navigation</span>
    <nav class="nav">
      <button class="active" data-view="today">☼ Today</button>
      <button data-view="calendar">◫ Calendar</button>
      <button data-view="add">⊕ Add Log</button>
      <button data-view="practices">◌ Practices</button>
      <button data-view="insights">⌁ Insights</button>
      <button data-view="family">👥 Profiles</button>
    </nav>
    <p style="color:var(--muted);font-size:0.75rem;margin-top:20px;">
      Data persisted locally & synced with SQLite backend storage.
    </p>
  </aside>

  <!-- View Content Area -->
  <section>
    <!-- Family Switcher Row -->
    <div class="family-bar" id="familyBar"></div>

    <!-- VIEW: TODAY -->
    <section class="view active" id="today">
      <div class="card" style="background:linear-gradient(145deg, #162422, #101918);">
        <span class="eyebrow" id="todayMemberEyebrow">YOU</span>
        <h1 id="todayGreeting" style="font-size:2rem;margin:4px 0 8px;letter-spacing:-0.04em;">Today's Health Rhythm</h1>
        <p style="color:var(--muted);margin:0 0 16px;">Body, mindfulness, care routines, and personal timeline.</p>
        <div class="grid-3">
          <div class="stat-tile"><small>Entries Today</small><strong id="statEntriesCount">0</strong></div>
          <div class="stat-tile"><small>Routine Checklist</small><strong id="statRoutineRatio">0%</strong></div>
          <div class="stat-tile"><small>Medication Status</small><strong id="statMedsStatus" style="color:var(--teal)">No Meds Set</strong></div>
        </div>
      </div>

      <!-- Mind & Reflection: Daily Checkin -->
      <div class="card">
        <span class="eyebrow">Mind & Arrival</span>
        <h2>How are you arriving?</h2>
        <p style="color:var(--muted)">A quick, honest signal across mood, energy, stress, and sleep.</p>
        <div class="choices" id="moodChoices">
          <button class="choice-btn active" data-mood="Grounded">Grounded</button>
          <button class="choice-btn" data-mood="Tired">Tired</button>
          <button class="choice-btn" data-mood="Stretched">Stretched</button>
          <button class="choice-btn" data-mood="Hopeful">Hopeful</button>
          <button class="choice-btn" data-mood="Heavy">Heavy</button>
          <button class="choice-btn" data-mood="Focused">Focused</button>
        </div>
        <div class="sliders">
          <div class="slider-box">
            <label>Energy <output id="energyVal">3</output>/5</label>
            <input type="range" id="energyInput" min="1" max="5" value="3">
          </div>
          <div class="slider-box">
            <label>Stress <output id="stressVal">3</output>/5</label>
            <input type="range" id="stressInput" min="1" max="5" value="3">
          </div>
          <div class="slider-box">
            <label>Sleep <output id="sleepVal">3</output>/5</label>
            <input type="range" id="sleepInput" min="1" max="5" value="3">
          </div>
        </div>
        <button class="primary" id="btnSaveCheckin">Save Reflection</button>
      </div>

      <!-- Daily Essentials: Water, Bedtime, Brushing -->
      <div class="card">
        <span class="eyebrow">Daily Essentials</span>
        <h2>Key Trackers</h2>

        <!-- Water Tracker -->
        <div class="quick-row">
          <div>
            <strong style="color:var(--sky)">💧 Water Tracker</strong>
            <div id="waterLabel" style="color:var(--muted);font-size:0.8rem;">0 glasses today</div>
          </div>
          <div style="display:flex;gap:6px;">
            <button class="secondary" id="btnWaterDay">+1 Day (Sun)</button>
            <button class="secondary" id="btnWaterNight">+1 Overnight (Moon)</button>
          </div>
        </div>

        <!-- Bedtime Button -->
        <div class="quick-row">
          <div>
            <strong style="color:var(--lavender)">🌙 Going to Sleep</strong>
            <div style="color:var(--muted);font-size:0.8rem;">Assumes falling asleep within 25 minutes</div>
          </div>
          <button class="secondary" id="btnSleepNow" style="color:var(--lavender);border-color:var(--lavender)">Sleep Now</button>
        </div>

        <!-- Teeth Brushing -->
        <div class="quick-row">
          <div>
            <strong style="color:var(--teal)">✨ Brushing Teeth</strong>
            <div style="color:var(--muted);font-size:0.8rem;">Dental hygiene & gum care</div>
          </div>
          <div style="display:flex;gap:6px;">
            <button class="secondary" id="btnBrushAM">AM Done</button>
            <button class="secondary" id="btnBrushPM">PM Done</button>
          </div>
        </div>
      </div>

      <!-- Personalized Workout Recommendation -->
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
          <div>
            <span class="eyebrow">Personalized Workout</span>
            <h2 id="workoutTitle">Low-impact reset</h2>
            <p id="workoutReason" style="color:var(--muted);margin:0 0 10px;">Tailored to your latest energy and sleep check-in.</p>
            <div id="workoutMoves" style="font-weight:700;color:var(--ink);">Cat-cow · Wall pushups · Hip circles · Easy walk</div>
          </div>
          <div style="text-align:right;">
            <div id="workoutMins" style="font-size:2rem;font-weight:900;color:var(--teal);">18</div>
            <small style="color:var(--muted);font-weight:800;">MINUTES</small>
          </div>
        </div>
        <button class="primary" id="btnStartWorkoutModal" style="margin-top:16px;">Complete Guided Workout</button>
      </div>

      <!-- Routine Checklist -->
      <div class="card">
        <span class="eyebrow">Routine Checklist</span>
        <div id="routineList"></div>
      </div>

      <!-- Today's Timeline -->
      <div class="card">
        <span class="eyebrow">Today's Timeline</span>
        <div id="todayTimeline"></div>
      </div>
    </section>

    <!-- VIEW: CALENDAR -->
    <section class="view" id="calendar">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
          <div>
            <span class="eyebrow">Daily Body Calendar</span>
            <h2>30-Day Health Matrix</h2>
          </div>
          <span id="calendarSelectedDateLabel" style="font-weight:800;color:var(--teal);"></span>
        </div>
        <div id="calendarDayScroller" style="display:flex;gap:8px;overflow-x:auto;padding-bottom:10px;"></div>
      </div>
      <div class="card">
        <span class="eyebrow">Logs on Selected Day</span>
        <div id="calendarDayLogs"></div>
      </div>
      <div class="card">
        <span class="eyebrow">Category Totals</span>
        <div class="grid-3" id="calendarCategoryTotals"></div>
      </div>
    </section>

    <!-- VIEW: ADD LOG -->
    <section class="view" id="add">
      <div class="card">
        <span class="eyebrow">Specialized Health Tools</span>
        <h2>Targeted Trackers</h2>
        <div class="grid-2" style="margin-bottom:20px;">
          <!-- Weight Start/End of Day -->
          <div class="stat-tile">
            <strong style="color:var(--teal)">⚖ Weight Tracker</strong>
            <p style="color:var(--muted);font-size:0.8rem;margin:4px 0 8px;">Log at start of day (fasted) or end of day.</p>
            <div style="display:flex;gap:6px;margin-bottom:8px;">
              <select id="weightTypeSelect" style="background:var(--bg);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:6px;">
                <option value="Start of Day">Start of Day</option>
                <option value="End of Day">End of Day</option>
              </select>
              <input type="number" step="0.1" id="weightValInput" placeholder="lbs" style="width:90px;background:var(--bg);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:6px;">
            </div>
            <button class="secondary" id="btnSaveWeight">Save Weight</button>
          </div>

          <!-- AR Height Measure -->
          <div class="stat-tile">
            <strong style="color:var(--gold)">📐 AR Height Tracker</strong>
            <p style="color:var(--muted);font-size:0.8rem;margin:4px 0 8px;">Floor-to-crown stature measurement.</p>
            <div style="display:flex;gap:6px;margin-bottom:8px;">
              <input type="number" id="heightFt" placeholder="Ft" value="5" style="width:60px;background:var(--bg);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:6px;">
              <input type="number" id="heightIn" placeholder="In" value="10" style="width:60px;background:var(--bg);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:6px;">
            </div>
            <button class="secondary" id="btnSaveHeight">Log Height Measurement</button>
          </div>

          <!-- Haircut & Hair Health -->
          <div class="stat-tile">
            <strong style="color:var(--lavender)">✂ Haircut & Hair Health</strong>
            <p style="color:var(--muted);font-size:0.8rem;margin:4px 0 8px;">Track last cut date, scalp & hair health.</p>
            <div style="margin-bottom:8px;">
              <label style="font-size:0.8rem;"><input type="checkbox" id="haircutCheck"> Had a haircut today</label>
              <div style="margin-top:4px;">
                <label style="font-size:0.75rem;color:var(--muted);">Health (1-5): </label>
                <input type="number" id="hairRatingInput" min="1" max="5" value="5" style="width:50px;background:var(--bg);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:4px;">
              </div>
            </div>
            <button class="secondary" id="btnSaveHair">Save Hair Log</button>
          </div>

          <!-- Smoke Questionnaire -->
          <div class="stat-tile">
            <strong style="color:var(--smoke)">🚬 Smoke Questionnaire</strong>
            <p style="color:var(--muted);font-size:0.8rem;margin:4px 0 8px;">Count, triggers, and urge intensity.</p>
            <div style="margin-bottom:8px;">
              <input type="number" id="smokeCountInput" placeholder="Count (0 for clean)" value="0" style="width:130px;background:var(--bg);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:6px;margin-bottom:4px;">
              <input type="text" id="smokeTriggerInput" placeholder="Trigger (stress, social...)" style="width:100%;background:var(--bg);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:6px;">
            </div>
            <button class="secondary" id="btnSaveSmoke">Save Questionnaire</button>
          </div>
        </div>

        <span class="eyebrow">Standard Entry</span>
        <h2>New Health Entry</h2>
        <form id="generalLogForm" style="display:grid;gap:12px;">
          <div>
            <label style="display:block;font-size:0.75rem;color:var(--muted);margin-bottom:4px;">CATEGORY</label>
            <select id="logCategory" style="width:100%;background:var(--panel-soft);color:var(--ink);border:1px solid var(--line);border-radius:8px;padding:10px;">
              <option value="Body">Body (symptoms, mood, pain)</option>
              <option value="Food">Food (meals, photo marker, reactions)</option>
              <option value="Sleep">Sleep (wake, dreams, quality)</option>
              <option value="Meds">Meds (dose, supplements)</option>
              <option value="Smoke">Smoke (sessions, craving)</option>
              <option value="Workout">Workout (cardio, strength, mobility)</option>
              <option value="Care">Care (hygiene, skin, hair)</option>
            </select>
          </div>
          <div>
            <label style="display:block;font-size:0.75rem;color:var(--muted);margin-bottom:4px;">TITLE</label>
            <input type="text" id="logTitle" placeholder="Short description" required style="width:100%;background:var(--panel-soft);color:var(--ink);border:1px solid var(--line);border-radius:8px;padding:10px;">
          </div>
          <div>
            <label style="display:block;font-size:0.75rem;color:var(--muted);margin-bottom:4px;">NOTES / DETAIL</label>
            <textarea id="logDetail" rows="3" placeholder="Context, dosage, how you felt..." style="width:100%;background:var(--panel-soft);color:var(--ink);border:1px solid var(--line);border-radius:8px;padding:10px;resize:vertical;"></textarea>
          </div>
          <button type="submit" class="primary">Save to Timeline</button>
        </form>
      </div>
    </section>

    <!-- VIEW: PRACTICES & GUIDED BREATHING -->
    <section class="view" id="practices">
      <div class="card">
        <span class="eyebrow">Autonomic Reset</span>
        <h2>Guided Box Breathing (4-4-4-4)</h2>
        <p style="color:var(--muted)">Inhale 4s, Hold 4s, Exhale 4s, Hold 4s. Balances autonomic nervous system and vagal tone.</p>
        <div class="breathe-container">
          <div class="breathe-box" id="breatheVisual">Inhale</div>
          <div id="breatheSeconds" style="margin-top:16px;font-size:1.4rem;font-weight:900;">60s remaining</div>
          <button class="primary" id="btnToggleBreathe" style="margin-top:16px;">Begin 1-Minute Reset</button>
        </div>
      </div>
      <div class="grid-2">
        <div class="card">
          <span class="eyebrow">Movement</span>
          <h3>Desk Shoulder Reset</h3>
          <p style="color:var(--muted)">Roll shoulders backwards 10 times, look away from screen at 20 feet distance.</p>
          <button class="secondary" onclick="logQuickPractice('Desk Shoulder Reset', 2)">Log 2-Min Reset</button>
        </div>
        <div class="card">
          <span class="eyebrow">Cognitive</span>
          <h3>Name Three Goods</h3>
          <p style="color:var(--muted)">Write or acknowledge three small things that worked well today.</p>
          <button class="secondary" onclick="logQuickPractice('Three Goods Reflection', 1)">Log Reflection</button>
        </div>
      </div>
    </section>

    <!-- VIEW: INSIGHTS -->
    <section class="view" id="insights">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <div>
            <span class="eyebrow">Health Patterns</span>
            <h2>7-Day & 30-Day Longitudinal Trends</h2>
          </div>
          <select id="trendRangeSelect" style="background:var(--panel-soft);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:6px;">
            <option value="7">Past 7 Days</option>
            <option value="30">Past 30 Days</option>
          </select>
        </div>
        <div style="margin-top:20px;">
          <div style="margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;font-weight:700;">
              <span>Average Energy</span>
              <span id="trendEnergyLabel" style="color:var(--teal)">0 / 5</span>
            </div>
            <div style="height:8px;background:var(--panel-soft);border-radius:99px;overflow:hidden;margin-top:4px;">
              <div id="trendEnergyBar" style="height:100%;width:0%;background:var(--teal);"></div>
            </div>
          </div>
          <div style="margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;font-weight:700;">
              <span>Sleep Quality</span>
              <span id="trendSleepLabel" style="color:var(--sky)">0 / 5</span>
            </div>
            <div style="height:8px;background:var(--panel-soft);border-radius:99px;overflow:hidden;margin-top:4px;">
              <div id="trendSleepBar" style="height:100%;width:0%;background:var(--sky);"></div>
            </div>
          </div>
          <div style="margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;font-weight:700;">
              <span>Stress Index</span>
              <span id="trendStressLabel" style="color:var(--rose)">0 / 5</span>
            </div>
            <div style="height:8px;background:var(--panel-soft);border-radius:99px;overflow:hidden;margin-top:4px;">
              <div id="trendStressBar" style="height:100%;width:0%;background:var(--rose);"></div>
            </div>
          </div>
        </div>
      </div>
      <div class="card">
        <span class="eyebrow">Category Distribution</span>
        <div id="insightsCategoryMix"></div>
      </div>
    </section>

    <!-- VIEW: FAMILY / PROFILES -->
    <section class="view" id="family">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
          <div>
            <span class="eyebrow">Personal & Household Profiles</span>
            <h2>Manage Profiles</h2>
          </div>
          <div style="display:flex;gap:8px;">
            <button class="secondary" id="btnRerunWizard">Re-run Setup Wizard</button>
            <button class="primary" id="btnOpenAddMember">+ Add Profile</button>
          </div>
        </div>
        <div id="familyMemberList" style="margin-top:16px;"></div>
      </div>

      <!-- Routine Builder -->
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <div>
            <span class="eyebrow">Routine Builder</span>
            <h2>Custom Routine Reminders</h2>
          </div>
        </div>
        <form id="routineBuilderForm" style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;">
          <input type="text" id="newRoutineTitle" placeholder="Routine title (e.g. Vitamin D, Night Floss)" required style="flex:1;min-width:180px;background:var(--panel-soft);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:8px;">
          <select id="newRoutineCat" style="background:var(--panel-soft);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:8px;">
            <option value="Meds">Meds</option>
            <option value="Care">Care</option>
            <option value="Body">Body</option>
            <option value="Workout">Workout</option>
          </select>
          <input type="text" id="newRoutineTime" placeholder="8:00 AM" style="width:100px;background:var(--panel-soft);color:var(--ink);border:1px solid var(--line);border-radius:6px;padding:8px;">
          <button type="submit" class="secondary">+ Add</button>
        </form>
        <div id="familyRoutinesManageList" style="margin-top:14px;"></div>
      </div>
    </section>
  </section>
</main>

<div class="toast" id="toast"></div>

<script>
const STORAGE_KEY = 'beyond_health_v10_data';
const SESSION_DEFAULT_NAME = <?= json_encode($sessionFirstName !== '' ? $sessionFirstName : '') ?>;

const cleanInitialState = {
  onboarded: false,
  members: [],
  selectedMemberID: '',
  selectedDate: new Date().toISOString().split('T')[0],
  entries: [],
  routines: [],
  checkins: [],
  waterByDay: {}
};

function loadCleanState() {
  const raw = localStorage.getItem(STORAGE_KEY);
  if (!raw) return JSON.parse(JSON.stringify(cleanInitialState));
  try {
    const parsed = JSON.parse(raw);
    // Strip any legacy scaffold fake family (mia, zak, nana) or seed-* entries
    const fakeIds = new Set(['mia', 'zak', 'nana']);
    if (Array.isArray(parsed.members)) {
      parsed.members = parsed.members.filter(m => !fakeIds.has(String(m.id || '').toLowerCase()));
    } else {
      parsed.members = [];
    }
    if (Array.isArray(parsed.entries)) {
      parsed.entries = parsed.entries.filter(e => !String(e.id || '').startsWith('seed-') && !fakeIds.has(String(e.memberID || '').toLowerCase()));
    } else {
      parsed.entries = [];
    }
    if (Array.isArray(parsed.routines)) {
      parsed.routines = parsed.routines.filter(r => !fakeIds.has(String(r.memberID || '').toLowerCase()));
    } else {
      parsed.routines = [];
    }
    if (Array.isArray(parsed.checkins)) {
      parsed.checkins = parsed.checkins.filter(c => !fakeIds.has(String(c.memberID || '').toLowerCase()));
    } else {
      parsed.checkins = [];
    }
    if (!parsed.members.length) {
      parsed.onboarded = false;
      parsed.selectedMemberID = '';
    } else if (!parsed.members.some(m => m.id === parsed.selectedMemberID)) {
      parsed.selectedMemberID = parsed.members[0].id;
    }
    parsed.selectedDate = new Date().toISOString().split('T')[0];
    return parsed;
  } catch (e) {
    return JSON.parse(JSON.stringify(cleanInitialState));
  }
}

let appState = loadCleanState();

function persistState() {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(appState));
  fetch('?api=sync', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      members: appState.members,
      entries: appState.entries,
      checkins: appState.checkins,
      routines: appState.routines
    })
  }).catch(() => {});
}

// Hydrate from backend database if local state is empty
async function hydrateFromBackendIfEmpty() {
  if (appState.members && appState.members.length > 0) return;
  try {
    const res = await fetch('?api=load');
    if (!res.ok) return;
    const data = await res.json();
    if (data && data.success && Array.isArray(data.members) && data.members.length > 0) {
      appState.members = data.members;
      appState.entries = Array.isArray(data.entries) ? data.entries : [];
      appState.checkins = Array.isArray(data.checkins) ? data.checkins : [];
      appState.routines = Array.isArray(data.routines) ? data.routines : [];
      appState.onboarded = true;
      appState.selectedMemberID = appState.members[0].id;
      localStorage.setItem(STORAGE_KEY, JSON.stringify(appState));
      render();
    }
  } catch (err) {}
}

const $ = s => document.querySelector(s);
const showToast = msg => {
  const t = $('#toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2400);
};

// ---------------- ONBOARDING WIZARD LOGIC ----------------
let obSelectedAccent = 'teal';
let obSelectedMode = 'solo';
let obDraftFamily = [];

function openOnboarding() {
  if (appState.members.length > 0) {
    const self = appState.members[0];
    $('#obSelfName').value = self.name || SESSION_DEFAULT_NAME;
    $('#obSelfAge').value = self.ageSummary || 'Adult';
    obSelectedAccent = self.accent || 'teal';
    obDraftFamily = appState.members.slice(1).map(m => ({ ...m }));
    obSelectedMode = obDraftFamily.length > 0 ? 'family' : 'solo';
  } else if (SESSION_DEFAULT_NAME && !$('#obSelfName').value) {
    $('#obSelfName').value = SESSION_DEFAULT_NAME;
  }
  syncObControls();
  showObStep(1);
  $('#onboardingModal').classList.add('open');
}

function syncObControls() {
  document.querySelectorAll('#obAccentPicker .accent-swatch').forEach(b => {
    b.classList.toggle('active', b.dataset.accent === obSelectedAccent);
  });
  document.querySelectorAll('#obModeChoices .choice-btn').forEach(b => {
    b.classList.toggle('active', b.dataset.mode === obSelectedMode);
  });
  renderObFamDraft();
}

function showObStep(step) {
  $('#obStep1').style.display = step === 1 ? 'block' : 'none';
  $('#obStep2').style.display = step === 2 ? 'block' : 'none';
  $('#obStep3').style.display = step === 3 ? 'block' : 'none';
  $('#obPill1').classList.toggle('active', step >= 1);
  $('#obPill2').classList.toggle('active', step >= 2);
  $('#obPill3').classList.toggle('active', step >= 3);
}

document.querySelectorAll('#obAccentPicker .accent-swatch').forEach(b => {
  b.onclick = () => {
    obSelectedAccent = b.dataset.accent;
    syncObControls();
  };
});

document.querySelectorAll('#obModeChoices .choice-btn').forEach(b => {
  b.onclick = () => {
    obSelectedMode = b.dataset.mode;
    syncObControls();
  };
});

$('#btnObNext1').onclick = () => {
  const selfName = $('#obSelfName').value.trim();
  if (!selfName) {
    $('#obSelfName').focus();
    return showToast('Please enter your name to continue.');
  }
  if (obSelectedMode === 'family') {
    showObStep(2);
  } else {
    showObStep(3);
  }
};

$('#btnObBack2').onclick = () => showObStep(1);
$('#btnObNext2').onclick = () => showObStep(3);
$('#btnObBack3').onclick = () => showObStep(obSelectedMode === 'family' ? 2 : 1);

function renderObFamDraft() {
  const box = $('#obFamDraftList');
  if (!obDraftFamily.length) {
    box.innerHTML = '<p style="color:var(--muted);font-size:0.82rem;margin:0;">No additional household members added yet.</p>';
    return;
  }
  box.innerHTML = obDraftFamily.map((m, idx) => `
    <div class="quick-row">
      <div>
        <strong>${m.name}</strong>
        <small style="color:var(--muted);margin-left:6px;">${m.relationship} · ${m.ageSummary}</small>
      </div>
      <button type="button" class="secondary" onclick="removeObFamDraft(${idx})" style="color:var(--rose);padding:4px 10px;">Remove</button>
    </div>
  `).join('');
}

window.removeObFamDraft = idx => {
  obDraftFamily.splice(idx, 1);
  renderObFamDraft();
};

$('#btnObAddFamMember').onclick = () => {
  const name = $('#obFamName').value.trim();
  const rel = $('#obFamRel').value.trim() || 'Family';
  const age = $('#obFamAge').value.trim() || 'Adult';
  if (!name) return showToast('Enter a name for the household member.');
  const accents = ['gold', 'sky', 'rose', 'leaf', 'lavender'];
  const accent = accents[obDraftFamily.length % accents.length];
  obDraftFamily.push({
    id: 'm_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
    name,
    relationship: rel,
    ageSummary: age,
    accent
  });
  $('#obFamName').value = '';
  $('#obFamRel').value = '';
  $('#obFamAge').value = '';
  renderObFamDraft();
};

$('#obMedToggle').onchange = e => {
  $('#obMedCustomRow').style.display = e.target.checked ? 'block' : 'none';
};

$('#btnObFinish').onclick = () => {
  const selfName = $('#obSelfName').value.trim() || SESSION_DEFAULT_NAME || 'Me';
  const selfAge = $('#obSelfAge').value.trim() || 'Adult';
  const selfId = (appState.members[0] && appState.members[0].id) ? appState.members[0].id : ('self_' + Date.now().toString(36));

  const primaryMember = {
    id: selfId,
    name: selfName,
    relationship: 'You',
    ageSummary: selfAge,
    accent: obSelectedAccent
  };

  appState.members = [primaryMember, ...(obSelectedMode === 'family' ? obDraftFamily : [])];
  appState.selectedMemberID = primaryMember.id;
  appState.onboarded = true;

  // Build initial routines for the primary user if they don't already have routines
  const chosenRoutines = [];
  document.querySelectorAll('.ob-routine-opt').forEach((chk, i) => {
    if (chk.checked) {
      chosenRoutines.push({
        id: 'rt_init_' + i + '_' + Date.now(),
        memberID: primaryMember.id,
        title: chk.dataset.title,
        category: chk.dataset.cat,
        dueTime: chk.dataset.time,
        isComplete: false
      });
    }
  });

  if ($('#obMedToggle').checked) {
    const medName = $('#obMedName').value.trim() || 'Daily Medication / Supplement';
    const medTime = $('#obMedTime').value.trim() || '8:30 AM';
    chosenRoutines.push({
      id: 'rt_med_' + Date.now(),
      memberID: primaryMember.id,
      title: medName,
      category: 'Meds',
      dueTime: medTime,
      isComplete: false
    });
  }

  appState.routines = chosenRoutines;
  persistState();
  $('#onboardingModal').classList.remove('open');
  showToast(`Welcome, ${selfName}! Your health space is ready.`);
  render();
};

$('#btnOpenOnboarding').onclick = openOnboarding;
$('#btnRerunWizard').onclick = openOnboarding;

// Navigation
document.querySelectorAll('[data-view]').forEach(b => {
  b.onclick = () => {
    document.querySelectorAll('[data-view]').forEach(x => x.classList.remove('active'));
    document.querySelectorAll('.view').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    $('#' + b.dataset.view).classList.add('active');
    render();
  };
});

// Mood selection
let currentMood = 'Grounded';
document.querySelectorAll('#moodChoices [data-mood]').forEach(b => {
  b.onclick = () => {
    document.querySelectorAll('#moodChoices [data-mood]').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    currentMood = b.dataset.mood;
  };
});

// Sliders output sync
['energy', 'stress', 'sleep'].forEach(name => {
  const input = $('#' + name + 'Input');
  const val = $('#' + name + 'Val');
  if (input && val) {
    input.oninput = e => { val.textContent = e.target.value; };
  }
});

// Save Check-in
$('#btnSaveCheckin').onclick = () => {
  if (!appState.selectedMemberID) return openOnboarding();
  const energy = +$('#energyInput').value;
  const stress = +$('#stressInput').value;
  const sleep = +$('#sleepInput').value;
  const newCheckin = {
    id: 'chk_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    mood: currentMood,
    energy,
    stress,
    sleepRating: sleep
  };
  appState.checkins = appState.checkins.filter(c => !(c.memberID === appState.selectedMemberID && c.date.startsWith(appState.selectedDate)));
  appState.checkins.unshift(newCheckin);
  appState.entries.unshift({
    id: 'log_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Body',
    title: 'Daily Reflection: ' + currentMood,
    detail: `Energy: ${energy}/5 · Stress: ${stress}/5 · Sleep: ${sleep}/5`
  });
  persistState();
  showToast('Reflection saved!');
  render();
};

// Water tracker
function addWater(isOvernight) {
  if (!appState.selectedMemberID) return openOnboarding();
  const day = appState.selectedDate;
  if (!appState.waterByDay[day]) appState.waterByDay[day] = {};
  if (!appState.waterByDay[day][appState.selectedMemberID]) {
    appState.waterByDay[day][appState.selectedMemberID] = { dayGlasses: 0, overnightGlasses: 0 };
  }
  const cur = appState.waterByDay[day][appState.selectedMemberID];
  if (isOvernight) cur.overnightGlasses += 1;
  else cur.dayGlasses += 1;

  appState.entries.unshift({
    id: 'water_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Body',
    title: isOvernight ? 'Overnight Water (+1 glass)' : 'Daytime Water (+1 glass)',
    detail: `Total today: ${cur.dayGlasses + cur.overnightGlasses} glasses`
  });
  persistState();
  showToast(isOvernight ? 'Overnight water logged.' : 'Daytime water logged.');
  render();
}
$('#btnWaterDay').onclick = () => addWater(false);
$('#btnWaterNight').onclick = () => addWater(true);

// Going to sleep (Assumes falling asleep within 25 minutes)
$('#btnSleepNow').onclick = () => {
  if (!appState.selectedMemberID) return openOnboarding();
  const estSleep = new Date(Date.now() + 25 * 60000);
  const timeStr = estSleep.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  appState.entries.unshift({
    id: 'sleep_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Sleep',
    title: 'Going to Sleep',
    detail: `Bedtime recorded. Estimated sleep onset in ~25 minutes (~${timeStr}). Rest well.`
  });
  persistState();
  showToast(`Bedtime logged! Estimated sleep onset at ${timeStr}.`);
  render();
};

// Teeth brushing
$('#btnBrushAM').onclick = () => logToothbrush(false);
$('#btnBrushPM').onclick = () => logToothbrush(true);
function logToothbrush(isNight) {
  if (!appState.selectedMemberID) return openOnboarding();
  appState.entries.unshift({
    id: 'brush_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Care',
    title: isNight ? 'Brushed Teeth (Night)' : 'Brushed Teeth (Morning)',
    detail: '2-minute clean completed for dental health.'
  });
  appState.routines.forEach(r => {
    if (r.memberID === appState.selectedMemberID && r.title.toLowerCase().includes('brush')) {
      if (isNight && r.title.includes('PM')) r.isComplete = true;
      if (!isNight && r.title.includes('AM')) r.isComplete = true;
    }
  });
  persistState();
  showToast(isNight ? 'Night brushing logged.' : 'Morning brushing logged.');
  render();
}

// Weight Tracker
$('#btnSaveWeight').onclick = () => {
  if (!appState.selectedMemberID) return openOnboarding();
  const type = $('#weightTypeSelect').value;
  const val = parseFloat($('#weightValInput').value);
  if (!val) return showToast('Enter a weight value');
  appState.entries.unshift({
    id: 'wt_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Body',
    title: `${type} Weight: ${val.toFixed(1)} lbs`,
    detail: `Logged ${type.toLowerCase()} body mass.`
  });
  persistState();
  showToast('Weight recorded.');
  $('#weightValInput').value = '';
  render();
};

// Height Tracker
$('#btnSaveHeight').onclick = () => {
  if (!appState.selectedMemberID) return openOnboarding();
  const ft = parseInt($('#heightFt').value) || 5;
  const inc = parseFloat($('#heightIn').value) || 10;
  const totalIn = ft * 12 + inc;
  appState.entries.unshift({
    id: 'ht_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Body',
    title: `Height: ${ft}′ ${inc}″ (${(totalIn * 2.54).toFixed(1)} cm)`,
    detail: 'Stature measurement recorded.'
  });
  persistState();
  showToast(`Height logged: ${ft}ft ${inc}in.`);
  render();
};

// Haircut & Hair Health
$('#btnSaveHair').onclick = () => {
  if (!appState.selectedMemberID) return openOnboarding();
  const isCut = $('#haircutCheck').checked;
  const rating = $('#hairRatingInput').value;
  appState.entries.unshift({
    id: 'hair_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Care',
    title: isCut ? 'Haircut & Hair Health Check' : 'Hair Health Check',
    detail: `Rating: ${rating}/5 stars. ${isCut ? 'Fresh haircut recorded.' : 'Maintenance check.'}`
  });
  persistState();
  showToast('Hair log saved.');
  render();
};

// Smoke Questionnaire
$('#btnSaveSmoke').onclick = () => {
  if (!appState.selectedMemberID) return openOnboarding();
  const count = parseInt($('#smokeCountInput').value) || 0;
  const trigger = $('#smokeTriggerInput').value.trim();
  appState.entries.unshift({
    id: 'smoke_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Smoke',
    title: count === 0 ? 'Smoke-Free Check-in' : `Smoke Session: ${count} recorded`,
    detail: `Trigger: ${trigger || 'None noted'}.`
  });
  persistState();
  showToast('Smoke questionnaire saved.');
  $('#smokeTriggerInput').value = '';
  render();
};

// General Log Form
$('#generalLogForm').onsubmit = e => {
  e.preventDefault();
  if (!appState.selectedMemberID) return openOnboarding();
  const cat = $('#logCategory').value;
  const title = $('#logTitle').value.trim();
  const detail = $('#logDetail').value.trim();
  if (!title) return;
  appState.entries.unshift({
    id: 'gen_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: cat,
    title,
    detail
  });
  persistState();
  $('#logTitle').value = '';
  $('#logDetail').value = '';
  showToast('Entry saved to timeline.');
  render();
};

// Guided Box Breathing Animation
let breathingInterval = null;
let breatheSecondsRemaining = 60;
$('#btnToggleBreathe').onclick = () => {
  if (!appState.selectedMemberID) return openOnboarding();
  if (breathingInterval) {
    clearInterval(breathingInterval);
    breathingInterval = null;
    $('#btnToggleBreathe').textContent = 'Begin 1-Minute Reset';
    return;
  }
  breatheSecondsRemaining = 60;
  $('#btnToggleBreathe').textContent = 'Stop Breathing';
  const box = $('#breatheVisual');
  const label = $('#breatheSeconds');
  const phases = ['Inhale (4s)', 'Hold (4s)', 'Exhale (4s)', 'Hold (4s)'];

  breathingInterval = setInterval(() => {
    breatheSecondsRemaining--;
    label.textContent = breatheSecondsRemaining + 's remaining';
    const cycle = (60 - breatheSecondsRemaining) % 16;
    const phaseIdx = Math.floor(cycle / 4);
    box.textContent = phases[phaseIdx];
    if (phaseIdx === 0) { box.className = 'breathe-box expand'; }
    else if (phaseIdx === 2) { box.className = 'breathe-box contract'; }

    if (breatheSecondsRemaining <= 0) {
      clearInterval(breathingInterval);
      breathingInterval = null;
      box.className = 'breathe-box';
      box.textContent = 'Completed!';
      $('#btnToggleBreathe').textContent = 'Begin 1-Minute Reset';
      appState.entries.unshift({
        id: 'box_' + Date.now(),
        memberID: appState.selectedMemberID,
        date: new Date().toISOString(),
        category: 'Body',
        title: 'Box Breathing (1 min)',
        detail: 'Completed 4-4-4-4 vagal tone reset exercise.'
      });
      persistState();
      showToast('1-minute breathing complete!');
      render();
    }
  }, 1000);
};

window.logQuickPractice = (title, mins) => {
  if (!appState.selectedMemberID) return openOnboarding();
  appState.entries.unshift({
    id: 'prc_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Workout',
    title: `${title} (${mins} min)`,
    detail: 'Gentle mobility reset completed.'
  });
  persistState();
  showToast(`${title} recorded.`);
  render();
};

// Guided workout button
$('#btnStartWorkoutModal').onclick = () => {
  if (!appState.selectedMemberID) return openOnboarding();
  const wTitle = $('#workoutTitle').textContent;
  const wMins = $('#workoutMins').textContent;
  appState.entries.unshift({
    id: 'wo_' + Date.now(),
    memberID: appState.selectedMemberID,
    date: new Date().toISOString(),
    category: 'Workout',
    title: wTitle,
    detail: `Completed full ${wMins}-minute guided movement session.`
  });
  persistState();
  showToast(`Workout logged: ${wTitle}!`);
  render();
};

// Routine Builder
$('#routineBuilderForm').onsubmit = e => {
  e.preventDefault();
  if (!appState.selectedMemberID) return openOnboarding();
  const title = $('#newRoutineTitle').value.trim();
  const category = $('#newRoutineCat').value;
  const dueTime = $('#newRoutineTime').value.trim() || '9:00 AM';
  if (!title) return;
  appState.routines.push({
    id: 'rt_' + Date.now(),
    memberID: appState.selectedMemberID,
    title,
    category,
    dueTime,
    isComplete: false
  });
  persistState();
  $('#newRoutineTitle').value = '';
  showToast('Routine added.');
  render();
};

// JSON Export
$('#btnExportJson').onclick = () => {
  const dataStr = 'data:text/json;charset=utf-8,' + encodeURIComponent(JSON.stringify(appState, null, 2));
  const a = document.createElement('a');
  a.setAttribute('href', dataStr);
  a.setAttribute('download', `beyond-health-backup-${new Date().toISOString().split('T')[0]}.json`);
  document.body.appendChild(a);
  a.click();
  a.remove();
};

// Delete / Clear All Health Data (Privacy Compliance)
const btnClearAll = $('#btnClearAllData');
if (btnClearAll) {
  btnClearAll.onclick = async () => {
    if (!confirm('Are you sure you want to permanently delete all your health logs, profiles, check-ins, and routines? This action cannot be undone.')) {
      return;
    }
    try {
      await fetch('?api=clear', { method: 'POST' });
    } catch (e) {}
    localStorage.removeItem(STORAGE_KEY);
    appState = JSON.parse(JSON.stringify(cleanInitialState));
    showToast('All health data has been permanently deleted.');
    render();
    openOnboarding();
  };
}

// Member creation
$('#btnOpenAddMember').onclick = () => {
  const name = prompt('Enter profile name:');
  if (!name) return;
  const rel = prompt('Relationship (e.g. Self, Partner, Child, Parent):', 'Family') || 'Family';
  const age = prompt('Age summary (e.g. Adult, 8 years):', 'Adult') || 'Adult';
  const newId = 'm_' + Date.now().toString(36);
  appState.members.push({ id: newId, name: name.trim(), relationship: rel.trim(), ageSummary: age.trim(), accent: 'sky' });
  appState.selectedMemberID = newId;
  appState.onboarded = true;
  persistState();
  showToast('Profile added!');
  render();
};

// Render function
function render() {
  if (!appState.onboarded || !appState.members.length) {
    openOnboarding();
  }

  const curMember = appState.members.find(m => m.id === appState.selectedMemberID) || appState.members[0] || {
    id: '',
    name: SESSION_DEFAULT_NAME || 'Your Space',
    relationship: 'You',
    ageSummary: 'Adult',
    accent: 'teal'
  };

  // Render family bar
  $('#familyBar').innerHTML = appState.members.map(m => `
    <button class="family-chip ${m.id === curMember.id ? 'active' : ''}" onclick="selectMember('${m.id}')">
      <span class="family-dot" style="background:var(--${m.accent || 'teal'})"></span>
      <span>${m.name}</span>
      <small style="color:var(--muted)">(${m.relationship})</small>
    </button>
  `).join('') + `<button class="secondary" onclick="document.getElementById('btnOpenAddMember').click()" style="padding:6px 10px;font-size:0.78rem;">+ Profile</button>`;

  $('#todayMemberEyebrow').textContent = curMember.name.toUpperCase();

  // Filter entries today
  const todayEntries = appState.entries.filter(e => e.memberID === curMember.id && e.date.startsWith(appState.selectedDate));
  $('#statEntriesCount').textContent = todayEntries.length;

  // Filter routines
  const memberRoutines = appState.routines.filter(r => r.memberID === curMember.id);
  const doneCount = memberRoutines.filter(r => r.isComplete).length;
  const ratio = memberRoutines.length ? Math.round((doneCount / memberRoutines.length) * 100) : 0;
  $('#statRoutineRatio').textContent = ratio + '%';

  // Check meds status
  const medRoutines = memberRoutines.filter(r => r.category === 'Meds');
  const todayMedsLogged = todayEntries.some(e => e.category === 'Meds');
  if (medRoutines.length > 0) {
    const allMedsDone = medRoutines.every(r => r.isComplete);
    $('#statMedsStatus').textContent = allMedsDone ? '✓ All Taken' : 'Pending';
    $('#statMedsStatus').style.color = allMedsDone ? 'var(--teal)' : 'var(--gold)';
  } else if (todayMedsLogged) {
    $('#statMedsStatus').textContent = '✓ Logged Today';
    $('#statMedsStatus').style.color = 'var(--teal)';
  } else {
    $('#statMedsStatus').textContent = 'None Scheduled';
    $('#statMedsStatus').style.color = 'var(--muted)';
  }

  // Water tracker status
  const curWater = (appState.waterByDay[appState.selectedDate] && appState.waterByDay[appState.selectedDate][curMember.id]) || { dayGlasses: 0, overnightGlasses: 0 };
  $('#waterLabel').textContent = `${curWater.dayGlasses + curWater.overnightGlasses} glasses (${curWater.dayGlasses} daytime · ${curWater.overnightGlasses} overnight)`;

  // Routine Checklist
  $('#routineList').innerHTML = memberRoutines.length ? memberRoutines.map(r => `
    <div class="routine-row ${r.isComplete ? 'done' : ''}" onclick="toggleRoutine('${r.id}')">
      <div class="routine-check">${r.isComplete ? '✓' : ''}</div>
      <div style="flex:1;">
        <span class="title" style="font-weight:700;">${r.title}</span>
        <small style="display:block;color:var(--muted);">${r.dueTime}</small>
      </div>
      <span class="cat-pill cat-${r.category}">${r.category}</span>
    </div>
  `).join('') : '<p style="color:var(--muted)">No routines scheduled yet. Add routines in Profiles.</p>';

  // Today Timeline
  $('#todayTimeline').innerHTML = todayEntries.length ? todayEntries.map(e => `
    <div class="timeline-item">
      <div class="timeline-icon cat-${e.category}">♥</div>
      <div>
        <strong style="display:block;">${e.title}</strong>
        <span style="color:var(--muted);font-size:0.8rem;">${e.detail || ''}</span>
      </div>
      <div style="text-align:right;">
        <span class="cat-pill cat-${e.category}">${e.category}</span>
        <small style="display:block;color:var(--muted);margin-top:2px;">${new Date(e.date).toLocaleTimeString([], { hour:'2-digit', minute:'2-digit' })}</small>
      </div>
    </div>
  `).join('') : '<p style="color:var(--muted);padding:10px 0;">Your timeline is clean for today. Record a check-in, water glass, or habit above.</p>';

  renderCalendar(curMember.id);
  renderInsights(curMember.id);
  renderFamily(curMember);
}

window.selectMember = id => {
  appState.selectedMemberID = id;
  persistState();
  render();
};

window.toggleRoutine = id => {
  const r = appState.routines.find(x => x.id === id);
  if (r) {
    r.isComplete = !r.isComplete;
    persistState();
    render();
  }
};

function renderCalendar(memberId) {
  const scroller = $('#calendarDayScroller');
  const days = [];
  for (let i = 0; i < 30; i++) {
    const d = new Date();
    d.setDate(d.getDate() - i);
    days.push(d.toISOString().split('T')[0]);
  }
  $('#calendarSelectedDateLabel').textContent = appState.selectedDate;

  scroller.innerHTML = days.map(dayStr => {
    const isSel = dayStr === appState.selectedDate;
    const count = appState.entries.filter(e => e.memberID === memberId && e.date.startsWith(dayStr)).length;
    const dObj = new Date(dayStr + 'T12:00:00');
    return `
      <div onclick="selectCalendarDate('${dayStr}')" style="min-width:60px;height:75px;border-radius:8px;background:${isSel ? 'var(--teal)' : 'var(--panel-soft)'};color:${isSel ? '#0d1212' : 'var(--ink)'};display:flex;flex-direction:column;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;">
        <span style="font-size:0.75rem;font-weight:700;">${dObj.toLocaleDateString([], { weekday: 'short' })}</span>
        <strong style="font-size:1.2rem;">${dObj.getDate()}</strong>
        <small style="font-size:0.68rem;font-weight:800;">${count} logs</small>
      </div>
    `;
  }).join('');

  const dayLogs = appState.entries.filter(e => e.memberID === memberId && e.date.startsWith(appState.selectedDate));
  $('#calendarDayLogs').innerHTML = dayLogs.length ? dayLogs.map(e => `
    <div class="timeline-item">
      <div class="timeline-icon cat-${e.category}">♥</div>
      <div><strong>${e.title}</strong><div style="color:var(--muted);font-size:0.8rem;">${e.detail || ''}</div></div>
      <span class="cat-pill cat-${e.category}">${e.category}</span>
    </div>
  `).join('') : '<p style="color:var(--muted)">No entries on this date.</p>';

  const cats = ['Body', 'Food', 'Sleep', 'Meds', 'Smoke', 'Workout', 'Care'];
  $('#calendarCategoryTotals').innerHTML = cats.map(c => {
    const cnt = appState.entries.filter(e => e.memberID === memberId && e.category === c).length;
    return `
      <div class="stat-tile">
        <span class="cat-pill cat-${c}">${c}</span>
        <strong style="margin-top:6px;">${cnt} logs</strong>
      </div>
    `;
  }).join('');
}

window.selectCalendarDate = day => {
  appState.selectedDate = day;
  render();
};

function renderInsights(memberId) {
  const range = parseInt($('#trendRangeSelect').value) || 7;
  const cutoff = new Date(Date.now() - range * 86400000).toISOString();
  const recents = appState.checkins.filter(c => c.memberID === memberId && c.date >= cutoff);

  const avgEnergy = recents.length ? (recents.reduce((a,c) => a + c.energy, 0) / recents.length).toFixed(1) : 0;
  const avgSleep = recents.length ? (recents.reduce((a,c) => a + (c.sleepRating || 3), 0) / recents.length).toFixed(1) : 0;
  const avgStress = recents.length ? (recents.reduce((a,c) => a + c.stress, 0) / recents.length).toFixed(1) : 0;

  $('#trendEnergyLabel').textContent = `${avgEnergy} / 5`;
  $('#trendEnergyBar').style.width = (avgEnergy / 5 * 100) + '%';
  $('#trendSleepLabel').textContent = `${avgSleep} / 5`;
  $('#trendSleepBar').style.width = (avgSleep / 5 * 100) + '%';
  $('#trendStressLabel').textContent = `${avgStress} / 5`;
  $('#trendStressBar').style.width = (avgStress / 5 * 100) + '%';
}
$('#trendRangeSelect').onchange = () => renderInsights(appState.selectedMemberID);

function renderFamily(curMember) {
  $('#familyMemberList').innerHTML = appState.members.map(m => {
    const logCnt = appState.entries.filter(e => e.memberID === m.id).length;
    return `
      <div class="quick-row">
        <div style="display:flex;align-items:center;gap:10px;">
          <span class="family-dot" style="background:var(--${m.accent || 'teal'});width:14px;height:14px;"></span>
          <div>
            <strong>${m.name}</strong>
            <small style="display:block;color:var(--muted);">${m.relationship} · ${m.ageSummary}</small>
          </div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
          <span style="font-weight:700;color:var(--teal);">${logCnt} logs</span>
          ${appState.members.length > 1 ? `<button class="secondary" onclick="deleteMember('${m.id}')" style="color:var(--rose)">Delete</button>` : ''}
        </div>
      </div>
    `;
  }).join('');

  const routines = appState.routines.filter(r => r.memberID === curMember.id);
  $('#familyRoutinesManageList').innerHTML = routines.length ? routines.map(r => `
    <div class="quick-row">
      <div>
        <strong>${r.title}</strong>
        <small style="display:block;color:var(--muted);">${r.dueTime} · ${r.category}</small>
      </div>
      <button class="secondary" onclick="deleteRoutine('${r.id}')" style="color:var(--rose)">Remove</button>
    </div>
  `).join('') : '<p style="color:var(--muted)">No routines yet.</p>';
}

window.deleteMember = id => {
  if (confirm('Delete this profile and its records?')) {
    appState.members = appState.members.filter(m => m.id !== id);
    appState.entries = appState.entries.filter(e => e.memberID !== id);
    appState.routines = appState.routines.filter(r => r.memberID !== id);
    if (appState.selectedMemberID === id) appState.selectedMemberID = appState.members[0] ? appState.members[0].id : '';
    persistState();
    render();
  }
};

window.deleteRoutine = id => {
  appState.routines = appState.routines.filter(r => r.id !== id);
  persistState();
  render();
};

// Initial Render
render();
hydrateFromBackendIfEmpty();
</script>
</body>
</html>
