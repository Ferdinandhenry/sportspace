<?php
require_once 'config.php';

$selectedEventId = (int)($_GET['event_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' and ($_POST['action'] ?? '') === 'register_team') {
    requireLogin();
    $eid      = (int)$_POST['event_id'];
    $teamName = trim($_POST['team_name'] ?? '');
    $members  = trim($_POST['members_text'] ?? '');

    if ($teamName === '' or $members === '') {
        setFlash('Nama tim dan daftar pemain wajib diisi.', 'err');
        header("Location: events.php?event_id={$eid}");
        exit;
    }

    $evStmt = $pdo->prepare("SELECT * FROM events WHERE event_id = ?");
    $evStmt->execute([$eid]);
    $evData = $evStmt->fetch();

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ?");
    $cntStmt->execute([$eid]);
    $currentRegs = (int)$cntStmt->fetchColumn();

    if ($evData and $currentRegs >= (int)$evData['quota']) {
        setFlash('Kuota tim untuk turnamen ini sudah penuh.', 'err');
        header("Location: events.php?event_id={$eid}");
        exit;
    }

    $ins = $pdo->prepare("INSERT INTO event_registrations (event_id, user_id, team_name, members_text, status, payment_status) VALUES (?, ?, ?, ?, 'confirmed', 'unpaid')");
    $ins->execute([$eid, $_SESSION['user_id'], $teamName, $members]);
    $newRegId = $pdo->lastInsertId();

    $pay = $pdo->prepare("INSERT INTO payments (ref_type, ref_id, user_id, amount, method, va_number, status) VALUES ('event', ?, ?, ?, 'Virtual Account BCA', ?, 'unpaid')");
    $pay->execute([$newRegId, $_SESSION['user_id'], (int)($evData['fee'] ?? 500000), '880100856' . str_pad((string)$newRegId, 4, '0', STR_PAD_LEFT)]);

    setFlash("Tim '$teamName' berhasil didaftarkan ke " . ($evData['title'] ?? 'Turnamen') . "!");
    header("Location: events.php?event_id={$eid}");
    exit;
}

$events = $pdo->query("SELECT e.*, s.name AS sport_name FROM events e JOIN sports s ON e.sport_id = s.sport_id WHERE e.status = 'published' ORDER BY e.event_id ASC")->fetchAll();
$activeEvent = null;
if (!empty($events)) {
    foreach ($events as $ev) {
        if ($selectedEventId === 0 or (int)$ev['event_id'] === $selectedEventId) {
            $activeEvent = $ev;
            break;
        }
    }
    if (!$activeEvent) {
        $activeEvent = $events[0];
    }
}

$registrations = [];
$matches = [];
if ($activeEvent) {
    $rStmt = $pdo->prepare("SELECT * FROM event_registrations WHERE event_id = ? ORDER BY reg_id ASC");
    $rStmt->execute([$activeEvent['event_id']]);
    $registrations = $rStmt->fetchAll();

    $mStmt = $pdo->prepare("SELECT * FROM matches WHERE event_id = ? ORDER BY match_id ASC");
    $mStmt->execute([$activeEvent['event_id']]);
    $matches = $mStmt->fetchAll();
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Turnamen Basket Elite Pro Championship — SPORTSPACE</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <header class="navbar">
    <div class="navbar-inner">
      <a href="index.php" class="brand"><span class="brand-badge">SP</span><span>SPORTSPACE</span></a>
      <nav class="nav-links">
        <a href="index.php" class="nav-link">Beranda</a>
        <a href="venue_detail.php" class="nav-link">Gedung GOR</a>
        <a href="events.php" class="nav-link active">Turnamen</a>
        <a href="cari_lawan.php" class="nav-link">Cari Lawan</a>
        <?php if (isLoggedIn()): ?>
          <a href="<?= roleHome(currentRole()) ?>" class="nav-link">Workspace Saya</a>
        <?php endif; ?>
      </nav>
      <?php if (isLoggedIn()): ?>
        <div style="display:flex;gap:8px;align-items:center;">
          <a href="profil.php" class="btn btn-sm"><?= e($_SESSION['name']) ?></a>
          <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
      <?php else: ?>
        <a href="login.php" class="btn btn-primary btn-sm">Login</a>
      <?php endif; ?>
    </div>
  </header>

  <main class="container">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
      <div>
        <span class="eyebrow">Kompetisi Resmi Kota Malang</span>
        <h1 style="font-size:30px;margin-top:4px;">Turnamen Basket Unggul Sport Center</h1>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php foreach ($events as $ev): ?>
          <a href="events.php?event_id=<?= $ev['event_id'] ?>" class="btn btn-sm <?= ($activeEvent and $activeEvent['event_id'] == $ev['event_id']) ? 'btn-indigo' : '' ?>">
            <?= e($ev['title']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!$activeEvent): ?>
      <div class="empty-state"><h3>Belum Ada Turnamen Aktif</h3><p>Organizer belum mempublikasikan turnamen baru.</p></div>
    <?php else: ?>
      <div class="asym-grid">
        <div class="panel panel-accent-indigo">
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
            <span class="badge <?= sportBadgeClass($activeEvent['sport_name']) ?>"><?= e($activeEvent['sport_name']) ?></span>
            <span class="badge badge-accent">Format: <?= strtoupper(e($activeEvent['format'])) ?></span>
            <span class="badge badge-ok tabular">Kuota: <?= count($registrations) ?> / <?= (int)$activeEvent['quota'] ?> Tim</span>
          </div>

          <h2 style="font-size:26px;margin-bottom:6px;"><?= e($activeEvent['title']) ?></h2>
          <p style="color:var(--ink-soft);font-size:14px;margin:0 0 18px;"><?= e($activeEvent['description']) ?></p>

          <form method="POST" style="background:#EEF2FF;border:1px solid #C7D2FE;padding:16px;border-radius:var(--r-sm);margin-bottom:22px;">
            <div class="eyebrow" style="color:var(--indigo);margin-bottom:10px;">Form Pendaftaran Tim (Biaya: <?= rupiah($activeEvent['fee']) ?>)</div>
            <input type="hidden" name="action" value="register_team" />
            <input type="hidden" name="event_id" value="<?= $activeEvent['event_id'] ?>" />
            <div class="form-row">
              <div class="field" style="margin-bottom:8px;">
                <label>Nama Tim</label>
                <input type="text" name="team_name" class="input" required placeholder="Contoh: Samarinda Hoops" />
              </div>
              <div class="field" style="margin-bottom:8px;">
                <label>Daftar 12 Pemain (pisahkan koma)</label>
                <input type="text" name="members_text" class="input" required placeholder="Ferdinand Henry, Rafly Pratama, ..." />
              </div>
            </div>
            <button type="submit" class="btn btn-indigo btn-sm" style="margin-top:6px;">
              <?= isLoggedIn() ? 'Daftarkan Tim Sekarang' : 'Login untuk Daftar Tim' ?>
            </button>
          </form>

          <h3 style="font-size:18px;margin-bottom:12px;">Tim Terdaftar (<?= count($registrations) ?>)</h3>
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Nama Tim</th><th>Skuad Pemain (12 Orang)</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($registrations as $idx => $reg): ?>
                  <tr>
                    <td class="tabular"><strong><?= $idx + 1 ?></strong></td>
                    <td style="white-space:nowrap;"><strong><?= e($reg['team_name']) ?></strong></td>
                    <td style="font-size:12.5px;color:var(--ink-soft);line-height:1.45;"><?= e($reg['members_text']) ?></td>
                    <td><span class="badge badge-ok"><?= strtoupper(e($reg['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="panel panel-accent-orange">
          <span class="eyebrow" style="color:var(--orange);">Bagan &amp; Skor Pertandingan</span>
          <h2 style="font-size:22px;margin:4px 0 6px;">Jadwal Pertandingan</h2>
          <p style="font-size:12.5px;color:var(--ink-muted);margin:0 0 14px;">Sistem: <strong><?= e($activeEvent['format']) ?></strong></p>

          <div style="display:grid;gap:12px;">
            <?php foreach ($matches as $m): ?>
              <div style="padding:14px;border-radius:var(--r-sm);border:1px solid var(--border);background:#F8FAFC;border-left:4px solid <?= $m['status'] === 'completed' ? 'var(--emerald-bright)' : 'var(--orange-bright)' ?>;">
                <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--ink-muted);margin-bottom:6px;">
                  <strong><?= e($m['round_label']) ?></strong>
                  <span class="tabular"><?= e($m['match_date']) ?> · <?= fmtHour($m['start_hour']) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:14.5px;margin-bottom:4px;">
                  <strong><?= e($m['team_a']) ?></strong>
                  <strong class="tabular"><?= $m['status'] === 'completed' ? (int)$m['score_a'] : '-' ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:14.5px;">
                  <strong><?= e($m['team_b']) ?></strong>
                  <strong class="tabular"><?= $m['status'] === 'completed' ? (int)$m['score_b'] : '-' ?></strong>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>