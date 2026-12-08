<?php
require_once 'config.php';
requireRole(['participant']);

if (($_SESSION['email'] ?? '') === 'user@sportspace.id' and ($_SESSION['name'] ?? '') !== 'Ferdinand Henry') {
    $_SESSION['name'] = 'Ferdinand Henry';
    $pdo->prepare("UPDATE users SET name = 'Ferdinand Henry' WHERE email = 'user@sportspace.id'")->execute();
}

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' and ($_POST['action'] ?? '') === 'create_team') {
    $tName   = trim($_POST['team_name'] ?? '');
    $tSport  = trim($_POST['sport_name'] ?? 'Basket');
    $members = trim($_POST['members_list'] ?? '');
    if ($tName !== '') {
        $stmt = $pdo->prepare("INSERT INTO teams (captain_id, name, sport_name, members_list) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $tName, $tSport, $members]);
        setFlash("Skuad tim '$tName' berhasil disimpan.");
    }
    header('Location: dashboard.php');
    exit;
}

$bkStmt = $pdo->prepare("SELECT b.*, f.name AS fac_name, s.name AS sport_name, v.name AS venue_name
                         FROM bookings b
                         JOIN facilities f ON b.facility_id = f.facility_id
                         JOIN sports s ON f.sport_id = s.sport_id
                         JOIN venues v ON f.venue_id = v.venue_id
                         WHERE b.user_id = ?
                         ORDER BY b.booking_id ASC");
$bkStmt->execute([$userId]);
$myBookings = $bkStmt->fetchAll();

$tmStmt = $pdo->prepare("SELECT * FROM teams WHERE captain_id = ? ORDER BY team_id DESC");
$tmStmt->execute([$userId]);
$myTeams = $tmStmt->fetchAll();

$regStmt = $pdo->prepare("SELECT r.*, e.title AS event_title, e.start_date, e.format, s.name AS sport_name
                          FROM event_registrations r
                          JOIN events e ON r.event_id = e.event_id
                          JOIN sports s ON e.sport_id = s.sport_id
                          WHERE r.user_id = ?
                          ORDER BY r.reg_id DESC");
$regStmt->execute([$userId]);
$myRegs = $regStmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Workspace Pemain — Ferdinand Henry | SPORTSPACE</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <header class="navbar">
    <div class="navbar-inner">
      <a href="index.php" class="brand"><span class="brand-badge">SP</span><span>SPORTSPACE</span></a>
      <nav class="nav-links">
        <a href="index.php" class="nav-link">Beranda</a>
        <a href="venue_detail.php" class="nav-link">Gedung GOR</a>
        <a href="events.php" class="nav-link">Turnamen</a>
        <a href="cari_lawan.php" class="nav-link">Cari Lawan</a>
        <a href="dashboard.php" class="nav-link active">Workspace Pemain</a>
        <a href="riwayat.php" class="nav-link">Riwayat &amp; Invoice</a>
      </nav>
      <div style="display:flex;gap:8px;align-items:center;">
        <span class="role-pill">PEMAIN</span>
        <a href="profil.php" class="btn btn-sm"><?= e($userName) ?></a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
      </div>
    </div>
  </header>

  <main class="container">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="panel-dark" style="background:linear-gradient(135deg,#064E3B 0%,#1E293B 65%,#78350F 130%);margin-bottom:22px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
      <div>
        <span class="eyebrow" style="color:#6EE7B7;">Ruang Kerja Pemain &amp; Kapten Tim</span>
        <h1 style="font-size:28px;color:#FFFFFF;margin-top:4px;">Halo, <?= e($userName) ?>! Siap main hari ini?</h1>
        <p style="margin:6px 0 0;color:#E2E8F0;font-size:14px;">Di halaman ini Anda dapat memesan lapangan, mencari lawan sparring, mengatur roster tim, dan mendaftar turnamen.</p>
      </div>
      <div style="display:flex;gap:8px;">
        <a href="venue_detail.php" class="btn btn-primary btn-sm">+ Booking Lapangan</a>
        <a href="cari_lawan.php" class="btn btn-orange btn-sm">Cari Lawan Sparring</a>
      </div>
    </div>

    <div class="grid-3" style="margin-bottom:22px;">
      <div class="kpi-card"><span class="eyebrow">Jadwal Sewa Lapangan</span><div class="kpi-value tabular"><?= count($myBookings) ?> Sesi</div></div>
      <div class="kpi-card kpi-orange"><span class="eyebrow" style="color:var(--orange);">Roster Tim Saya</span><div class="kpi-value tabular"><?= count($myTeams) ?> Tim</div></div>
      <div class="kpi-card kpi-indigo"><span class="eyebrow" style="color:var(--indigo);">Turnamen Diikuti</span><div class="kpi-value tabular"><?= count($myRegs) ?> Event</div></div>
    </div>

    <div class="asym-grid" style="margin-bottom:22px;">
      <section class="panel panel-accent-emerald">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <h2 style="font-size:20px;">Jadwal Sewa Lapangan Saya</h2>
          <a href="riwayat.php" class="btn btn-xs">Semua Riwayat →</a>
        </div>
        <?php if (empty($myBookings)): ?>
          <div class="empty-state">
            <h3>Belum Ada Jadwal Sewa</h3>
            <p>Mulai booking lapangan di Unggul Sport Center.</p>
            <a href="venue_detail.php" class="btn btn-primary btn-sm">Pilih Jadwal</a>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Gedung &amp; Lapangan</th><th>Jadwal</th><th>Status</th><th>Tagihan</th></tr></thead>
              <tbody>
                <?php foreach ($myBookings as $b): ?>
                  <tr>
                    <td>
                      <strong><?= e($b['venue_name']) ?></strong>
                      <div style="font-size:12.5px;color:var(--ink-soft);">
                        <span class="badge <?= sportBadgeClass($b['sport_name']) ?>"><?= e($b['sport_name']) ?></span>
                        <?= e($b['fac_name']) ?>
                      </div>
                    </td>
                    <td class="tabular"><?= e($b['booking_date']) ?><br>(<?= fmtHour($b['start_hour']) ?>–<?= fmtHour($b['end_hour']) ?>)</td>
                    <td><span class="badge <?= $b['status'] === 'approved' ? 'badge-ok' : ($b['status'] === 'pending' ? 'badge-warn' : 'badge-err') ?>"><?= strtoupper($b['status']) ?></span></td>
                    <td><a href="invoice.php?booking_id=<?= $b['booking_id'] ?>" class="btn btn-xs btn-dark">Invoice</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel panel-accent-orange">
        <span class="eyebrow" style="color:var(--orange);">Manajemen Skuad</span>
        <h2 style="font-size:20px;margin:4px 0 12px;">Tim Saya</h2>

        <?php foreach ($myTeams as $t): ?>
          <div style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:12px;padding:12px 14px;margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
              <strong style="font-size:16px;"><?= e($t['name']) ?></strong>
              <span class="badge <?= sportBadgeClass($t['sport_name']) ?>"><?= e($t['sport_name']) ?></span>
            </div>
            <div style="font-size:12.5px;color:var(--ink-soft);line-height:1.45;"><?= e($t['members_list']) ?></div>
          </div>
        <?php endforeach; ?>

        <form method="POST">
          <input type="hidden" name="action" value="create_team" />
          <div class="field"><label>Buat Tim Baru</label><input type="text" name="team_name" class="input" required placeholder="Nama Tim..." /></div>
          <div class="field">
            <label>Cabang Olahraga</label>
            <select name="sport_name" class="select">
              <option value="Basket">Basket</option>
              <option value="Futsal">Futsal</option>
              <option value="Voli">Voli</option>
              <option value="Badminton">Badminton</option>
            </select>
          </div>
          <div class="field"><label>Daftar Pemain</label><input type="text" name="members_list" class="input" required placeholder="Pemain 1, Pemain 2, Pemain 3" /></div>
          <button type="submit" class="btn btn-orange" style="width:100%;">Simpan Skuad Baru</button>
        </form>
      </section>
    </div>

    <section class="panel panel-accent-indigo">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <h2 style="font-size:20px;">Turnamen yang Diikuti Tim Saya</h2>
        <a href="events.php" class="btn btn-indigo btn-sm">Daftar Turnamen Lain →</a>
      </div>
      <?php if (empty($myRegs)): ?>
        <p style="color:var(--ink-muted);font-size:13.5px;">Tim Anda belum terdaftar pada turnamen mana pun.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Turnamen</th><th>Cabang &amp; Format</th><th>Nama Tim</th><th>Tanggal Mulai</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($myRegs as $r): ?>
                <tr>
                  <td><strong><?= e($r['event_title']) ?></strong></td>
                  <td><span class="badge <?= sportBadgeClass($r['sport_name']) ?>"><?= e($r['sport_name']) ?></span> <span class="badge badge-neutral"><?= e($r['format']) ?></span></td>
                  <td><strong><?= e($r['team_name']) ?></strong></td>
                  <td class="tabular"><?= e($r['start_date']) ?></td>
                  <td><span class="badge badge-ok"><?= strtoupper(e($r['status'])) ?> (<?= strtoupper(e($r['payment_status'])) ?>)</span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>