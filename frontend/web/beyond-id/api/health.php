<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

$bankSyncInclude = __DIR__ . '/../includes/bank-sync.php';
if (is_file($bankSyncInclude)) {
    require_once $bankSyncInclude;
}

header('Content-Type: application/json; charset=utf-8');

$uid = (int)($_SESSION['user_id'] ?? 0);
if ($uid <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Authentication required']);
    exit;
}

$action = (string)($_GET['action'] ?? $_GET['api'] ?? 'load');
$isSqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';

$upsertSql = static function (string $table, array $cols, array $pkCols) use ($isSqlite): string {
    $colList = implode(', ', $cols);
    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
    if ($isSqlite) {
        return "INSERT OR REPLACE INTO {$table} ({$colList}) VALUES ({$placeholders})";
    }
    $updates = [];
    foreach ($cols as $col) {
        if (!in_array($col, $pkCols, true)) {
            $updates[] = "{$col} = VALUES({$col})";
        }
    }
    $updateClause = $updates ? implode(', ', $updates) : "{$cols[0]} = {$cols[0]}";
    return "INSERT INTO {$table} ({$colList}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE {$updateClause}";
};

if ($action === 'load') {
    try {
        $stmtM = $pdo->prepare('SELECT id, name, relationship, age_summary AS ageSummary, accent, activity_source AS activitySource FROM health_profiles WHERE user_id = ? ORDER BY created_at ASC');
        $stmtM->execute([$uid]);
        $members = $stmtM->fetchAll();

        $stmtE = $pdo->prepare('SELECT id, member_id AS memberID, category, title, detail, attachment_label AS attachmentLabel, metrics_json, logged_at AS date FROM health_logs WHERE user_id = ? ORDER BY logged_at DESC LIMIT 500');
        $stmtE->execute([$uid]);
        $entries = [];
        while ($row = $stmtE->fetch()) {
            if (!empty($row['metrics_json'])) {
                $row['metrics'] = json_decode((string)$row['metrics_json'], true);
            }
            unset($row['metrics_json']);
            $entries[] = $row;
        }

        $stmtC = $pdo->prepare('SELECT id, member_id AS memberID, mood, energy, stress, sleep_rating AS sleepRating, note, logged_date AS date FROM health_checkins WHERE user_id = ? ORDER BY logged_date DESC LIMIT 120');
        $stmtC->execute([$uid]);
        $checkins = $stmtC->fetchAll();

        $stmtR = $pdo->prepare('SELECT id, member_id AS memberID, title, category, due_time AS dueTime, is_complete AS isComplete FROM health_routines WHERE user_id = ? ORDER BY due_time ASC');
        $stmtR->execute([$uid]);
        $routines = [];
        while ($row = $stmtR->fetch()) {
            $row['isComplete'] = (bool)$row['isComplete'];
            $routines[] = $row;
        }

        $stmtV = $pdo->prepare('SELECT id, clinic, od_sphere AS odSphere, od_cylinder AS odCylinder, od_axis AS odAxis, os_sphere AS osSphere, os_cylinder AS osCylinder, os_axis AS osAxis, pupillary_distance AS pupillaryDistance, glasses_type AS glassesType, notes, prescription_date AS prescriptionDate FROM health_vision_prescriptions WHERE user_id = ? ORDER BY prescription_date DESC');
        $stmtV->execute([$uid]);
        $visionPrescriptions = $stmtV->fetchAll();

        $stmtQ = $pdo->prepare('SELECT id, practitioner_type AS practitionerType, question, is_discussed AS isDiscussed, created_at AS createdAt FROM health_practitioner_questions WHERE user_id = ? ORDER BY created_at ASC');
        $stmtQ->execute([$uid]);
        $practitionerQuestions = [];
        while ($row = $stmtQ->fetch()) {
            $row['isDiscussed'] = (bool)$row['isDiscussed'];
            $practitionerQuestions[] = $row;
        }

        $stmtS = $pdo->prepare('SELECT logged_date AS date, steps, distance_miles AS distanceMiles, calories, floors FROM health_step_logs WHERE user_id = ? ORDER BY logged_date DESC LIMIT 30');
        $stmtS->execute([$uid]);
        $stepLogs = $stmtS->fetchAll();

        $stmtD = $pdo->prepare('SELECT id, session_type AS sessionType, angle, gum_score AS gumScore, whiteness_score AS whitenessScore, flossed, mouthwash_used AS mouthwash, notes, logged_at AS loggedAt FROM health_dental_records WHERE user_id = ? ORDER BY logged_at DESC LIMIT 60');
        $stmtD->execute([$uid]);
        $dentalRecords = [];
        while ($row = $stmtD->fetch()) {
            $row['flossed'] = (bool)$row['flossed'];
            $row['mouthwash'] = (bool)$row['mouthwash'];
            $dentalRecords[] = $row;
        }

        $walletStmt = $pdo->prepare('SELECT balance FROM beyond_wallets WHERE user_id = ? LIMIT 1');
        $walletStmt->execute([$uid]);
        $walletBalance = (float)($walletStmt->fetchColumn() ?: 0);

        $medStmt = $pdo->prepare('SELECT age, date_of_birth AS dateOfBirth, blood_type AS bloodType, height_cm AS heightCm, weight_kg AS weightKg, allergies, medications, conditions, emergency_contact AS emergencyContact, primary_clinic AS primaryClinic FROM health_medical_profile WHERE user_id = ? LIMIT 1');
        $medStmt->execute([$uid]);
        $medicalProfile = $medStmt->fetch() ?: [
            'age' => null,
            'dateOfBirth' => '',
            'bloodType' => 'Unknown',
            'heightCm' => null,
            'weightKg' => null,
            'allergies' => '',
            'medications' => '',
            'conditions' => '',
            'emergencyContact' => '',
            'primaryClinic' => '',
        ];

        $yearStart = date('Y-01-01');
        $pastYearStart = date('Y-m-d', strtotime('-365 days'));

        $waterYearStmt = $pdo->prepare('SELECT COALESCE(SUM(glasses), 0) FROM health_water_logs WHERE user_id = ? AND logged_date >= ?');
        $waterYearStmt->execute([$uid, $pastYearStart]);
        $waterGlassesPastYear = (int)$waterYearStmt->fetchColumn();

        $waterYtdStmt = $pdo->prepare('SELECT COALESCE(SUM(glasses), 0) FROM health_water_logs WHERE user_id = ? AND logged_date >= ?');
        $waterYtdStmt->execute([$uid, $yearStart]);
        $waterGlassesYtd = (int)$waterYtdStmt->fetchColumn();

        $stepsYtdStmt = $pdo->prepare('SELECT COALESCE(SUM(steps), 0) AS steps, COALESCE(SUM(distance_miles), 0) AS miles, COALESCE(SUM(calories), 0) AS calories FROM health_step_logs WHERE user_id = ? AND logged_date >= ?');
        $stepsYtdStmt->execute([$uid, $yearStart]);
        $stepsYtdRow = $stepsYtdStmt->fetch() ?: ['steps' => 0, 'miles' => 0, 'calories' => 0];

        $dentalYtdStmt = $pdo->prepare('SELECT COUNT(*) FROM health_dental_records WHERE user_id = ? AND logged_at >= ?');
        $dentalYtdStmt->execute([$uid, $yearStart]);
        $dentalYtdCount = (int)$dentalYtdStmt->fetchColumn();

        $checkinsYtdStmt = $pdo->prepare('SELECT COUNT(*) FROM health_checkins WHERE user_id = ? AND logged_date >= ?');
        $checkinsYtdStmt->execute([$uid, $yearStart]);
        $checkinsYtdCount = (int)$checkinsYtdStmt->fetchColumn();

        // Ecosystem Recommendations: Calories (Beyond Kitchen / Food Logs), Wake-Up, Bus Schedule
        $todayDate = date('Y-m-d');
        $foodStmt = $pdo->prepare('SELECT id, title, detail, metrics_json, logged_at AS date FROM health_logs WHERE user_id = ? AND category = ? ORDER BY logged_at DESC LIMIT 30');
        $foodStmt->execute([$uid, 'food']);
        $consumedCalories = 0;
        $consumedProtein = 0;
        $foodLogs = [];
        while ($fRow = $foodStmt->fetch()) {
            $m = !empty($fRow['metrics_json']) ? (json_decode((string)$fRow['metrics_json'], true) ?: []) : [];
            $cals = (int)($m['calories'] ?? 0);
            $prot = (int)($m['proteinGrams'] ?? 0);
            if (str_starts_with((string)$fRow['date'], $todayDate)) {
                $consumedCalories += $cals;
                $consumedProtein += $prot;
            }
            $foodLogs[] = [
                'id' => $fRow['id'],
                'title' => $fRow['title'],
                'detail' => $fRow['detail'],
                'calories' => $cals,
                'proteinGrams' => $prot,
                'date' => $fRow['date'],
            ];
        }
        $targetCalories = 2200;
        if (!empty($medicalProfile['weightKg']) && !empty($medicalProfile['heightCm']) && !empty($medicalProfile['age'])) {
            // Mifflin-St Jeor baseline + light activity
            $bmr = (10 * (float)$medicalProfile['weightKg']) + (6.25 * (float)$medicalProfile['heightCm']) - (5 * (int)$medicalProfile['age']) + 5;
            $targetCalories = max(1400, (int)round($bmr * 1.375));
        }
        $missingCalories = max(0, $targetCalories - $consumedCalories);

        $bankAccounts = function_exists('beyond_bank_accounts_state') ? beyond_bank_accounts_state($pdo, $uid) : [];
        $groceryBudget = function_exists('beyond_grocery_budget_state') ? beyond_grocery_budget_state($pdo, $uid, $bankAccounts, false) : null;
        $bridgePlan = function_exists('beyond_bridge_plan_state') ? beyond_bridge_plan_state($pdo, $uid) : null;

        $connectedServices = [
            ['id' => 'apple-health', 'name' => 'Apple HealthKit & Steps', 'status' => count($stepLogs) > 0 ? 'Connected' : 'Ready', 'summary' => number_format((int)$stepsYtdRow['steps']) . ' steps YTD'],
            ['id' => 'hydration', 'name' => 'Hydration & Water Log', 'status' => $waterGlassesPastYear > 0 ? 'Connected' : 'Ready', 'summary' => ($waterGlassesPastYear * 8) . ' oz (365d)'],
            ['id' => 'dental', 'name' => 'Beyond Dental Hygiene', 'status' => $dentalYtdCount > 0 ? 'Connected' : 'Ready', 'summary' => $dentalYtdCount . ' sessions YTD'],
            ['id' => 'vision', 'name' => 'Vision & Optometry Rx', 'status' => count($visionPrescriptions) > 0 ? 'Connected' : 'Ready', 'summary' => count($visionPrescriptions) . ' prescriptions'],
            ['id' => 'practitioner', 'name' => 'Practitioner & Clinic Q&A', 'status' => count($practitionerQuestions) > 0 ? 'Connected' : 'Ready', 'summary' => count($practitionerQuestions) . ' questions'],
            ['id' => 'checkins', 'name' => 'Check-ins & Daily Rhythm', 'status' => $checkinsYtdCount > 0 ? 'Connected' : 'Ready', 'summary' => $checkinsYtdCount . ' check-ins · ' . count($routines) . ' routines'],
            ['id' => 'kitchen', 'name' => 'Beyond Kitchen & Bridge Budget', 'status' => 'Connected', 'summary' => $consumedCalories . ' / ' . $targetCalories . ' kcal today'],
            ['id' => 'wallet', 'name' => 'Beyond Pay Wallet Sync', 'status' => count($bankAccounts) > 0 ? 'Connected' : 'Ready', 'summary' => number_format($walletBalance, 2) . ' BIT$'],
        ];

        $recommendations = [
            'wakeUpTime' => '05:45 AM',
            'windDownTime' => '10:00 PM',
            'busSchedule' => '3:45 PM pack-up · 4:00 PM #40 Bus (VIU → 19 Nicol St) for 5:00 PM dinner',
            'targetCalories' => $targetCalories,
            'consumedCalories' => $consumedCalories,
            'consumedProtein' => $consumedProtein,
            'missingCalories' => $missingCalories,
            'kitchenSuggestion' => $missingCalories > 0
                ? "You need ~{$missingCalories} kcal more today. Log a Beyond Kitchen meal below."
                : 'Daily calorie target reached!',
        ];

        echo json_encode([
            'ok' => true,
            'success' => true,
            'user_id' => $uid,
            'walletBalance' => $walletBalance,
            'medicalProfile' => $medicalProfile,
            'recommendations' => $recommendations,
            'connectedServices' => $connectedServices,
            'foodLogs' => $foodLogs,
            'bankAccounts' => $bankAccounts,
            'groceryBudget' => $groceryBudget,
            'bridgePlan' => $bridgePlan,
            'ytd' => [
                'waterGlassesPastYear' => $waterGlassesPastYear,
                'waterOzPastYear' => $waterGlassesPastYear * 8,
                'waterBottlesPastYear' => round(($waterGlassesPastYear * 8) / 32, 1),
                'waterGlassesYtd' => $waterGlassesYtd,
                'waterOzYtd' => $waterGlassesYtd * 8,
                'stepsYtd' => (int)$stepsYtdRow['steps'],
                'distanceMilesYtd' => round((float)$stepsYtdRow['miles'], 2),
                'caloriesYtd' => (int)$stepsYtdRow['calories'],
                'dentalSessionsYtd' => $dentalYtdCount,
                'checkinsYtd' => $checkinsYtdCount,
            ],
            'members' => $members,
            'entries' => $entries,
            'checkins' => $checkins,
            'routines' => $routines,
            'visionPrescriptions' => $visionPrescriptions,
            'practitionerQuestions' => $practitionerQuestions,
            'stepLogs' => $stepLogs,
            'dentalRecords' => $dentalRecords,
        ]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'sync' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode((string)file_get_contents('php://input'), true);
    if (!$input || !is_array($input)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        if (!empty($input['members']) && is_array($input['members'])) {
            $stmt = $pdo->prepare($upsertSql('health_profiles', ['user_id', 'id', 'name', 'relationship', 'age_summary', 'accent', 'activity_source'], ['user_id', 'id']));
            foreach ($input['members'] as $m) {
                $stmt->execute([
                    $uid,
                    (string)($m['id'] ?? 'self'),
                    (string)($m['name'] ?? 'Me'),
                    (string)($m['relationship'] ?? 'You'),
                    (string)($m['ageSummary'] ?? 'Adult'),
                    (string)($m['accent'] ?? 'teal'),
                    (string)($m['activitySource'] ?? ''),
                ]);
            }
        }

        if (!empty($input['entries']) && is_array($input['entries'])) {
            $stmt = $pdo->prepare($upsertSql('health_logs', ['user_id', 'id', 'member_id', 'category', 'title', 'detail', 'attachment_label', 'metrics_json', 'logged_at'], ['user_id', 'id']));
            foreach ($input['entries'] as $e) {
                $metricsJson = !empty($e['metrics']) ? json_encode($e['metrics']) : null;
                $stmt->execute([
                    $uid,
                    (string)($e['id'] ?? uniqid('log_', true)),
                    (string)($e['memberID'] ?? 'self'),
                    (string)($e['category'] ?? 'notes'),
                    (string)($e['title'] ?? ''),
                    (string)($e['detail'] ?? ''),
                    $e['attachmentLabel'] ?? null,
                    $metricsJson,
                    (string)($e['date'] ?? date('c')),
                ]);
            }
        }

        if (!empty($input['checkins']) && is_array($input['checkins'])) {
            $stmt = $pdo->prepare($upsertSql('health_checkins', ['user_id', 'id', 'member_id', 'mood', 'energy', 'stress', 'sleep_rating', 'note', 'logged_date'], ['user_id', 'id']));
            foreach ($input['checkins'] as $c) {
                $stmt->execute([
                    $uid,
                    (string)($c['id'] ?? uniqid('chk_', true)),
                    (string)($c['memberID'] ?? 'self'),
                    (string)($c['mood'] ?? 'Calm'),
                    (int)($c['energy'] ?? 3),
                    (int)($c['stress'] ?? 2),
                    (int)($c['sleepRating'] ?? 3),
                    $c['note'] ?? null,
                    (string)($c['date'] ?? date('Y-m-d')),
                ]);
            }
        }

        if (!empty($input['routines']) && is_array($input['routines'])) {
            $stmt = $pdo->prepare($upsertSql('health_routines', ['user_id', 'id', 'member_id', 'title', 'category', 'due_time', 'is_complete'], ['user_id', 'id']));
            foreach ($input['routines'] as $r) {
                $stmt->execute([
                    $uid,
                    (string)($r['id'] ?? uniqid('rtn_', true)),
                    (string)($r['memberID'] ?? 'self'),
                    (string)($r['title'] ?? ''),
                    (string)($r['category'] ?? 'routine'),
                    (string)($r['dueTime'] ?? '8:00 AM'),
                    !empty($r['isComplete']) ? 1 : 0,
                ]);
            }
        }

        if (!empty($input['visionPrescriptions']) && is_array($input['visionPrescriptions'])) {
            $stmt = $pdo->prepare($upsertSql('health_vision_prescriptions', ['user_id', 'id', 'clinic', 'od_sphere', 'od_cylinder', 'od_axis', 'os_sphere', 'os_cylinder', 'os_axis', 'pupillary_distance', 'glasses_type', 'notes', 'prescription_date'], ['user_id', 'id']));
            foreach ($input['visionPrescriptions'] as $v) {
                $stmt->execute([
                    $uid,
                    (string)($v['id'] ?? uniqid('vis_', true)),
                    (string)($v['clinic'] ?? 'Optometrist'),
                    (float)($v['odSphere'] ?? 0),
                    (float)($v['odCylinder'] ?? 0),
                    (int)($v['odAxis'] ?? 0),
                    (float)($v['osSphere'] ?? 0),
                    (float)($v['osCylinder'] ?? 0),
                    (int)($v['osAxis'] ?? 0),
                    (float)($v['pupillaryDistance'] ?? 63),
                    (string)($v['glassesType'] ?? 'Coding Screen Anti-Reflective'),
                    $v['notes'] ?? null,
                    (string)($v['prescriptionDate'] ?? date('Y-m-d')),
                ]);
            }
        }

        if (!empty($input['practitionerQuestions']) && is_array($input['practitionerQuestions'])) {
            $stmt = $pdo->prepare($upsertSql('health_practitioner_questions', ['user_id', 'id', 'practitioner_type', 'question', 'is_discussed'], ['user_id', 'id']));
            foreach ($input['practitionerQuestions'] as $q) {
                $stmt->execute([
                    $uid,
                    (string)($q['id'] ?? uniqid('q_', true)),
                    (string)($q['practitionerType'] ?? 'Family Doctor'),
                    (string)($q['question'] ?? ''),
                    !empty($q['isDiscussed']) ? 1 : 0,
                ]);
            }
        }

        if (!empty($input['stepLogs']) && is_array($input['stepLogs'])) {
            $stmt = $pdo->prepare($upsertSql('health_step_logs', ['user_id', 'logged_date', 'steps', 'distance_miles', 'calories', 'floors'], ['user_id', 'logged_date']));
            foreach ($input['stepLogs'] as $s) {
                $stmt->execute([
                    $uid,
                    (string)($s['date'] ?? date('Y-m-d')),
                    (int)($s['steps'] ?? 0),
                    (float)($s['distanceMiles'] ?? 0),
                    (int)($s['calories'] ?? 0),
                    (int)($s['floors'] ?? 0),
                ]);
            }
        }

        if (!empty($input['dentalRecords']) && is_array($input['dentalRecords'])) {
            $stmt = $pdo->prepare($upsertSql('health_dental_records', ['user_id', 'id', 'session_type', 'angle', 'gum_score', 'whiteness_score', 'flossed', 'mouthwash_used', 'notes', 'logged_at'], ['user_id', 'id']));
            foreach ($input['dentalRecords'] as $d) {
                $stmt->execute([
                    $uid,
                    (string)($d['id'] ?? uniqid('den_', true)),
                    (string)($d['sessionType'] ?? 'Morning Brush'),
                    (string)($d['angle'] ?? 'Front Smile'),
                    (int)($d['gumScore'] ?? 4),
                    (int)($d['whitenessScore'] ?? 4),
                    !empty($d['flossed']) ? 1 : 0,
                    !empty($d['mouthwash']) ? 1 : 0,
                    $d['notes'] ?? null,
                    (string)($d['loggedAt'] ?? date('c')),
                ]);
            }
        }

        if (!empty($input['medicalProfile']) && is_array($input['medicalProfile'])) {
            $mp = $input['medicalProfile'];
            $stmt = $pdo->prepare($upsertSql(
                'health_medical_profile',
                ['user_id', 'age', 'date_of_birth', 'blood_type', 'height_cm', 'weight_kg', 'allergies', 'medications', 'conditions', 'emergency_contact', 'primary_clinic'],
                ['user_id']
            ));
            $stmt->execute([
                $uid,
                isset($mp['age']) && $mp['age'] !== '' ? (int)$mp['age'] : null,
                (string)($mp['dateOfBirth'] ?? ''),
                (string)($mp['bloodType'] ?? 'Unknown'),
                isset($mp['heightCm']) && $mp['heightCm'] !== '' ? (float)$mp['heightCm'] : null,
                isset($mp['weightKg']) && $mp['weightKg'] !== '' ? (float)$mp['weightKg'] : null,
                (string)($mp['allergies'] ?? ''),
                (string)($mp['medications'] ?? ''),
                (string)($mp['conditions'] ?? ''),
                (string)($mp['emergencyContact'] ?? ''),
                (string)($mp['primaryClinic'] ?? ''),
            ]);
        }

        if (!empty($input['waterLog']) && is_array($input['waterLog'])) {
            $wl = $input['waterLog'];
            $glasses = max(1, (int)($wl['glasses'] ?? 1));
            $loggedDate = (string)($wl['date'] ?? date('Y-m-d'));
            $isOvernight = !empty($wl['isOvernight']) ? 1 : 0;
            $memberId = (string)($wl['memberID'] ?? 'self');
            $pdo->prepare('INSERT INTO health_water_logs (user_id, member_id, glasses, is_overnight, logged_date) VALUES (?, ?, ?, ?, ?)')
                ->execute([$uid, $memberId, $glasses, $isOvernight, $loggedDate]);
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'synced' => true]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'reward' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode((string)file_get_contents('php://input'), true);
    $amount = (float)($input['amount'] ?? 0);
    $description = trim((string)($input['description'] ?? 'Beyond Health milestone reward'));
    $idempotencyKey = trim((string)($input['idempotencyKey'] ?? ''));

    if ($amount <= 0 || $idempotencyKey === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Valid amount and idempotencyKey required']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $insertIgnore = static fn(string $sql): string => $isSqlite
            ? str_replace('INSERT INTO ', 'INSERT OR IGNORE INTO ', $sql)
            : str_replace('INSERT INTO ', 'INSERT IGNORE INTO ', $sql);

        $pdo->prepare($insertIgnore("INSERT INTO beyond_wallets(user_id, balance, currency, status) VALUES (?, 0, 'BITS', 'active')"))->execute([$uid]);
        $walletSql = 'SELECT id, balance FROM beyond_wallets WHERE user_id = ?' . ($isSqlite ? '' : ' FOR UPDATE');
        $wStmt = $pdo->prepare($walletSql);
        $wStmt->execute([$uid]);
        $walletRow = $wStmt->fetch();
        $walletId = (int)($walletRow['id'] ?? 0);

        $txStmt = $pdo->prepare($insertIgnore("INSERT INTO beyond_wallet_transactions(wallet_id, amount, type, app_slug, description, idempotency_key) VALUES (?, ?, 'credit', 'beyond-health', ?, ?)"));
        $txStmt->execute([$walletId, $amount, $description, $idempotencyKey]);
        $credited = $txStmt->rowCount() > 0;

        if ($credited) {
            $pdo->prepare('UPDATE beyond_wallets SET balance = balance + ? WHERE id = ?')->execute([$amount, $walletId]);
        }

        $balStmt = $pdo->prepare('SELECT balance FROM beyond_wallets WHERE id = ?');
        $balStmt->execute([$walletId]);
        $newBalance = (float)$balStmt->fetchColumn();

        if (!empty($input['medicalProfile']) && is_array($input['medicalProfile'])) {
            $mp = $input['medicalProfile'];
            $stmt = $pdo->prepare($upsertSql(
                'health_medical_profile',
                ['user_id', 'age', 'date_of_birth', 'blood_type', 'height_cm', 'weight_kg', 'allergies', 'medications', 'conditions', 'emergency_contact', 'primary_clinic'],
                ['user_id']
            ));
            $stmt->execute([
                $uid,
                isset($mp['age']) && $mp['age'] !== '' ? (int)$mp['age'] : null,
                (string)($mp['dateOfBirth'] ?? ''),
                (string)($mp['bloodType'] ?? 'Unknown'),
                isset($mp['heightCm']) && $mp['heightCm'] !== '' ? (float)$mp['heightCm'] : null,
                isset($mp['weightKg']) && $mp['weightKg'] !== '' ? (float)$mp['weightKg'] : null,
                (string)($mp['allergies'] ?? ''),
                (string)($mp['medications'] ?? ''),
                (string)($mp['conditions'] ?? ''),
                (string)($mp['emergencyContact'] ?? ''),
                (string)($mp['primaryClinic'] ?? ''),
            ]);
        }

        if (!empty($input['waterLog']) && is_array($input['waterLog'])) {
            $wl = $input['waterLog'];
            $glasses = max(1, (int)($wl['glasses'] ?? 1));
            $loggedDate = (string)($wl['date'] ?? date('Y-m-d'));
            $isOvernight = !empty($wl['isOvernight']) ? 1 : 0;
            $memberId = (string)($wl['memberID'] ?? 'self');
            $pdo->prepare('INSERT INTO health_water_logs (user_id, member_id, glasses, is_overnight, logged_date) VALUES (?, ?, ?, ?, ?)')
                ->execute([$uid, $memberId, $glasses, $isOvernight, $loggedDate]);
        }

        if (!empty($input['foodLog']) && is_array($input['foodLog'])) {
            $fl = $input['foodLog'];
            $stmt = $pdo->prepare($upsertSql('health_logs', ['user_id', 'id', 'member_id', 'category', 'title', 'detail', 'attachment_label', 'metrics_json', 'logged_at'], ['user_id', 'id']));
            $metrics = [
                'calories' => max(0, (int)($fl['calories'] ?? 0)),
                'proteinGrams' => max(0, (int)($fl['proteinGrams'] ?? 0)),
            ];
            $stmt->execute([
                $uid,
                (string)($fl['id'] ?? uniqid('food_', true)),
                (string)($fl['memberID'] ?? 'self'),
                'food',
                (string)($fl['title'] ?? 'Meal'),
                (string)($fl['detail'] ?? ''),
                null,
                json_encode($metrics),
                (string)($fl['date'] ?? date('c')),
            ]);
        }

        $pdo->commit();

        if (!empty($input['bridgePlan']) && is_array($input['bridgePlan']) && function_exists('beyond_bridge_plan_save')) {
            beyond_bridge_plan_save($pdo, $uid, $input['bridgePlan']);
        }
        if (!empty($input['groceryBudget']) && is_array($input['groceryBudget']) && function_exists('beyond_grocery_budget_save')) {
            beyond_grocery_budget_save($pdo, $uid, $input['groceryBudget']);
        }

        echo json_encode(['ok' => true, 'credited' => $credited, 'balance' => $newBalance]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'clear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        foreach ([
            'health_profiles',
            'health_logs',
            'health_checkins',
            'health_routines',
            'health_water_logs',
            'health_vision_prescriptions',
            'health_practitioner_questions',
            'health_step_logs',
            'health_dental_records',
        ] as $table) {
            $pdo->prepare("DELETE FROM {$table} WHERE user_id = ?")->execute([$uid]);
        }
        if (!empty($input['medicalProfile']) && is_array($input['medicalProfile'])) {
            $mp = $input['medicalProfile'];
            $stmt = $pdo->prepare($upsertSql(
                'health_medical_profile',
                ['user_id', 'age', 'date_of_birth', 'blood_type', 'height_cm', 'weight_kg', 'allergies', 'medications', 'conditions', 'emergency_contact', 'primary_clinic'],
                ['user_id']
            ));
            $stmt->execute([
                $uid,
                isset($mp['age']) && $mp['age'] !== '' ? (int)$mp['age'] : null,
                (string)($mp['dateOfBirth'] ?? ''),
                (string)($mp['bloodType'] ?? 'Unknown'),
                isset($mp['heightCm']) && $mp['heightCm'] !== '' ? (float)$mp['heightCm'] : null,
                isset($mp['weightKg']) && $mp['weightKg'] !== '' ? (float)$mp['weightKg'] : null,
                (string)($mp['allergies'] ?? ''),
                (string)($mp['medications'] ?? ''),
                (string)($mp['conditions'] ?? ''),
                (string)($mp['emergencyContact'] ?? ''),
                (string)($mp['primaryClinic'] ?? ''),
            ]);
        }

        if (!empty($input['waterLog']) && is_array($input['waterLog'])) {
            $wl = $input['waterLog'];
            $glasses = max(1, (int)($wl['glasses'] ?? 1));
            $loggedDate = (string)($wl['date'] ?? date('Y-m-d'));
            $isOvernight = !empty($wl['isOvernight']) ? 1 : 0;
            $memberId = (string)($wl['memberID'] ?? 'self');
            $pdo->prepare('INSERT INTO health_water_logs (user_id, member_id, glasses, is_overnight, logged_date) VALUES (?, ?, ?, ?, ?)')
                ->execute([$uid, $memberId, $glasses, $isOvernight, $loggedDate]);
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'cleared' => true]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unsupported action']);
