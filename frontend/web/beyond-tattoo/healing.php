<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$userId = bt_current_user_id();
$isLoggedIn = $userId > 0;
$selectedId = filter_input(INPUT_GET, 'tattoo_id', FILTER_VALIDATE_INT) ?: null;
$message = flash('success');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    $userId = bt_current_user_id();
    $isLoggedIn = true;
    $action = (string)($_POST['action'] ?? 'upload');

    if ($action === 'delete') {
        $entryId = filter_input(INPUT_POST, 'entry_id', FILTER_VALIDATE_INT) ?: 0;
        $relative = bt_delete_healing_entry($userId, $entryId);
        if ($relative) {
            $base = realpath(UPLOAD_DIR);
            $target = realpath(UPLOAD_DIR . '/' . $relative);
            if (is_string($base) && is_string($target) && str_starts_with(str_replace('\\', '/', $target), str_replace('\\', '/', $base) . '/')) {
                @unlink($target);
            }
            flash('success', 'Healing entry deleted.');
        }
        redirect('healing.php' . ($selectedId ? '?tattoo_id=' . $selectedId : ''));
    } elseif ($action === 'create_tattoo') {
        try {
            $newTattooId = bt_create_tattoo($userId, [
                'name'       => $_POST['name'] ?? '',
                'artist'     => $_POST['artist'] ?? '',
                'studio'     => $_POST['studio'] ?? '',
                'placement'  => $_POST['placement'] ?? '',
                'style'      => $_POST['style'] ?? '',
                'start_date' => $_POST['start_date'] ?? date('Y-m-d'),
                'notes'      => $_POST['notes'] ?? '',
            ]);
            flash('success', 'Tattoo healing tracker started.');
            redirect('healing.php?tattoo_id=' . $newTattooId);
        } catch (Throwable $e) {
            $error = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Could not create tattoo tracker.';
        }
    } else {
        $tattooId = filter_input(INPUT_POST, 'tattoo_id', FILTER_VALIDATE_INT) ?: null;
        $photo = $_FILES['photo'] ?? null;
        if ($tattooId === null || !bt_owned_tattoo($userId, $tattooId)) {
            $error = 'Choose one of your tattoos.';
        } elseif (!is_array($photo) || ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'Choose an image to upload.';
        } elseif ((int)($photo['size'] ?? 0) < 1 || (int)$photo['size'] > 10 * 1024 * 1024) {
            $error = 'The image must be smaller than 10 MB.';
        } elseif (!is_uploaded_file((string)$photo['tmp_name'])) {
            $error = 'The upload could not be verified.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file((string)$photo['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $dimensions = @getimagesize((string)$photo['tmp_name']);
            if (!isset($allowed[$mime]) || $dimensions === false || ($dimensions['mime'] ?? '') !== $mime) {
                $error = 'Only valid JPEG, PNG, or WebP images are accepted.';
            } elseif ((int)$dimensions[0] > 12000 || (int)$dimensions[1] > 12000) {
                $error = 'The image dimensions are too large.';
            } else {
                $ownerKey = hash('sha256', 'user:' . $userId);
                $ownerDir = UPLOAD_DIR . '/' . $ownerKey;
                if (!is_dir($ownerDir) && !mkdir($ownerDir, 0750, true) && !is_dir($ownerDir)) {
                    $error = 'Private upload storage is unavailable.';
                } else {
                    $name = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
                    $target = $ownerDir . '/' . $name;
                    if (!move_uploaded_file((string)$photo['tmp_name'], $target)) {
                        $error = 'The image could not be stored.';
                    } else {
                        try {
                            $feelingTag = trim((string)($_POST['feeling'] ?? ''));
                            $rawNotes = trim((string)($_POST['notes'] ?? ''));
                            $combinedNotes = $feelingTag !== '' ? ('[' . $feelingTag . '] ' . $rawNotes) : $rawNotes;
                            bt_add_healing_entry($userId, $tattooId, [
                                'file_path' => $ownerKey . '/' . $name,
                                'mime'      => $mime,
                                'bytes'     => (int)$photo['size'],
                                'width'     => (int)$dimensions[0],
                                'height'    => (int)$dimensions[1],
                                'notes'     => trim($combinedNotes),
                            ]);
                            flash('success', 'Healing entry saved privately (+15 Bits).');
                            redirect('healing.php?tattoo_id=' . $tattooId);
                        } catch (Throwable $e) {
                            @unlink($target);
                            $error = 'The healing entry could not be saved.';
                        }
                    }
                }
            }
        }
    }
}

$tattoos = $isLoggedIn ? bt_list_tattoos($userId) : [];
$entries = $isLoggedIn ? bt_list_healing_entries($userId) : [];

$activeTattoo = null;
if ($tattoos) {
    foreach ($tattoos as $t) {
        if ($selectedId !== null && (int)$t['id'] === (int)$selectedId) {
            $activeTattoo = $t;
            break;
        }
    }
    if (!$activeTattoo) {
        $activeTattoo = $tattoos[0];
        $selectedId = (int)$activeTattoo['id'];
    }
}

$filteredEntries = array_values(array_filter($entries, static function (array $entry) use ($selectedId): bool {
    if ($selectedId === null) return true;
    return (int)($entry['tattoo_id'] ?? 0) === (int)$selectedId;
}));

$initialHealingDay = $activeTattoo ? max(1, (int)($activeTattoo['healing_day'] ?? 1)) : 3;
$initialStartDate = $activeTattoo ? (string)($activeTattoo['start_date'] ?? date('Y-m-d')) : date('Y-m-d', strtotime('-2 days'));

$pageTitle = 'Healing Companion & Tracker — Beyond Tattoo';
require __DIR__ . '/includes/header.php';
?>
<style>
  .hc-shell {
    background:
      radial-gradient(circle at 12% 0%, rgba(162, 117, 255, 0.16), transparent 34%),
      radial-gradient(circle at 88% 8%, rgba(56, 217, 150, 0.10), transparent 32%),
      #09060e;
    color: #f7f4ff;
    min-height: 100vh;
    padding-bottom: 72px;
  }
  .hc-topbar {
    position: sticky;
    top: 0;
    z-index: 30;
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    background: rgba(11, 7, 17, 0.84);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  }
  .hc-topbar-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 14px 0;
    flex-wrap: wrap;
  }
  .hc-brand {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #fff;
    font-weight: 900;
    font-size: 16px;
    letter-spacing: -0.02em;
  }
  .hc-brand-badge {
    width: 36px;
    height: 36px;
    border-radius: 11px;
    display: grid;
    place-items: center;
    background: linear-gradient(135deg, #a275ff, #38d996);
    color: #0b0710;
    font-weight: 900;
  }
  .hc-nav-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }
  .hc-bits-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 13px;
    border-radius: 999px;
    background: rgba(240, 197, 105, 0.14);
    border: 1px solid rgba(240, 197, 105, 0.36);
    color: #f0c569;
    font-size: 12px;
    font-weight: 900;
  }
  .hc-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 38px;
    padding: 0 15px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.06);
    color: #f7f4ff;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.16s ease;
  }
  .hc-btn:hover {
    background: rgba(162, 117, 255, 0.16);
    border-color: rgba(162, 117, 255, 0.45);
  }
  .hc-btn-primary {
    background: linear-gradient(135deg, #a275ff, #7b46eb);
    border-color: rgba(196, 168, 255, 0.45);
    color: #fff;
    box-shadow: 0 8px 22px rgba(130, 74, 243, 0.34);
  }
  .hc-btn-emerald {
    background: linear-gradient(135deg, #38d996, #1ea971);
    border-color: rgba(114, 243, 190, 0.45);
    color: #06140e;
    font-weight: 900;
  }

  .hc-switcher {
    display: flex;
    align-items: center;
    gap: 10px;
    overflow-x: auto;
    padding: 20px 0 8px;
    scrollbar-width: thin;
  }
  .hc-tattoo-chip {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 10px 16px;
    border-radius: 16px;
    background: rgba(23, 16, 33, 0.85);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #e6def5;
    text-decoration: none;
    white-space: nowrap;
    font-size: 13px;
    font-weight: 800;
  }
  .hc-tattoo-chip.is-active {
    background: linear-gradient(135deg, rgba(162, 117, 255, 0.25), rgba(56, 217, 150, 0.16));
    border-color: #a275ff;
    color: #fff;
  }
  .hc-chip-day {
    padding: 3px 8px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.1);
    font-size: 11px;
    font-weight: 900;
    color: #38d996;
  }

  .hc-hero {
    margin-top: 14px;
    padding: 26px;
    border-radius: 26px;
    background:
      linear-gradient(135deg, rgba(30, 19, 45, 0.94), rgba(16, 12, 24, 0.94));
    border: 1px solid rgba(162, 117, 255, 0.28);
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.48);
  }
  .hc-hero-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
  }
  .hc-phase-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 12px;
    border-radius: 999px;
    background: rgba(56, 217, 150, 0.15);
    border: 1px solid rgba(56, 217, 150, 0.4);
    color: #38d996;
    font-size: 11px;
    font-weight: 900;
    letter-spacing: 0.08em;
    text-transform: uppercase;
  }
  .hc-hero-title {
    margin: 10px 0 6px;
    font-size: clamp(24px, 3.5vw, 34px);
    font-weight: 900;
    letter-spacing: -0.03em;
  }
  .hc-hero-meta {
    margin: 0;
    color: #b7aec8;
    font-size: 13px;
  }
  .hc-day-dial {
    display: flex;
    align-items: center;
    gap: 16px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.09);
    border-radius: 20px;
    padding: 14px 18px;
  }
  .hc-day-number {
    font-size: 32px;
    font-weight: 900;
    color: #fff;
    line-height: 1;
  }
  .hc-day-number small {
    display: block;
    font-size: 10px;
    color: #aba2ba;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    margin-bottom: 4px;
  }
  .hc-progress-track {
    margin: 20px 0 14px;
    height: 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.08);
    overflow: hidden;
  }
  .hc-progress-fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #a275ff, #38d996);
    transition: width 0.3s ease;
  }
  .hc-phase-pills {
    display: grid;
    grid-template-columns: repeat(5, minmax(140px, 1fr));
    gap: 8px;
    overflow-x: auto;
    padding-bottom: 4px;
  }
  .hc-phase-step {
    padding: 10px 12px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.07);
    cursor: pointer;
    text-align: left;
    color: #c7bfd6;
    transition: all 0.15s ease;
  }
  .hc-phase-step.is-current {
    background: rgba(162, 117, 255, 0.18);
    border-color: #a275ff;
    color: #fff;
  }
  .hc-phase-step strong {
    display: block;
    font-size: 12px;
    margin-bottom: 2px;
  }
  .hc-phase-step span {
    font-size: 11px;
    color: #9e94b0;
  }

  .hc-grid {
    display: grid;
    grid-template-columns: 1.15fr 0.85fr;
    gap: 20px;
    margin-top: 20px;
  }
  @media (max-width: 960px) {
    .hc-grid {
      grid-template-columns: 1fr;
    }
  }
  .hc-card {
    padding: 22px;
    border-radius: 22px;
    background: rgba(20, 14, 30, 0.86);
    border: 1px solid rgba(255, 255, 255, 0.09);
    box-shadow: 0 16px 42px rgba(0, 0, 0, 0.35);
    margin-bottom: 20px;
  }
  .hc-card h2 {
    margin: 0 0 6px;
    font-size: 18px;
    font-weight: 900;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .hc-card-sub {
    margin: 0 0 16px;
    color: #aba2ba;
    font-size: 13px;
    line-height: 1.5;
  }

  .hc-do-dont {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 14px;
  }
  @media (max-width: 600px) {
    .hc-do-dont {
      grid-template-columns: 1fr;
    }
  }
  .hc-list-box {
    padding: 14px;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.07);
  }
  .hc-list-box.do-box {
    border-color: rgba(56, 217, 150, 0.28);
  }
  .hc-list-box.dont-box {
    border-color: rgba(255, 107, 129, 0.28);
  }
  .hc-list-box h3 {
    margin: 0 0 8px;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
  }
  .hc-list-box ul {
    margin: 0;
    padding-left: 18px;
    font-size: 13px;
    color: #dfd8ec;
    line-height: 1.55;
  }

  .hc-task-item {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 14px;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    margin-bottom: 10px;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .hc-task-item.is-done {
    background: rgba(56, 217, 150, 0.10);
    border-color: rgba(56, 217, 150, 0.38);
  }
  .hc-task-left {
    display: flex;
    align-items: flex-start;
    gap: 12px;
  }
  .hc-check-circle {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 2px solid rgba(162, 117, 255, 0.65);
    display: grid;
    place-items: center;
    font-size: 12px;
    font-weight: 900;
    flex-shrink: 0;
    margin-top: 2px;
  }
  .hc-task-item.is-done .hc-check-circle {
    background: #38d996;
    border-color: #38d996;
    color: #06150e;
  }
  .hc-task-title {
    font-size: 14px;
    font-weight: 800;
    color: #fff;
  }
  .hc-task-desc {
    font-size: 12px;
    color: #aba2ba;
    margin-top: 2px;
  }
  .hc-task-bits {
    font-size: 11px;
    font-weight: 900;
    color: #f0c569;
    white-space: nowrap;
    padding: 4px 8px;
    border-radius: 999px;
    background: rgba(240, 197, 105, 0.12);
  }

  .hc-wrap-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 12px;
  }
  .hc-wrap-tab {
    padding: 7px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.04);
    color: #d6cee6;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
  }
  .hc-wrap-tab.is-active {
    background: rgba(162, 117, 255, 0.22);
    border-color: #a275ff;
    color: #fff;
  }

  .hc-symptom-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-bottom: 14px;
  }
  @media (max-width: 560px) {
    .hc-symptom-grid {
      grid-template-columns: 1fr;
    }
  }
  .hc-symptom-chip {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    border-radius: 13px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.09);
    color: #e6def5;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    text-align: left;
  }
  .hc-symptom-chip.is-selected {
    background: rgba(162, 117, 255, 0.22);
    border-color: #a275ff;
    color: #fff;
  }
  .hc-symptom-result {
    padding: 14px 16px;
    border-radius: 16px;
    border: 1px solid rgba(56, 217, 150, 0.35);
    background: rgba(56, 217, 150, 0.10);
  }
  .hc-symptom-result.is-monitor {
    border-color: rgba(240, 197, 105, 0.45);
    background: rgba(240, 197, 105, 0.12);
  }
  .hc-symptom-result.is-urgent {
    border-color: rgba(255, 94, 115, 0.55);
    background: rgba(255, 94, 115, 0.14);
  }
  .hc-disclaimer {
    margin-top: 10px;
    font-size: 11px;
    color: #968ca8;
    line-height: 1.45;
  }

  .hc-compare-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 16px;
  }
  .hc-compare-slot {
    border-radius: 16px;
    overflow: hidden;
    background: rgba(0, 0, 0, 0.35);
    border: 1px solid rgba(255, 255, 255, 0.1);
    aspect-ratio: 4 / 3;
    position: relative;
    display: grid;
    place-items: center;
  }
  .hc-compare-slot img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .hc-compare-badge {
    position: absolute;
    left: 10px;
    bottom: 10px;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(9, 6, 14, 0.82);
    border: 1px solid rgba(255, 255, 255, 0.16);
    font-size: 11px;
    font-weight: 800;
    color: #fff;
  }

  .hc-journal-list {
    display: grid;
    gap: 12px;
  }
  .hc-journal-item {
    display: grid;
    grid-template-columns: 76px 1fr auto;
    align-items: center;
    gap: 14px;
    padding: 12px;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
  }
  .hc-journal-thumb {
    width: 76px;
    height: 76px;
    border-radius: 12px;
    object-fit: cover;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
  }
  .hc-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 80;
    background: rgba(5, 3, 9, 0.78);
    backdrop-filter: blur(10px);
    display: none;
    place-items: center;
    padding: 20px;
  }
  .hc-modal-backdrop.is-open {
    display: grid;
  }
  .hc-modal {
    width: 100%;
    max-width: 500px;
    border-radius: 24px;
    padding: 24px;
    background: #150e20;
    border: 1px solid rgba(162, 117, 255, 0.35);
    box-shadow: 0 28px 80px rgba(0, 0, 0, 0.75);
  }
</style>

<div class="hc-shell">
  <header class="hc-topbar">
    <div class="container hc-topbar-inner">
      <a class="hc-brand" href="<?= e(bt_app_url('index.php')) ?>">
        <span class="hc-brand-badge">B</span>
        <span>Healing Companion &amp; Tracker</span>
      </a>
      <div class="hc-nav-actions">
        <span class="hc-bits-pill" id="hcBitsCounter">✦ <span id="hcBitsValue">0</span> Care Bits</span>
        <a class="hc-btn" href="<?= e(bt_app_url('ar-preview.php')) ?>">📷 AR Tattoo Camera</a>
        <?php if ($isLoggedIn): ?>
          <a class="hc-btn" href="<?= e(bt_app_url('my-tattoos.php')) ?>">My Tattoos</a>
          <a class="hc-btn" href="<?= e(bt_app_url('api/healing-export.php')) ?>">Export CSV</a>
          <button class="hc-btn hc-btn-primary" type="button" id="openNewTattooModalBtn">+ Track Tattoo</button>
        <?php else: ?>
          <a class="hc-btn hc-btn-primary" href="<?= e(beyond_url('beyond-id/auth/login.php?app=beyond-tattoo&return=' . rawurlencode(beyond_return_url()))) ?>">Sign In to Save Journal</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="container">
    <?php if ($message): ?>
      <div class="notice" style="margin-top:16px;"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="notice error-notice" style="margin-top:16px;"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Multi-Tattoo Switcher or Session Date Simulator -->
    <div class="hc-switcher" aria-label="Tracked tattoos">
      <?php if ($tattoos): ?>
        <?php foreach ($tattoos as $tattoo): ?>
          <?php $isCurrent = $activeTattoo && (int)$activeTattoo['id'] === (int)$tattoo['id']; ?>
          <a class="hc-tattoo-chip <?= $isCurrent ? 'is-active' : '' ?>" href="healing.php?tattoo_id=<?= (int)$tattoo['id'] ?>">
            <span><?= e($tattoo['name']) ?></span>
            <span class="hc-chip-day">Day <?= (int)$tattoo['healing_day'] ?></span>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="hc-tattoo-chip is-active">
          <span>Interactive Aftercare Companion</span>
          <span class="hc-chip-day" id="hcSimChipDay">Day <?= (int)$initialHealingDay ?></span>
        </div>
      <?php endif; ?>
    </div>

    <!-- Hero Phase Banner -->
    <section class="hc-hero">
      <div class="hc-hero-top">
        <div>
          <span class="hc-phase-badge" id="hcPhaseBadge">Phase 1 • Days 0–3</span>
          <h1 class="hc-hero-title" id="hcHeroTitle">
            <?= $activeTattoo ? e($activeTattoo['name']) : '30-Day Tattoo Healing Companion' ?>
          </h1>
          <p class="hc-hero-meta" id="hcHeroMeta">
            <?php if ($activeTattoo): ?>
              <?= e(($activeTattoo['placement'] ?: 'Custom Placement') . ' • ' . ($activeTattoo['artist_name'] ?: 'Studio Artist') . ' • Started ' . $activeTattoo['start_date']) ?>
            <?php else: ?>
              Adjust your session date or click any phase below to inspect clinical aftercare guidance, daily care tasks, and symptom checks.
            <?php endif; ?>
          </p>
        </div>

        <div class="hc-day-dial">
          <div class="hc-day-number">
            <small>Healing</small>
            Day <span id="hcDayDisplay"><?= (int)$initialHealingDay ?></span>
          </div>
          <div>
            <label for="hcSessionDateInput" style="display:block;font-size:11px;color:#b7aec8;font-weight:700;margin-bottom:4px;">Session Date</label>
            <input
              type="date"
              id="hcSessionDateInput"
              class="input"
              style="padding:6px 10px;min-height:34px;font-size:12px;"
              value="<?= e($initialStartDate) ?>"
              max="<?= e(date('Y-m-d')) ?>"
            >
          </div>
        </div>
      </div>

      <div class="hc-progress-track" aria-hidden="true">
        <div class="hc-progress-fill" id="hcProgressFill" style="width: 10%;"></div>
      </div>

      <div class="hc-phase-pills" role="tablist" aria-label="30-Day Healing Phases">
        <button type="button" class="hc-phase-step" data-phase-index="0">
          <strong>Days 0–3</strong>
          <span>Plasma &amp; Shield</span>
        </button>
        <button type="button" class="hc-phase-step" data-phase-index="1">
          <strong>Days 4–7</strong>
          <span>Dry &amp; Tight</span>
        </button>
        <button type="button" class="hc-phase-step" data-phase-index="2">
          <strong>Days 8–14</strong>
          <span>Peeling &amp; Flaking</span>
        </button>
        <button type="button" class="hc-phase-step" data-phase-index="3">
          <strong>Days 15–30</strong>
          <span>Silver Skin Bloom</span>
        </button>
        <button type="button" class="hc-phase-step" data-phase-index="4">
          <strong>Day 31+</strong>
          <span>Settled &amp; UV Care</span>
        </button>
      </div>
    </section>

    <div class="hc-grid">
      <!-- Left Column: Phase Guidance, Daily Routine, Wrap Removal, Symptom Checker -->
      <div>
        <!-- Current Phase Guidance Card -->
        <section class="hc-card" aria-live="polite">
          <h2>
            <span id="hcPhaseHeadline">Plasma &amp; Protection Window</span>
            <span class="hc-chip-day" id="hcPhaseRangeLabel">Days 0–3</span>
          </h2>
          <p class="hc-card-sub" id="hcPhaseSummary">
            Your skin is treating fresh ink like a superficial dermal abrasion. Warmth, mild swelling, and ink-tinted plasma weeping under your wrap are completely expected.
          </p>
          <div class="hc-do-dont">
            <div class="hc-list-box do-box">
              <h3 style="color:#38d996;">✓ Essential Do’s</h3>
              <ul id="hcPhaseDos"></ul>
            </div>
            <div class="hc-list-box dont-box">
              <h3 style="color:#ff6b81;">✕ Strict Don’ts</h3>
              <ul id="hcPhaseDonts"></ul>
            </div>
          </div>
        </section>

        <!-- Daily Care Routine Checklist -->
        <section class="hc-card">
          <h2>
            <span>Today’s Care Routine</span>
            <span style="font-size:12px;color:#38d996;font-weight:800;" id="hcRoutineProgressText">0 / 4 Completed</span>
          </h2>
          <p class="hc-card-sub">Complete your daily gentle wash, breathable hydration, and protection steps to earn Care Bits and keep your ink crisp.</p>

          <div id="hcTaskList">
            <div class="hc-task-item" data-task-id="morning_wash" data-bits="10">
              <div class="hc-task-left">
                <div class="hc-check-circle">✓</div>
                <div>
                  <div class="hc-task-title">Morning Gentle Antimicrobial Wash</div>
                  <div class="hc-task-desc">Wash with clean hands and lukewarm water using fragrance-free soap. Pat dry with a fresh paper towel.</div>
                </div>
              </div>
              <span class="hc-task-bits">+10 Bits</span>
            </div>

            <div class="hc-task-item" data-task-id="hydration_layer" data-bits="10">
              <div class="hc-task-left">
                <div class="hc-check-circle">✓</div>
                <div>
                  <div class="hc-task-title">Whisper-Thin Aftercare Balm / Lotion</div>
                  <div class="hc-task-desc">Apply a rice-grain amount of breathable, fragrance-free aftercare ointment—never suffocate the pores.</div>
                </div>
              </div>
              <span class="hc-task-bits">+10 Bits</span>
            </div>

            <div class="hc-task-item" data-task-id="friction_uv_shield" data-bits="10">
              <div class="hc-task-left">
                <div class="hc-check-circle">✓</div>
                <div>
                  <div class="hc-task-title">Zero Submersion, UV &amp; Friction Guard</div>
                  <div class="hc-task-desc">Wear loose cotton layers and avoid pools, baths, saunas, direct sun, and heavy gym friction.</div>
                </div>
              </div>
              <span class="hc-task-bits">+10 Bits</span>
            </div>

            <div class="hc-task-item" data-task-id="evening_check" data-bits="10">
              <div class="hc-task-left">
                <div class="hc-check-circle">✓</div>
                <div>
                  <div class="hc-task-title">Evening Cleanse &amp; Clean Bedding Check</div>
                  <div class="hc-task-desc">Rinse away afternoon sweat, let air dry 10 minutes, and sleep on clean breathable sheets.</div>
                </div>
              </div>
              <span class="hc-task-bits">+10 Bits</span>
            </div>
          </div>
        </section>

        <!-- Wrap Removal Guide -->
        <section class="hc-card">
          <h2>
            <span>Wrap &amp; Bandage Guide</span>
            <span style="font-size:11px;color:#aba2ba;font-weight:700;">Select your studio wrap</span>
          </h2>
          <p class="hc-card-sub">Different studio dressings require different removal timelines and techniques.</p>

          <div class="hc-wrap-tabs" role="tablist">
            <button type="button" class="hc-wrap-tab is-active" data-wrap-type="second_skin">SecondSkin / Saniderm</button>
            <button type="button" class="hc-wrap-tab" data-wrap-type="cling_film">Traditional Cling Wrap</button>
            <button type="button" class="hc-wrap-tab" data-wrap-type="absorbent_pad">Medical Absorbent Pad</button>
          </div>
          <div class="hc-list-box" id="hcWrapContent" style="font-size:13px;line-height:1.6;color:#e6def5;">
            <strong>SecondSkin / Medical Adhesive Film (3–5 Days):</strong> Leave the breathable film intact while fluid pools inside—unless the seal leaks or skin reddens along the adhesive edge. To remove, step into a warm shower, work warm soapy water under a corner, and stretch the film <em>low and parallel</em> to the skin rather than pulling upward.
          </div>
        </section>

        <!-- "Is My Tattoo Normal?" Symptom & Health Evaluator -->
        <section class="hc-card">
          <h2>
            <span>🩺 “Is My Tattoo Normal?” Check</span>
            <span style="font-size:11px;color:#a275ff;font-weight:800;">Interactive Triage</span>
          </h2>
          <p class="hc-card-sub">Select any symptoms you are noticing today to compare them against your current healing day.</p>

          <div class="hc-symptom-grid" id="hcSymptomGrid">
            <button type="button" class="hc-symptom-chip" data-symptom="mild_redness" data-severity="normal">
              <span>🌡️ Mild warmth &amp; slight redness</span>
            </button>
            <button type="button" class="hc-symptom-chip" data-symptom="ink_weeping" data-severity="normal">
              <span>💧 Clear/ink-tinted fluid on Days 0–3</span>
            </button>
            <button type="button" class="hc-symptom-chip" data-symptom="flaking_itch" data-severity="normal">
              <span>🍂 Light peeling, flaking &amp; itching</span>
            </button>
            <button type="button" class="hc-symptom-chip" data-symptom="cloudy_silver" data-severity="normal">
              <span>🌫️ Dull or “cloudy” silver sheen</span>
            </button>
            <button type="button" class="hc-symptom-chip" data-symptom="excess_scab" data-severity="monitor">
              <span>🪨 Thick, cracked, or over-moisturized scabs</span>
            </button>
            <button type="button" class="hc-symptom-chip" data-symptom="adhesive_rash" data-severity="monitor">
              <span>🩹 Redness strictly along bandage border</span>
            </button>
            <button type="button" class="hc-symptom-chip" data-symptom="spreading_heat" data-severity="urgent">
              <span>🔥 Spreading red streaks or worsening throbbing pain</span>
            </button>
            <button type="button" class="hc-symptom-chip" data-symptom="pus_fever" data-severity="urgent">
              <span>⚠️ Thick yellow/green pus, foul odor, or fever/chills</span>
            </button>
          </div>

          <div class="hc-symptom-result" id="hcSymptomResult" role="status">
            <strong id="hcSymptomHeadline" style="display:block;margin-bottom:4px;font-size:14px;">Expected Healing Response</strong>
            <span id="hcSymptomAdvice" style="font-size:13px;line-height:1.5;color:#e6def5;">
              Tap any symptoms above to evaluate whether they match normal dermal recovery for your current day.
            </span>
          </div>
          <p class="hc-disclaimer">
            <strong>Medical Disclaimer:</strong> This interactive guide is for educational tattoo aftercare support only and is not a substitute for professional medical diagnosis. If you suspect an infection, allergic reaction, or experience systemic symptoms (fever, chills, spreading redness), seek care from a licensed physician or urgent care clinic immediately.
          </p>
        </section>
      </div>

      <!-- Right Column: Day 1 vs Today Evolution + Private Photo Upload + Journal Timeline -->
      <div>
        <?php if (count($filteredEntries) >= 2): ?>
          <?php
            $firstEntry = $filteredEntries[count($filteredEntries) - 1];
            $latestEntry = $filteredEntries[0];
          ?>
          <section class="hc-card">
            <h2>
              <span>Day 1 vs. Latest Evolution</span>
              <span style="font-size:11px;color:#38d996;font-weight:800;"><?= count($filteredEntries) ?> Photos</span>
            </h2>
            <p class="hc-card-sub">Side-by-side comparison from your earliest private log to your most recent photo.</p>
            <div class="hc-compare-grid">
              <a class="hc-compare-slot" href="api/healing-photo.php?id=<?= (int)$firstEntry['id'] ?>" target="_blank">
                <img src="api/healing-photo.php?id=<?= (int)$firstEntry['id'] ?>" alt="Earliest healing photo">
                <span class="hc-compare-badge">Start • <?= e(date('M j', strtotime((string)$firstEntry['created_at']))) ?></span>
              </a>
              <a class="hc-compare-slot" href="api/healing-photo.php?id=<?= (int)$latestEntry['id'] ?>" target="_blank">
                <img src="api/healing-photo.php?id=<?= (int)$latestEntry['id'] ?>" alt="Latest healing photo">
                <span class="hc-compare-badge">Latest • <?= e(date('M j', strtotime((string)$latestEntry['created_at']))) ?></span>
              </a>
            </div>
          </section>
        <?php endif; ?>

        <!-- Upload Today's Photo Card -->
        <section class="hc-card">
          <h2>
            <span>Log Today’s Healing Photo</span>
            <span class="hc-task-bits">+15 Bits</span>
          </h2>
          <p class="hc-card-sub">JPEG, PNG, or WebP up to 10 MB. Stored encrypted-at-rest in your private Beyond Tattoo account.</p>

          <?php if ($isLoggedIn): ?>
            <?php if ($tattoos): ?>
              <form class="form-grid" method="post" enctype="multipart/form-data">
                <input type="hidden" name="_csrf" value="<?= e(bt_csrf_token()) ?>">
                <input type="hidden" name="action" value="upload">

                <label style="font-size:12px;font-weight:800;color:#d6cee6;">Tattoo</label>
                <select class="input" name="tattoo_id" required>
                  <option value="">Choose tattoo</option>
                  <?php foreach ($tattoos as $tattoo): ?>
                    <option value="<?= (int)$tattoo['id'] ?>" <?= ((int)$selectedId === (int)$tattoo['id']) ? 'selected' : '' ?>>
                      <?= e($tattoo['name']) ?> — Day <?= (int)$tattoo['healing_day'] ?>
                    </option>
                  <?php endforeach; ?>
                </select>

                <label style="font-size:12px;font-weight:800;color:#d6cee6;">How does it feel today?</label>
                <select class="input" name="feeling">
                  <option value="Feeling Great">✨ Feeling Great — Calm &amp; Clean</option>
                  <option value="Slightly Tight">🩹 Slightly Tight or Warm</option>
                  <option value="Itchy & Peeling">🍂 Itchy &amp; Flaking (Hands Off!)</option>
                  <option value="Silver Sheen">🌫️ Cloudy / Silver Skin Stage</option>
                  <option value="Needs Artist Check">🔍 Monitoring / Question for Artist</option>
                </select>

                <label style="font-size:12px;font-weight:800;color:#d6cee6;">Private Progress Photo</label>
                <input class="input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>

                <textarea class="input" name="notes" maxlength="2000" rows="3" placeholder="Any notes on balm used, wrap removal, or areas that feel tight?"></textarea>

                <button class="hc-btn hc-btn-primary" type="submit" style="width:100%;min-height:44px;">Save Private Healing Entry (+15 Bits)</button>
              </form>
            <?php else: ?>
              <div style="padding:16px;border-radius:16px;background:rgba(162,117,255,0.10);border:1px solid rgba(162,117,255,0.3);">
                <p style="margin:0 0 12px;font-size:13px;color:#e6def5;">Start tracking your first tattoo to unlock private photo journaling and side-by-side healing comparisons.</p>
                <button class="hc-btn hc-btn-primary" type="button" id="openNewTattooEmptyBtn">+ Add Your First Tattoo</button>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <div style="padding:18px;border-radius:16px;background:rgba(162,117,255,0.10);border:1px solid rgba(162,117,255,0.3);">
              <p style="margin:0 0 12px;font-size:13px;color:#e6def5;line-height:1.55;">
                Sign in with your <strong>Beyond ID</strong> to store private daily healing photos, track multiple tattoos across devices, and export your clinical timeline CSV.
              </p>
              <a class="hc-btn hc-btn-primary" href="<?= e(beyond_url('beyond-id/auth/login.php?app=beyond-tattoo&return=' . rawurlencode(beyond_return_url()))) ?>">
                Sign In with Beyond ID →
              </a>
            </div>
          <?php endif; ?>
        </section>

        <!-- Private Journal Timeline -->
        <section class="hc-card">
          <h2>
            <span>Private Photo Timeline</span>
            <?php if ($entries): ?>
              <span style="font-size:12px;color:#aba2ba;"><?= count($entries) ?> total</span>
            <?php endif; ?>
          </h2>
          <p class="hc-card-sub">Only you can view or export these private healing photos.</p>

          <div class="hc-journal-list">
            <?php foreach ($entries as $entry): ?>
              <article class="hc-journal-item">
                <a href="api/healing-photo.php?id=<?= (int)$entry['id'] ?>" target="_blank" title="Open full photo">
                  <img class="hc-journal-thumb" src="api/healing-photo.php?id=<?= (int)$entry['id'] ?>" alt="<?= e($entry['tattoo_name'] ?: 'Tattoo photo') ?>" loading="lazy">
                </a>
                <div>
                  <a href="api/healing-photo.php?id=<?= (int)$entry['id'] ?>" target="_blank" style="color:#fff;text-decoration:none;font-weight:800;font-size:14px;">
                    <?= e($entry['tattoo_name'] ?: 'Tattoo') ?>
                  </a>
                  <div style="font-size:12px;color:#38d996;font-weight:700;margin-top:2px;">
                    <?= e(date('M j, Y • g:i A', strtotime((string)$entry['created_at']))) ?>
                  </div>
                  <?php if (!empty($entry['notes'])): ?>
                    <p style="margin:4px 0 0;font-size:12px;color:#cfc7de;line-height:1.45;"><?= e($entry['notes']) ?></p>
                  <?php endif; ?>
                </div>
                <form method="post" onsubmit="return confirm('Delete this private healing entry?');">
                  <input type="hidden" name="_csrf" value="<?= e(bt_csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="entry_id" value="<?= (int)$entry['id'] ?>">
                  <button class="hc-btn" type="submit" aria-label="Delete entry">Delete</button>
                </form>
              </article>
            <?php endforeach; ?>

            <?php if (!$entries): ?>
              <p class="meta" style="margin:0;">Your private healing photo timeline will appear here as you log daily snapshots.</p>
            <?php endif; ?>
          </div>
        </section>
      </div>
    </div>
  </main>
</div>

<?php if ($isLoggedIn): ?>
  <!-- Modal: Quick Add Tattoo to Healing Tracker -->
  <div class="hc-modal-backdrop" id="hcNewTattooModal" role="dialog" aria-modal="true" aria-labelledby="hcModalTitle">
    <div class="hc-modal">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
        <h2 id="hcModalTitle" style="margin:0;font-size:20px;font-weight:900;">Start New Tattoo Tracker</h2>
        <button type="button" class="hc-btn" id="closeNewTattooModalBtn">✕</button>
      </div>
      <form class="form-grid" method="post">
        <input type="hidden" name="_csrf" value="<?= e(bt_csrf_token()) ?>">
        <input type="hidden" name="action" value="create_tattoo">
        <input class="input" type="text" name="name" placeholder="Tattoo title (e.g. Botanical Forearm Serpent)" required maxlength="200">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <input class="input" type="text" name="placement" placeholder="Placement (e.g. Inner Forearm)" maxlength="160">
          <input class="input" type="text" name="style" placeholder="Style (e.g. Fine Line / Blackwork)" maxlength="160">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <input class="input" type="text" name="artist" placeholder="Artist name" maxlength="200">
          <input class="input" type="text" name="studio" placeholder="Studio name" maxlength="200">
        </div>
        <label style="font-size:12px;font-weight:800;color:#d6cee6;">Session Date</label>
        <input class="input" type="date" name="start_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required>
        <textarea class="input" name="notes" rows="2" placeholder="Wrap type, ink notes, or artist aftercare instructions"></textarea>
        <button class="hc-btn hc-btn-primary" type="submit" style="width:100%;min-height:44px;">Create 30-Day Healing Tracker</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
(function () {
  const PHASES = [
    {
      badge: 'Phase 1 • Days 0–3',
      range: 'Days 0–3',
      headline: 'Plasma & Protection Window',
      summary: 'Your skin treats fresh tattoo ink as an open superficial wound. Warmth, mild redness, and clear or ink-tinted plasma weeping under your dressing are completely normal.',
      dos: [
        'Wash hands for 20 seconds before touching near your tattoo.',
        'Cleanse gently with lukewarm water and fragrance-free antimicrobial soap after removing traditional wrap.',
        'Pat dry with a clean single-use paper towel and let air-breathe 10 minutes.'
      ],
      donts: [
        'Never re-wrap with kitchen cling film unless explicitly instructed by your artist.',
        'Avoid thick petroleum coats that trap heat and clog healing pores.',
        'Zero alcohol, hydrogen peroxide, or scented body washes.'
      ]
    },
    {
      badge: 'Phase 2 • Days 4–7',
      range: 'Days 4–7',
      headline: 'Dryness & Tight Skin',
      summary: 'Weeping stops and the top epidermal layer begins to tighten and form micro-scabs. Lines may look slightly raised or dark as the skin seals.',
      dos: [
        'Apply a whisper-thin layer of breathable aftercare balm or fragrance-free lotion 2–3 times daily.',
        'Wear soft, loose cotton clothing that will not rub against sealing linework.',
        'Keep showers brief and lukewarm rather than steaming hot.'
      ],
      donts: [
        'Do not over-moisturize—soggy scabs bubble and pull pigment out.',
        'Avoid heavy gym sessions that stretch or drench the area in sweat.',
        'Never soak in bathtubs, hot tubs, lakes, or swimming pools.'
      ]
    },
    {
      badge: 'Phase 3 • Days 8–14',
      range: 'Days 8–14',
      headline: 'Peeling, Flaking & Peak Itch',
      summary: 'Colored or black skin flakes shed like a sunburn while new epidermis forms underneath. Itching peaks during this week—keep your fingernails away.',
      dos: [
        'Let every flake and scab fall off naturally in the shower.',
        'Soothe itching by gently patting over clothing or applying cool lotion.',
        'Continue twice-daily gentle washing and light fragrance-free hydration.'
      ],
      donts: [
        'Never pick, scratch, peel, or scrub flaking skin—this causes ink fallout and scarring.',
        'Avoid loofahs, washcloths, exfoliating scrubs, and shaving over the tattoo.',
        'Keep pets and pet dander away from uncovered healing skin.'
      ]
    },
    {
      badge: 'Phase 4 • Days 15–30',
      range: 'Days 15–30',
      headline: 'Silver Skin & Deep Dermal Settling',
      summary: 'Surface peeling finishes, leaving a translucent “silver skin” veil that makes black ink look temporarily muted or cloudy while deeper dermis layers remodel.',
      dos: [
        'Moisturize daily with a clean, ceramide-rich lotion to restore skin barrier elasticity.',
        'Inspect healed lines in natural light; note any tiny spots for a 6-week studio touch-up.',
        'Stay hydrated and shield the area from direct UV rays with UPF clothing.'
      ],
      donts: [
        'Do not panic if the tattoo looks slightly dull—clarity returns as the epidermis thins.',
        'Avoid tanning beds or prolonged direct sun exposure while new skin is thin.'
      ]
    },
    {
      badge: 'Phase 5 • Day 31+',
      range: 'Day 31+',
      headline: 'Fully Settled & Lifetime UV Protection',
      summary: 'Your epidermis has regenerated and ink particles are locked inside the dermis. Long-term vibrancy now depends on UV defense and skin hydration.',
      dos: [
        'Apply broad-spectrum SPF 30–50 sunscreen whenever your tattoo is exposed to sunlight.',
        'Moisturize regularly so crisp fine-line and blackwork contrast stays bold.',
        'Log a monthly milestone snapshot in your journal to track long-term ink aging.'
      ],
      donts: [
        'Never let cured ink sunburn—UV radiation breaks down pigment particles over time.'
      ]
    }
  ];

  const WRAP_GUIDES = {
    second_skin: '<strong>SecondSkin / Medical Adhesive Film (3–5 Days):</strong> Leave the breathable film intact while fluid pools inside—unless the seal leaks or skin reddens along the adhesive edge. To remove, step into a warm shower, work warm soapy water under a corner, and stretch the film <em>low and parallel</em> to the skin rather than pulling upward.',
    cling_film: '<strong>Traditional Cling Wrap (First 2–4 Hours):</strong> Designed only for the ride home from the studio. Wash your hands thoroughly, remove the wrap within 2–4 hours, and gently wash away all slippery plasma and excess ink with lukewarm water and fragrance-free soap so scabs do not form.',
    absorbent_pad: '<strong>Medical Absorbent Pad / Meat Pack (4–12 Hours):</strong> Used for heavy blackwork or color saturation. Remove after the artist-specified window (typically 4–12 hours). If any fiber sticks slightly, soak with clean lukewarm water in the shower until it releases effortlessly—never rip it dry.'
  };

  const dateInput = document.getElementById('hcSessionDateInput');
  const dayDisplay = document.getElementById('hcDayDisplay');
  const simChipDay = document.getElementById('hcSimChipDay');
  const progressFill = document.getElementById('hcProgressFill');
  const phaseBadge = document.getElementById('hcPhaseBadge');
  const phaseHeadline = document.getElementById('hcPhaseHeadline');
  const phaseRangeLabel = document.getElementById('hcPhaseRangeLabel');
  const phaseSummary = document.getElementById('hcPhaseSummary');
  const phaseDos = document.getElementById('hcPhaseDos');
  const phaseDonts = document.getElementById('hcPhaseDonts');
  const phaseSteps = Array.from(document.querySelectorAll('.hc-phase-step'));

  function phaseIndexForDay(day) {
    if (day <= 3) return 0;
    if (day <= 7) return 1;
    if (day <= 14) return 2;
    if (day <= 30) return 3;
    return 4;
  }

  function renderPhase(index) {
    const phase = PHASES[index] || PHASES[0];
    phaseBadge.textContent = phase.badge;
    phaseHeadline.textContent = phase.headline;
    phaseRangeLabel.textContent = phase.range;
    phaseSummary.textContent = phase.summary;
    phaseDos.innerHTML = phase.dos.map((item) => '<li>' + item + '</li>').join('');
    phaseDonts.innerHTML = phase.donts.map((item) => '<li>' + item + '</li>').join('');
    phaseSteps.forEach((btn, i) => {
      btn.classList.toggle('is-current', i === index);
    });
  }

  function updateFromDay(day) {
    const safeDay = Math.max(1, day);
    dayDisplay.textContent = String(safeDay);
    if (simChipDay) simChipDay.textContent = 'Day ' + safeDay;
    const pct = Math.min(100, Math.max(4, Math.round((safeDay / 30) * 100)));
    progressFill.style.width = pct + '%';
    renderPhase(phaseIndexForDay(safeDay));
  }

  if (dateInput) {
    dateInput.addEventListener('change', function () {
      const picked = new Date(dateInput.value + 'T00:00:00');
      const now = new Date();
      const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
      if (!isNaN(picked.getTime())) {
        const diffDays = Math.max(1, Math.floor((today - picked) / 86400000) + 1);
        updateFromDay(diffDays);
      }
    });
  }

  phaseSteps.forEach((btn) => {
    btn.addEventListener('click', function () {
      const idx = parseInt(btn.getAttribute('data-phase-index') || '0', 10);
      renderPhase(idx);
    });
  });

  // Daily routine checklist + Care Bits in localStorage
  const todayKey = new Date().toISOString().slice(0, 10);
  const storageKey = 'bt_healing_tasks_' + todayKey;
  const bitsStorageKey = 'bt_healing_total_bits';
  const taskElements = Array.from(document.querySelectorAll('.hc-task-item'));
  const routineProgressText = document.getElementById('hcRoutineProgressText');
  const bitsValueEl = document.getElementById('hcBitsValue');

  let completedTasks = {};
  try {
    completedTasks = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
  } catch (e) {
    completedTasks = {};
  }
  let totalBits = parseInt(localStorage.getItem(bitsStorageKey) || '<?= count($entries) * 15 ?>', 10) || 0;

  function syncRoutineUI() {
    let doneCount = 0;
    taskElements.forEach((el) => {
      const id = el.getAttribute('data-task-id');
      const isDone = Boolean(completedTasks[id]);
      el.classList.toggle('is-done', isDone);
      if (isDone) doneCount++;
    });
    if (routineProgressText) {
      routineProgressText.textContent = doneCount + ' / ' + taskElements.length + ' Completed';
    }
    if (bitsValueEl) {
      bitsValueEl.textContent = String(totalBits);
    }
  }

  taskElements.forEach((el) => {
    el.addEventListener('click', function () {
      const id = el.getAttribute('data-task-id');
      const bits = parseInt(el.getAttribute('data-bits') || '10', 10);
      if (completedTasks[id]) {
        delete completedTasks[id];
        totalBits = Math.max(0, totalBits - bits);
      } else {
        completedTasks[id] = true;
        totalBits += bits;
      }
      try {
        localStorage.setItem(storageKey, JSON.stringify(completedTasks));
        localStorage.setItem(bitsStorageKey, String(totalBits));
      } catch (e) {}
      syncRoutineUI();
    });
  });

  // Wrap tabs
  const wrapTabs = Array.from(document.querySelectorAll('.hc-wrap-tab'));
  const wrapContent = document.getElementById('hcWrapContent');
  wrapTabs.forEach((tab) => {
    tab.addEventListener('click', function () {
      const type = tab.getAttribute('data-wrap-type');
      wrapTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
      if (wrapContent && WRAP_GUIDES[type]) {
        wrapContent.innerHTML = WRAP_GUIDES[type];
      }
    });
  });

  // Symptom evaluator
  const symptomChips = Array.from(document.querySelectorAll('.hc-symptom-chip'));
  const symptomResult = document.getElementById('hcSymptomResult');
  const symptomHeadline = document.getElementById('hcSymptomHeadline');
  const symptomAdvice = document.getElementById('hcSymptomAdvice');

  function evaluateSymptoms() {
    const active = symptomChips.filter((c) => c.classList.contains('is-selected'));
    symptomResult.classList.remove('is-monitor', 'is-urgent');
    if (active.length === 0) {
      symptomHeadline.textContent = 'Expected Healing Response';
      symptomAdvice.textContent = 'Tap any symptoms above to evaluate whether they match normal dermal recovery for your current day.';
      return;
    }
    const severities = active.map((c) => c.getAttribute('data-severity'));
    if (severities.includes('urgent')) {
      symptomResult.classList.add('is-urgent');
      symptomHeadline.textContent = '⚠️ Seek Prompt Medical Evaluation';
      symptomAdvice.textContent = 'Spreading redness, worsening throbbing heat after Day 3, yellow/green discharge, or fever are potential signs of skin infection. Do not apply heavy ointment—contact a physician or urgent care clinic today.';
    } else if (severities.includes('monitor')) {
      symptomResult.classList.add('is-monitor');
      symptomHeadline.textContent = '🔍 Monitor Closely & Adjust Aftercare';
      symptomAdvice.textContent = 'Thick scabs or redness along a bandage edge usually come from trapped moisture or adhesive irritation. Remove SecondSkin gently under warm running water, let the skin air-dry, and use a much thinner layer of fragrance-free lotion.';
    } else {
      symptomHeadline.textContent = '✓ Normal Stage-Appropriate Healing';
      symptomAdvice.textContent = 'Mild warmth in the first 72 hours, light flaking in Week 2, and a cloudy silver sheen in Weeks 3–4 are classic signs of healthy epidermal turnover. Keep hands clean and never pick flakes.';
    }
  }

  symptomChips.forEach((chip) => {
    chip.addEventListener('click', function () {
      chip.classList.toggle('is-selected');
      evaluateSymptoms();
    });
  });

  // Modal controls
  const modal = document.getElementById('hcNewTattooModal');
  const openBtn = document.getElementById('openNewTattooModalBtn');
  const openEmptyBtn = document.getElementById('openNewTattooEmptyBtn');
  const closeBtn = document.getElementById('closeNewTattooModalBtn');
  function openModal() { if (modal) modal.classList.add('is-open'); }
  function closeModal() { if (modal) modal.classList.remove('is-open'); }
  if (openBtn) openBtn.addEventListener('click', openModal);
  if (openEmptyBtn) openEmptyBtn.addEventListener('click', openModal);
  if (closeBtn) closeBtn.addEventListener('click', closeModal);
  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });
  }

  updateFromDay(<?= (int)$initialHealingDay ?>);
  syncRoutineUI();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
