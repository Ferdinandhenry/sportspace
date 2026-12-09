<?php
require_once 'config.php';
requireRole(['admin']);

if (($_SESSION['email'] ?? '') === 'admin@sportspace.id' && ($_SESSION['name'] ?? '') !== 'Bryan Adams') {
    $_SESSION['name'] = 'Bryan Adams';
    $pdo->prepare("UPDATE users SET name = 'Bryan Adams' WHERE email = 'admin@sportspace.id'")->execute();
}

$adminId   = (int)$_SESSION['user_id'];
$adminName = $_SESSION['name'] ?? 'Bryan Adams';

function adminMaxPlayersBySportId(int $sportId): int {
    if ($sportId === 3) return 4;  // Badminton
    if ($sportId === 1) return 14; // Futsal
    return 12;                     // Voli & Basket
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'add_facility_admin') {
        $vid   = (int)$_POST['venue_id'];
        $spId  = (int)$_POST['sport_id'];
        $hall  = trim($_POST['hall_name'] ?: 'Hall Utama (Multi-Sport Arena)');
        $cname = trim($_POST['court_name']);
        $rate  = (int)$_POST['hourly_rate'];

        $photoMap = [
            1 => 'futsal(unggul).jpg',
            2 => 'voli(unggul).jpg',
            3 => 'badminton(unggul).jpg',
            4 => 'basket(unggul).jpeg',
        ];
        $photo = $photoMap[$spId] ?? 'basket(unggul).jpeg';

        $pdo->prepare("INSERT INTO facilities (venue_id, sport_id, hall_name, name, hourly_rate, photo_url) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$vid, $spId, $hall, $cname, $rate, $photo]);
        logAdminActivity($pdo, 'Venue', "Menambahkan lapangan '$cname' ($hall) ke Unggul Sport Center");
        setFlash("Lapangan baru '$cname' berhasil ditambahkan ke dalam ruangan $hall.");
    }

    if ($act === 'update_rate') {
        $fid  = (int)$_POST['facility_id'];
        $rate = (int)$_POST['hourly_rate'];
        $pdo->prepare("UPDATE facilities SET hourly_rate = ? WHERE facility_id = ?")->execute([$rate, $fid]);
        logAdminActivity($pdo, 'Venue', "Mengubah tarif lapangan #$fid menjadi " . rupiah($rate));
        setFlash("Tarif lapangan diperbarui.");
    }

    if ($act === 'override_booking') {
        $bid    = (int)$_POST['booking_id'];
        $status = $_POST['status'];
        $reason = trim($_POST['reason'] ?? 'Keputusan Admin Pengelola GOR');
        $pdo->prepare("UPDATE bookings SET status = ?, reject_reason = ? WHERE booking_id = ?")->execute([$status, $reason, $bid]);
        logAdminActivity($pdo, 'Booking', "Mengubah status booking #$bid -> $status");
        setFlash("Booking #$bid diubah menjadi " . strtoupper($status) . ".");
    }

    if ($act === 'create_event_admin') {
        $spId       = (int)$_POST['sport_id'];
        $category   = trim($_POST['category'] ?? '');
        $title      = trim($_POST['title']);
        $format     = $_POST['format'];
        $quota      = (int)$_POST['quota'];
        $maxPlayers = adminMaxPlayersBySportId($spId);
        $fee        = (int)$_POST['fee'];
        $startDate  = $_POST['start_date'];
        $endDate    = $_POST['end_date'];
        $desc       = trim($_POST['description'] ?? '');

        $pdo->prepare("INSERT INTO events (organizer_id, sport_id, category, title, format, quota, max_players, fee, start_date, end_date, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published')")
            ->execute([$adminId, $spId, $category, $title, $format, $quota, $maxPlayers, $fee, $startDate, $endDate, $desc]);
        logAdminActivity($pdo, 'Turnamen', "Membuat dan memublikasikan turnamen '$title' ($category)");
        setFlash("Turnamen '$title' ($category · maks. $maxPlayers pemain) berhasil dibuat dan dipublikasikan.");
    }

    if ($act === 'delete_event_admin') {
        $eid = (int)$_POST['event_id'];
        $pdo->prepare("DELETE FROM matches WHERE event_id = ?")->execute([$eid]);
        $pdo->prepare("DELETE FROM event_registrations WHERE event_id = ?")->execute([$eid]);
        $pdo->prepare("DELETE FROM events WHERE event_id = ?")->execute([$eid]);
        logAdminActivity($pdo, 'Turnamen', "Menghapus turnamen #$eid beserta data terkait");
        setFlash("Turnamen #$eid berhasil dihapus.");
    }

    if ($act === 'moderate_event') {
        $eid    = (int)$_POST['event_id'];
        $status = $_POST['status'];
        $pdo->prepare("UPDATE events SET status = ? WHERE event_id = ?")->execute([$status, $eid]);
        logAdminActivity($pdo, 'Turnamen', "Mengubah status turnamen #$eid -> $status");
        setFlash("Status turnamen #$eid diubah menjadi " . strtoupper($status) . ".");
    }

    if ($act === 'override_score') {
        $mid = (int)$_POST['match_id'];
        $sa  = (int)$_POST['score_a'];
        $sb  = (int)$_POST['score_b'];
        $pdo->prepare("UPDATE matches SET score_a = ?, score_b = ?, status = 'completed' WHERE match_id = ?")->execute([$sa, $sb, $mid]);
        logAdminActivity($pdo, 'Turnamen', "Mengoreksi skor pertandingan #$mid menjadi $sa : $sb");
        setFlash("Skor pertandingan #$mid dikoreksi.");
    }

    if ($act === 'update_payment') {
        $pid    = (int)$_POST['payment_id'];
        $status = $_POST['status'];
        $pdo->prepare("UPDATE payments SET status = ?, paid_at = CURRENT_TIMESTAMP WHERE payment_id = ?")->execute([$status, $pid]);
        logAdminActivity($pdo, 'Keuangan', "Mengubah status pembayaran #$pid -> $status");
        setFlash("Status pembayaran #$pid diubah menjadi " . strtoupper($status) . ".");
    }

    header('Location: admin.php?modul=' . urlencode($_GET['modul'] ?? 'ringkasan'));
    exit;
}

$modul = $_GET['modul'] ?? 'ringkasan';
if (!in_array($modul, ['ringkasan', 'venue', 'booking', 'turnamen', 'keuangan'], true)) {
    $modul = 'ringkasan';
}

$venues   = $pdo->query("SELECT * FROM venues ORDER BY venue_id ASC")->fetchAll();
$facs     = $pdo->query("SELECT f.*, v.name AS venue_name, s.name AS sport_name FROM facilities f JOIN venues v ON f.venue_id = v.venue_id JOIN sports s ON f.sport_id = s.sport_id ORDER BY s.sport_id ASC, f.facility_id ASC")->fetchAll();
$bookings = $pdo->query("SELECT b.*, f.name AS fac_name, s.name AS sport_name, v.name AS venue_name, u.name AS booker_name FROM bookings b JOIN facilities f ON b.facility_id = f.facility_id JOIN sports s ON f.sport_id = s.sport_id JOIN venues v ON f.venue_id = v.venue_id JOIN users u ON b.user_id = u.user_id ORDER BY b.booking_id DESC")->fetchAll();
$events   = $pdo->query("SELECT e.*, s.name AS sport_name, u.name AS org_name FROM events e JOIN sports s ON e.sport_id = s.sport_id LEFT JOIN users u ON e.organizer_id = u.user_id ORDER BY e.event_id DESC")->fetchAll();
$matches  = $pdo->query("SELECT * FROM matches ORDER BY match_id ASC")->fetchAll();
$payments = $pdo->query("SELECT p.*, u.name AS payer_name FROM payments p LEFT JOIN users u ON p.user_id = u.user_id ORDER BY p.payment_id DESC")->fetchAll();
$logs     = $pdo->query("SELECT l.*, u.name AS admin_name FROM admin_logs l LEFT JOIN users u ON l.admin_id = u.user_id ORDER BY l.log_id DESC LIMIT 10")->fetchAll();

$pendingBookings = array_filter($bookings, fn($b) => $b['status'] === 'pending');
$pendingEvents   = array_filter($events, fn($e) => $e['status'] === 'pending_review');
$totalPaid       = array_sum(array_map(fn($p) => $p['status'] === 'paid' ? (int)$p['amount'] : 0, $payments));
$flash           = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Command Center Administrator — <?= e($adminName) ?> | SPORTSPACE</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="admin-shell">
    <aside class="admin-sidebar">
      <div>
        <div class="admin-brand">
          <span class="admin-brand-mark">AD</span>
          <div>
            <div style="font-family:'Space Grotesk',sans-serif;font-weight:700;font-size:16px;color:#fff;">SPORTSPACE</div>
            <div style="font-size:10.5px;color:#60A5FA;font-weight:800;letter-spacing:0.06em;">ADMIN PENGELOLA GOR</div>
          </div>
        </div>

        <nav class="admin-menu">
          <div class="admin-menu-label">Pengawasan Utama</div>
          <a href="?modul=ringkasan" class="admin-link <?= $modul === 'ringkasan' ? 'active' : '' ?>">
            <span>1. Antrean Persetujuan</span>
            <span class="admin-count"><?= count($pendingBookings) + count($pendingEvents) ?></span>
          </a>

          <div class="admin-menu-label">Fasilitas &amp; Jadwal GOR</div>
          <a href="?modul=venue" class="admin-link <?= $modul === 'venue' ? 'active' : '' ?>">
            <span>2. Kelola Unggul Sport Center</span>
            <span class="admin-count"><?= count($facs) ?></span>
          </a>
          <a href="?modul=booking" class="admin-link <?= $modul === 'booking' ? 'active' : '' ?>">
            <span>3. ACC &amp; Jadwal Booking</span>
            <span class="admin-count"><?= count($bookings) ?></span>
          </a>

          <div class="admin-menu-label">Turnamen &amp; Kasir</div>
          <a href="?modul=turnamen" class="admin-link <?= $modul === 'turnamen' ? 'active' : '' ?>">
            <span>4. Kelola Turnamen</span>
            <span class="admin-count"><?= count($events) ?></span>
          </a>
          <a href="?modul=keuangan" class="admin-link <?= $modul === 'keuangan' ? 'active' : '' ?>">
            <span>5. Kasir &amp; Pembayaran</span>
            <span class="admin-count"><?= count($payments) ?></span>
          </a>
        </nav>
      </div>

      <div style="border-top:1px solid rgba(255,255,255,0.14);padding-top:14px;">
        <div style="font-size:12px;color:#CBD5E1;margin-bottom:8px;">Admin Pengelola GOR:<br><strong style="color:#fff;"><?= e($adminName) ?></strong></div>
        <a href="logout.php" class="btn btn-sm" style="width:100%;background:#DC2626;color:#fff;border:none;">Logout</a>
      </div>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <div>
          <span class="eyebrow" style="color:#60A5FA;">Pengelola Gedung &amp; Sistem · Unggul Sport Center Malang</span>
          <h1 style="font-size:21px;color:#FFFFFF;">Pusat Kendali Admin Unggul Sport Center</h1>
        </div>
        <div style="display:flex;gap:8px;">
          <a href="index.php" target="_blank" class="btn btn-sm">Buka Situs Publik ↗</a>
          <a href="?modul=venue" class="btn btn-primary btn-sm">+ Tambah Lapangan di Hall</a>
        </div>
      </header>

      <div class="admin-content">
        <?php if ($flash): ?>
          <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
        <?php endif; ?>

        <div class="grid-4" style="margin-bottom:22px;">
          <div class="kpi-card"><span class="eyebrow">Lapangan Unggul SC</span><div class="kpi-value tabular"><?= count($facs) ?> Unit Court</div></div>
          <div class="kpi-card kpi-sky"><span class="eyebrow" style="color:var(--sky);">Total Reservasi</span><div class="kpi-value tabular"><?= count($bookings) ?> Jadwal</div></div>
          <div class="kpi-card kpi-orange"><span class="eyebrow" style="color:var(--orange);">Antrean ACC</span><div class="kpi-value tabular"><?= count($pendingBookings) + count($pendingEvents) ?> Item</div></div>
          <div class="kpi-card kpi-indigo"><span class="eyebrow" style="color:var(--indigo);">Transaksi Lunas</span><div class="kpi-value tabular"><?= rupiah($totalPaid) ?></div></div>
        </div>

        <?php if ($modul === 'ringkasan'): ?>
          <div class="asym-grid">
            <div class="panel">
              <h2 style="font-size:19px;margin-bottom:6px;">Antrean Persetujuan Booking &amp; Turnamen</h2>
              <p style="font-size:13px;color:var(--ink-muted);margin:0 0 16px;">Admin menyetujui pemesanan lapangan masuk serta meninjau publikasi turnamen di Unggul Sport Center.</p>

              <?php if (empty($pendingBookings) && empty($pendingEvents)): ?>
                <div class="empty-state">
                  <h3>Semua Antrean Bersih</h3>
                  <p>Tidak ada pengajuan tertunda. Gunakan menu sidebar kiri untuk mengatur lapangan, tarif, atau kasir.</p>
                </div>
              <?php else: ?>
                <?php foreach ($pendingEvents as $pe): ?>
                  <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--border);gap:10px;flex-wrap:wrap;">
                    <div><span class="badge badge-accent">Tinjau Turnamen</span> <strong><?= e($pe['title']) ?></strong><div style="font-size:12px;color:var(--ink-muted);">Organizer: <?= e($pe['org_name']) ?></div></div>
                    <form method="POST" style="display:flex;gap:6px;">
                      <input type="hidden" name="action" value="moderate_event" />
                      <input type="hidden" name="event_id" value="<?= $pe['event_id'] ?>" />
                      <button type="submit" name="status" value="published" class="btn btn-primary btn-sm">Publish</button>
                      <button type="submit" name="status" value="suspended" class="btn btn-danger btn-sm">Tolak</button>
                    </form>
                  </div>
                <?php endforeach; ?>

                <?php foreach ($pendingBookings as $b): ?>
                  <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--border);gap:10px;flex-wrap:wrap;">
                    <div><span class="badge badge-warn">Booking #<?= $b['booking_id'] ?></span> <strong><?= e($b['venue_name']) ?> — [<?= e($b['sport_name']) ?>] <?= e($b['fac_name']) ?></strong><div style="font-size:12px;color:var(--ink-muted);">Pemesan: <?= e($b['booker_name']) ?> · <?= e($b['booking_date']) ?> · <?= rupiah($b['total_price']) ?></div></div>
                    <form method="POST" style="display:flex;gap:6px;">
                      <input type="hidden" name="action" value="override_booking" />
                      <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>" />
                      <button type="submit" name="status" value="approved" class="btn btn-primary btn-sm">Setujui</button>
                      <button type="submit" name="status" value="rejected" class="btn btn-danger btn-sm">Tolak</button>
                    </form>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <div class="panel-dark" style="background:linear-gradient(145deg,#090D16 0%,#1E3A8A 100%);">
              <span class="eyebrow" style="color:#93C5FD;">Log Audit Administrator</span>
              <h2 style="font-size:19px;margin:4px 0 12px;color:#FFFFFF;">Jejak Tindakan Pengelolaan</h2>
              <?php foreach ($logs as $lg): ?>
                <div style="padding:9px 0;border-bottom:1px solid rgba(255,255,255,0.14);font-size:12.5px;">
                  <span class="badge badge-accent"><?= e($lg['module']) ?></span>
                  <div style="margin-top:4px;color:#F8FAFC;"><?= e($lg['action']) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

        <?php elseif ($modul === 'venue'): ?>
          <div class="asym-grid">
            <div class="panel">
              <h2 style="font-size:19px;margin-bottom:14px;">Daftar Lapangan &amp; Kontrol Tarif — Unggul Sport Center</h2>
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Ruangan / Area</th><th>Unit Lapangan &amp; Cabang</th><th>Tarif / Jam (Rp)</th></tr></thead>
                  <tbody>
                    <?php foreach ($facs as $f): ?>
                      <tr>
                        <td><strong><?= e($f['hall_name']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><?= e($f['venue_name']) ?></div></td>
                        <td><strong><?= e($f['name']) ?></strong> <span class="badge <?= sportBadgeClass($f['sport_name']) ?>"><?= e($f['sport_name']) ?></span></td>
                        <td>
                          <form method="POST" style="display:flex;gap:6px;">
                            <input type="hidden" name="action" value="update_rate" />
                            <input type="hidden" name="facility_id" value="<?= $f['facility_id'] ?>" />
                            <input type="number" name="hourly_rate" value="<?= (int)$f['hourly_rate'] ?>" step="5000" class="input tabular" style="width:120px;padding:5px 8px;" />
                            <button type="submit" class="btn btn-xs btn-dark">Update</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <form method="POST" class="panel">
              <span class="eyebrow">1 Ruangan Multi-Lapangan</span>
              <h3 style="font-size:18px;margin:4px 0 12px;">Tambah Lapangan ke Unggul Sport Center</h3>
              <input type="hidden" name="action" value="add_facility_admin" />
              <input type="hidden" name="venue_id" value="<?= $venues[0]['venue_id'] ?? 1 ?>" />
              <div class="field">
                <label>Nama Ruangan / Area Bersama</label>
                <input type="text" name="hall_name" class="input" value="Hall Utama (Multi-Sport Arena)" required />
              </div>
              <div class="form-row">
                <div class="field">
                  <label>Cabang Olahraga</label>
                  <select name="sport_id" class="select">
                    <option value="1">Futsal</option>
                    <option value="2">Voli</option>
                    <option value="3">Badminton</option>
                    <option value="4">Basket</option>
                  </select>
                </div>
                <div class="field"><label>Tarif / Jam (Rp)</label><input type="number" name="hourly_rate" class="input" value="150000" step="5000" required /></div>
              </div>
              <div class="field"><label>Nama Unit Lapangan</label><input type="text" name="court_name" class="input" required placeholder="Contoh: Court Badminton 3 (Karpet)" /></div>
              <button type="submit" class="btn btn-primary" style="width:100%;">+ Tambahkan Lapangan</button>
            </form>
          </div>

        <?php elseif ($modul === 'booking'): ?>
          <div class="panel">
            <h2 style="font-size:19px;margin-bottom:14px;">Kelola &amp; ACC Seluruh Transaksi Booking</h2>
            <div class="table-wrap">
              <table>
                <thead><tr><th>ID</th><th>Penyewa &amp; Lapangan</th><th>Jadwal</th><th>Total</th><th>Status</th><th>Tindakan Admin</th></tr></thead>
                <tbody>
                  <?php foreach ($bookings as $b): ?>
                    <tr>
                      <td class="tabular"><strong>#<?= $b['booking_id'] ?></strong></td>
                      <td><strong><?= e($b['booker_name']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><?= e($b['venue_name']) ?> — [<?= e($b['sport_name']) ?>] <?= e($b['fac_name']) ?></div></td>
                      <td class="tabular"><?= e($b['booking_date']) ?> (<?= fmtHour($b['start_hour']) ?>–<?= fmtHour($b['end_hour']) ?>)</td>
                      <td class="tabular"><?= rupiah($b['total_price']) ?></td>
                      <td><span class="badge <?= $b['status'] === 'approved' ? 'badge-ok' : ($b['status'] === 'pending' ? 'badge-warn' : 'badge-err') ?>"><?= strtoupper($b['status']) ?></span></td>
                      <td>
                        <form method="POST" style="display:flex;gap:5px;flex-wrap:wrap;">
                          <input type="hidden" name="action" value="override_booking" />
                          <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>" />
                          <input type="text" name="reason" placeholder="Catatan..." class="input" style="width:120px;padding:4px 8px;" />
                          <button type="submit" name="status" value="approved" class="btn btn-xs btn-primary">Approve</button>
                          <button type="submit" name="status" value="rejected" class="btn btn-xs btn-danger">Reject</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

        <?php elseif ($modul === 'turnamen'): ?>
          <div class="panel" style="margin-bottom:22px;">
            <span class="eyebrow" style="color:var(--indigo);">Kompetisi Resmi GOR</span>
            <h2 style="font-size:19px;margin:4px 0 14px;">Buat Turnamen Baru (Admin)</h2>
            <form method="POST">
              <input type="hidden" name="action" value="create_event_admin" />
              <div class="form-row">
                <div class="field"><label>Judul Turnamen</label><input type="text" name="title" class="input" required placeholder="Contoh: Malang Badminton Open 2026" /></div>
                <div class="field">
                  <label>Cabang Olahraga</label>
                  <select name="sport_id" id="adminSportSelect" onchange="syncAdminCategory()" class="select">
                    <option value="3">Badminton</option>
                    <option value="1">Futsal</option>
                    <option value="2">Voli</option>
                    <option value="4">Basket</option>
                  </select>
                </div>
                <div class="field">
                  <label>Format</label>
                  <select name="format" class="select">
                    <option value="Knockout">Sistem Gugur</option>
                    <option value="Half Round Robin + Playoff">Half Round Robin + Playoff</option>
                    <option value="Round Robin">Round Robin</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="field">
                  <label>Kategori Pertandingan</label>
                  <select name="category" id="adminCategorySelect" class="select" required></select>
                </div>
                <div class="field">
                  <label>Maks. Pemain / Tim</label>
                  <input type="text" id="adminMaxPlayersInfo" class="input tabular" readonly />
                </div>
                <div class="field"><label>Kuota Tim</label><input type="number" name="quota" class="input" value="8" min="2" required /></div>
              </div>
              <div class="form-row">
                <div class="field"><label>Biaya Pendaftaran (Rp)</label><input type="number" name="fee" class="input" value="300000" step="10000" required /></div>
                <div class="field"><label>Tanggal Mulai</label><input type="date" name="start_date" class="input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required /></div>
                <div class="field"><label>Tanggal Selesai</label><input type="date" name="end_date" class="input" value="<?= date('Y-m-d', strtotime('+6 days')) ?>" required /></div>
              </div>
              <div class="field"><label>Ketentuan &amp; Hadiah</label><textarea name="description" rows="2" class="textarea" placeholder="Sistem pertandingan dan rincian hadiah"></textarea></div>
              <button type="submit" class="btn btn-primary">+ Buat &amp; Publikasikan Turnamen</button>
            </form>
          </div>

          <div class="panel">
            <h2 style="font-size:19px;margin-bottom:14px;">Kelola Turnamen &amp; Koreksi Skor Pertandingan</h2>
            <div class="table-wrap" style="margin-bottom:22px;">
              <table>
                <thead><tr><th>Turnamen</th><th>Cabang &amp; Kategori</th><th>Organizer</th><th>Status</th><th>Tindakan</th></tr></thead>
                <tbody>
                  <?php foreach ($events as $ev): ?>
                    <tr>
                      <td>
                        <strong><?= e($ev['title']) ?></strong>
                        <div style="font-size:12px;color:var(--ink-muted);">Mulai <?= e($ev['start_date']) ?> · Kuota <?= (int)$ev['quota'] ?> · Maks. <?= (int)($ev['max_players'] ?? 12) ?> Pemain</div>
                      </td>
                      <td>
                        <span class="badge <?= sportBadgeClass($ev['sport_name']) ?>"><?= e($ev['sport_name']) ?></span>
                        <?php if (!empty($ev['category'])): ?>
                          <div style="font-size:11.5px;color:var(--ink-muted);margin-top:3px;"><?= e($ev['category']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td><?= e($ev['org_name'] ?? $adminName) ?></td>
                      <td><span class="badge <?= $ev['status'] === 'published' ? 'badge-ok' : 'badge-warn' ?>"><?= strtoupper($ev['status']) ?></span></td>
                      <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                          <form method="POST" style="display:flex;gap:6px;">
                            <input type="hidden" name="action" value="moderate_event" />
                            <input type="hidden" name="event_id" value="<?= $ev['event_id'] ?>" />
                            <button type="submit" name="status" value="published" class="btn btn-xs btn-primary">Publish</button>
                            <button type="submit" name="status" value="suspended" class="btn btn-xs btn-dark">Suspend</button>
                          </form>
                          <form method="POST" onsubmit="return confirm('Yakin ingin menghapus turnamen ini beserta data pesertanya?');">
                            <input type="hidden" name="action" value="delete_event_admin" />
                            <input type="hidden" name="event_id" value="<?= $ev['event_id'] ?>" />
                            <button type="submit" class="btn btn-xs btn-danger">Hapus</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <h3 style="font-size:17px;margin-bottom:10px;">Koreksi Skor Pertandingan</h3>
            <div class="grid-3">
              <?php foreach ($matches as $m): ?>
                <form method="POST" class="kpi-card kpi-indigo">
                  <input type="hidden" name="action" value="override_score" />
                  <input type="hidden" name="match_id" value="<?= $m['match_id'] ?>" />
                  <div class="eyebrow" style="color:var(--indigo);"><?= e($m['round_label']) ?></div>
                  <div style="font-weight:700;margin:6px 0;"><?= e($m['team_a']) ?> vs <?= e($m['team_b']) ?></div>
                  <div style="display:flex;gap:6px;align-items:center;">
                    <input type="number" name="score_a" value="<?= (int)$m['score_a'] ?>" class="input tabular" style="width:65px;" />
                    <span>:</span>
                    <input type="number" name="score_b" value="<?= (int)$m['score_b'] ?>" class="input tabular" style="width:65px;" />
                    <button type="submit" class="btn btn-xs btn-dark">Koreksi</button>
                  </div>
                </form>
              <?php endforeach; ?>
            </div>
          </div>

          <script>
            const ADMIN_RULES = {
              '1': { max: '14 Pemain', cats: ["Putra (Men's Futsal)", "Putri (Women's Futsal)"] },
              '2': { max: '12 Pemain', cats: ["Putra (Men's Volleyball)", "Putri (Women's Volleyball)"] },
              '3': { max: '4 Pemain',  cats: ["Tunggal Putra (Men's Singles) — MS", "Tunggal Putri (Women's Singles) — WS", "Ganda Putra (Men's Doubles) — MD", "Ganda Putri (Women's Doubles) — WD", "Ganda Campuran (Mixed Doubles) — XD"] },
              '4': { max: '12 Pemain', cats: ["Putra (Men's Basketball)", "Putri (Women's Basketball)"] }
            };

            function syncAdminCategory() {
              const spId = document.getElementById('adminSportSelect').value;
              const catSelect = document.getElementById('adminCategorySelect');
              const maxInfo = document.getElementById('adminMaxPlayersInfo');
              const rule = ADMIN_RULES[spId] || ADMIN_RULES['3'];

              maxInfo.value = rule.max;
              catSelect.innerHTML = '';
              rule.cats.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c;
                opt.textContent = c;
                catSelect.appendChild(opt);
              });
            }
            document.addEventListener('DOMContentLoaded', syncAdminCategory);
          </script>

        <?php elseif ($modul === 'keuangan'): ?>
          <div class="panel">
            <h2 style="font-size:19px;margin-bottom:14px;">Verifikasi Pembayaran &amp; Refund</h2>
            <div class="table-wrap">
              <table>
                <thead><tr><th>ID</th><th>Pembayar</th><th>Referensi</th><th>Nominal</th><th>Status</th><th>Aksi Kasir</th></tr></thead>
                <tbody>
                  <?php foreach ($payments as $p): ?>
                    <tr>
                      <td class="tabular"><strong>#<?= $p['payment_id'] ?></strong></td>
                      <td><?= e($p['payer_name'] ?? 'Pengguna') ?></td>
                      <td><?= strtoupper(e($p['ref_type'])) ?> #<?= $p['ref_id'] ?></td>
                      <td class="tabular"><strong><?= rupiah($p['amount']) ?></strong></td>
                      <td><span class="badge <?= $p['status'] === 'paid' ? 'badge-ok' : ($p['status'] === 'unpaid' ? 'badge-warn' : 'badge-err') ?>"><?= strtoupper($p['status']) ?></span></td>
                      <td>
                        <form method="POST" style="display:flex;gap:6px;">
                          <input type="hidden" name="action" value="update_payment" />
                          <input type="hidden" name="payment_id" value="<?= $p['payment_id'] ?>" />
                          <button type="submit" name="status" value="paid" class="btn btn-xs btn-primary">Tandai Lunas</button>
                          <button type="submit" name="status" value="refund" class="btn btn-xs btn-danger">Refund</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
