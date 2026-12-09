<?php
require_once 'config.php';

$user = null;
if (isset($_SESSION['user_id'])) {
    $user = [
        'user_id' => (int)$_SESSION['user_id'],
        'name' => $_SESSION['name'] ?? 'Ferdinand Henry',
        'role' => $_SESSION['role'] ?? 'participant',
    ];
}

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$regTable = in_array('event_registrations', $tables, true) ? 'event_registrations' : 'event_registration';
$regCols = $pdo->query("SHOW COLUMNS FROM $regTable")->fetchAll(PDO::FETCH_COLUMN);

$eventCols = $pdo->query("SHOW COLUMNS FROM events")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('category', $eventCols, true)) {
    $pdo->exec("ALTER TABLE events ADD COLUMN category VARCHAR(100) DEFAULT NULL AFTER sport_id");
}
if (!in_array('max_players', $eventCols, true)) {
    $pdo->exec("ALTER TABLE events ADD COLUMN max_players INT NOT NULL DEFAULT 12 AFTER quota");
}

function resolveMaxPlayers(array $ev): int {
    if (!empty($ev['max_players']) && (int)$ev['max_players'] > 0) {
        return (int)$ev['max_players'];
    }
    $s = strtolower(trim($ev['sport_name'] ?? ''));
    if ($s === 'badminton') return 4;
    if ($s === 'futsal') return 14;
    return 12;
}

function extractSquadText(array $rg): string {
    $knownCols = ['players_list', 'members_text', 'players', 'roster', 'team_members', 'squad'];
    foreach ($knownCols as $col) {
        if (array_key_exists($col, $rg) && trim((string)$rg[$col]) !== '') {
            return trim((string)$rg[$col]);
        }
    }

    $ignoreCols = [
        'reg_id', 'registration_id', 'id', 'event_id', 'user_id',
        'team_name', 'payment_status', 'status', 'created_at', 'updated_at'
    ];
    foreach ($rg as $col => $val) {
        if (in_array(strtolower((string)$col), $ignoreCols, true)) {
            continue;
        }
        $str = trim((string)$val);
        if ($str !== '' && !is_numeric($str)) {
            return $str;
        }
    }

    return '-';
}

$events = $pdo->query("
    SELECT e.*, s.name AS sport_name 
    FROM events e 
    JOIN sports s ON e.sport_id = s.sport_id 
    WHERE e.status = 'published' 
    ORDER BY e.event_id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$selectedEventId = isset($_GET['event_id']) ? (int)$_GET['event_id'] : (int)($events[0]['event_id'] ?? 0);
$activeEvent = null;
foreach ($events as $ev) {
    if ((int)$ev['event_id'] === $selectedEventId) {
        $activeEvent = $ev;
        break;
    }
}
if (!$activeEvent && count($events) > 0) {
    $activeEvent = $events[0];
    $selectedEventId = (int)$activeEvent['event_id'];
}

$maxPlayers = $activeEvent ? resolveMaxPlayers($activeEvent) : 12;
$alertMsg = '';
$alertType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register_team' && $activeEvent) {
    $teamName = trim($_POST['team_name'] ?? '');
    $rawPlayers = trim($_POST['players_list'] ?? '');
    $playersArr = array_values(array_filter(array_map('trim', explode(',', $rawPlayers)), fn($p) => $p !== ''));

    if ($teamName === '' || count($playersArr) === 0) {
        $alertType = 'error';
        $alertMsg = 'Nama tim dan daftar pemain wajib diisi.';
    } elseif (count($playersArr) > $maxPlayers) {
        $alertType = 'error';
        $alertMsg = "Pendaftaran ditolak: Cabang {$activeEvent['sport_name']} hanya mengizinkan maksimal $maxPlayers pemain per pendaftaran (kamu memasukkan " . count($playersArr) . " nama).";
    } else {
        $cleanPlayers = implode(', ', $playersArr);

        $insCols = ['event_id'];
        $insVals = [$selectedEventId];

        if (in_array('user_id', $regCols, true)) {
            $insCols[] = 'user_id';
            $insVals[] = $user['user_id'] ?? 1;
        }
        if (in_array('team_name', $regCols, true)) {
            $insCols[] = 'team_name';
            $insVals[] = $teamName;
        }

        foreach (['players_list', 'members_text', 'players', 'roster', 'team_members'] as $col) {
            if (in_array($col, $regCols, true)) {
                $insCols[] = $col;
                $insVals[] = $cleanPlayers;
            }
        }

        if (in_array('payment_status', $regCols, true)) {
            $insCols[] = 'payment_status';
            $insVals[] = 'paid';
        }
        if (in_array('status', $regCols, true)) {
            $insCols[] = 'status';
            $insVals[] = 'confirmed';
        }

        $placeholders = implode(', ', array_fill(0, count($insCols), '?'));
        $pdo->prepare("INSERT INTO $regTable (" . implode(', ', $insCols) . ") VALUES ($placeholders)")->execute($insVals);
        $alertType = 'success';
        $alertMsg = "Tim \"$teamName\" (" . count($playersArr) . "/$maxPlayers pemain) berhasil didaftarkan!";
    }
}

$registrations = [];
$matches = [];
if ($activeEvent) {
    $stmtReg = $pdo->prepare("SELECT * FROM $regTable WHERE event_id = ? ORDER BY 1 ASC");
    $stmtReg->execute([$selectedEventId]);
    $registrations = $stmtReg->fetchAll(PDO::FETCH_ASSOC);

    $stmtMatch = $pdo->prepare("SELECT * FROM matches WHERE event_id = ? ORDER BY match_id ASC");
    $stmtMatch->execute([$selectedEventId]);
    $matches = $stmtMatch->fetchAll(PDO::FETCH_ASSOC);
}

$roleLink = 'dashboard.php';
$roleLabel = 'Workspace Pemain';
if ($user) {
    if ($user['role'] === 'admin') { $roleLink = 'admin.php'; $roleLabel = 'Back-Office Admin'; }
    elseif ($user['role'] === 'organizer') { $roleLink = 'organizer.php'; $roleLabel = 'Panel Organizer'; }
}

$placeholderPlayers = $maxPlayers === 4
    ? 'Contoh: Kevin Sanjaya, Marcus Gideon'
    : 'Contoh: Ferdinand Henry, Rafly Pratama, ...';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Turnamen <?= htmlspecialchars($activeEvent['sport_name'] ?? 'Olahraga') ?> — SPORTSPACE</title>
    <style>
        body { margin: 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #F1F5F9; color: #0F172A; }
        .topbar { background: #0B192C; color: #fff; padding: 14px 32px; display: flex; align-items: center; justify-content: space-between; gap: 16px; position: sticky; top: 0; z-index: 50; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 18px; text-decoration: none; color: #fff; }
        .brand-badge { background: #10B981; color: #052E16; padding: 6px 9px; border-radius: 9px; font-weight: 900; font-size: 13px; }
        .nav-links { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .nav-links a { color: #E2E8F0; text-decoration: none; padding: 8px 15px; border-radius: 999px; font-size: 14px; font-weight: 600; }
        .nav-links a.active { background: #10B981; color: #052E16; font-weight: 700; }
        .wrap { max-width: 1220px; margin: 28px auto 54px; padding: 0 20px; }
        .page-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
        .event-tabs { display: flex; gap: 10px; flex-wrap: wrap; }
        .event-tab { padding: 10px 16px; border-radius: 12px; text-decoration: none; font-size: 13.5px; font-weight: 700; background: #fff; color: #0F172A; border: 1px solid #E2E8F0; }
        .event-tab.active { background: #4F46E5; color: #fff; border-color: #4F46E5; }
        .grid-2 { display: grid; grid-template-columns: 1.55fr 1fr; gap: 22px; align-items: start; }
        .card-left { background: #fff; border-radius: 20px; padding: 26px; border: 1px solid #E2E8F0; border-top: 4px solid #4F46E5; box-shadow: 0 8px 24px rgba(15,23,42,.05); }
        .card-right { background: #FFF7ED; border-radius: 20px; padding: 24px; border: 1px solid #FFEDD5; border-top: 4px solid #F97316; box-shadow: 0 8px 24px rgba(15,23,42,.05); }
        .pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; margin-right: 6px; margin-bottom: 6px; }
        .reg-box { background: #F5F3FF; border: 1px solid #E0E7FF; border-radius: 16px; padding: 18px; margin: 18px 0 22px; }
        .reg-grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 12px; margin-top: 10px; }
        .reg-grid input { width: 100%; box-sizing: border-box; padding: 10px 12px; border-radius: 10px; border: 1px solid #CBD5E1; font-size: 13.5px; }
        .btn-submit { background: #4F46E5; color: #fff; border: none; padding: 10px 18px; border-radius: 10px; font-weight: 700; font-size: 13.5px; cursor: pointer; margin-top: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 10px; }
        th { text-align: left; font-size: 11px; color: #64748B; text-transform: uppercase; padding: 10px; background: #F8FAFC; }
        td { padding: 11px 10px; border-bottom: 1px solid #F1F5F9; }
        .match-item { background: #fff; border-radius: 12px; padding: 12px 14px; margin-top: 10px; display: flex; justify-content: space-between; align-items: center; border: 1px solid #FED7AA; }
        .alert-success { background: #DCFCE7; color: #166534; padding: 12px 16px; border-radius: 12px; font-weight: 700; margin-bottom: 16px; font-size: 13.5px; }
        .alert-error { background: #FEE2E2; color: #991B1B; padding: 12px 16px; border-radius: 12px; font-weight: 700; margin-bottom: 16px; font-size: 13.5px; }
        @media (max-width: 960px) { .grid-2, .reg-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<header class="topbar">
    <a href="index.php" class="brand"><span class="brand-badge">SP</span><span>SPORTSPACE</span></a>
    <nav class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="venue_detail.php?venue_id=1">Gedung GOR</a>
        <a href="events.php" class="active">Turnamen</a>
        <a href="cari_lawan.php">Cari Lawan</a>
        <?php if ($user): ?>
            <a href="<?= htmlspecialchars($roleLink) ?>"><?= htmlspecialchars($roleLabel) ?></a>
        <?php endif; ?>
    </nav>
    <div>
        <?php if ($user): ?>
            <a href="logout.php" style="background:#DC2626;color:#fff;padding:7px 14px;border-radius:999px;font-size:13px;font-weight:700;text-decoration:none;">Logout</a>
        <?php else: ?>
            <a href="login.php" style="background:#fff;color:#0F172A;padding:7px 14px;border-radius:999px;font-size:13px;font-weight:700;text-decoration:none;">Login / Daftar</a>
        <?php endif; ?>
    </div>
</header>

<div class="wrap">
    <div class="page-head">
        <div>
            <div style="font-size:11px;font-weight:800;color:#059669;letter-spacing:.7px;text-transform:uppercase;">KOMPETISI RESMI KOTA MALANG</div>
            <h1 style="margin:4px 0 0;font-size:28px;font-weight:800;">
                Turnamen <?= htmlspecialchars($activeEvent['sport_name'] ?? 'Olahraga') ?> Unggul Sport Center
            </h1>
        </div>
        <div class="event-tabs">
            <?php foreach ($events as $ev): ?>
                <a href="events.php?event_id=<?= (int)$ev['event_id'] ?>" class="event-tab <?= (int)$ev['event_id'] === $selectedEventId ? 'active' : '' ?>">
                    <?= htmlspecialchars($ev['title']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($alertMsg !== ''): ?>
        <div class="<?= $alertType === 'error' ? 'alert-error' : 'alert-success' ?>"><?= htmlspecialchars($alertMsg) ?></div>
    <?php endif; ?>

    <?php if ($activeEvent): ?>
        <div class="grid-2">
            <div class="card-left">
                <div>
                    <span class="pill" style="background:#DBEAFE;color:#1E40AF;"><?= htmlspecialchars($activeEvent['sport_name']) ?></span>
                    <?php if (!empty($activeEvent['category'])): ?>
                        <span class="pill" style="background:#FEF3C7;color:#92400E;"><?= htmlspecialchars($activeEvent['category']) ?></span>
                    <?php endif; ?>
                    <span class="pill" style="background:#E0E7FF;color:#3730A3;">Format: <?= strtoupper(htmlspecialchars($activeEvent['format'])) ?></span>
                    <span class="pill" style="background:#DCFCE7;color:#166534;">Kuota: <?= count($registrations) ?> / <?= (int)$activeEvent['quota'] ?> Tim</span>
                    <span class="pill" style="background:#F1F5F9;color:#0F172A;">Maks. <?= $maxPlayers ?> Pemain</span>
                </div>

                <h2 style="margin:10px 0 6px;font-size:26px;font-weight:800;"><?= htmlspecialchars($activeEvent['title']) ?></h2>
                <p style="margin:0;color:#475569;font-size:14px;">
                    <?= htmlspecialchars($activeEvent['description'] ?? $activeEvent['prize_info'] ?? 'Kompetisi resmi di Unggul Sport Center Malang.') ?>
                </p>

                <div class="reg-box">
                    <div style="font-size:11px;font-weight:800;color:#4F46E5;text-transform:uppercase;">
                        FORM PENDAFTARAN TIM (BIAYA: RP <?= number_format((int)$activeEvent['fee'], 0, ',', '.') ?> • MAKS. <?= $maxPlayers ?> PEMAIN)
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="register_team">
                        <div class="reg-grid">
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;margin-bottom:5px;">Nama Tim / Pasangan</label>
                                <input type="text" name="team_name" placeholder="Contoh: Samarinda Hoops" required>
                            </div>
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;margin-bottom:5px;">
                                    Daftar Pemain — Maks. <?= $maxPlayers ?> Orang (pisahkan koma)
                                </label>
                                <input type="text" name="players_list" placeholder="<?= htmlspecialchars($placeholderPlayers) ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-submit">Daftarkan Tim Sekarang</button>
                    </form>
                </div>

                <h3 style="margin:0 0 8px;font-size:17px;font-weight:800;">Tim Terdaftar (<?= count($registrations) ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Tim</th>
                            <th>Skuad Pemain (Maks. <?= $maxPlayers ?> Orang)</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($registrations) === 0): ?>
                            <tr><td colspan="4" style="color:#64748B;text-align:center;">Belum ada tim yang mendaftar.</td></tr>
                        <?php else: ?>
                            <?php foreach ($registrations as $idx => $rg): ?>
                                <?php $squadText = extractSquadText($rg); ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><strong><?= htmlspecialchars($rg['team_name'] ?? 'Tim #' . ($idx + 1)) ?></strong></td>
                                    <td>
                                        <?php if ($squadText !== '-'): ?>
                                            <strong><?= htmlspecialchars($squadText) ?></strong>
                                        <?php else: ?>
                                            <span style="color:#64748B;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="pill" style="background:#DCFCE7;color:#166534;"><?= strtoupper(htmlspecialchars($rg['status'] ?? 'CONFIRMED')) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card-right">
                <div style="font-size:11px;font-weight:800;color:#EA580C;text-transform:uppercase;">BAGAN &amp; SKOR PERTANDINGAN</div>
                <h2 style="margin:6px 0 4px;font-size:22px;font-weight:800;">Jadwal Pertandingan</h2>
                <div style="font-size:13px;color:#64748B;margin-bottom:14px;">Sistem: <strong><?= htmlspecialchars($activeEvent['format']) ?></strong></div>

                <?php if (count($matches) === 0): ?>
                    <div style="background:#fff;padding:14px;border-radius:12px;font-size:13px;color:#64748B;">Jadwal pertandingan akan ditampilkan setelah bagan disusun.</div>
                <?php else: ?>
                    <?php foreach ($matches as $m): ?>
                        <div class="match-item">
                            <div>
                                <div style="font-size:11px;font-weight:700;color:#EA580C;"><?= htmlspecialchars($m['round_label'] ?? 'Babak Penyisihan') ?></div>
                                <strong><?= htmlspecialchars($m['team_a']) ?> vs <?= htmlspecialchars($m['team_b']) ?></strong>
                            </div>
                            <strong style="font-size:15px;">
                                <?= $m['status'] === 'completed' ? ((int)$m['score_a'] . ' - ' . (int)$m['score_b']) : sprintf('%02d:00', $m['start_hour'] ?? 10) ?>
                            </strong>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
