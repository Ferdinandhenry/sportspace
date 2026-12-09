<?php
require_once 'config.php';

$venues = $pdo->query("SELECT * FROM venues WHERE is_active = 1 ORDER BY is_verified DESC, venue_id ASC")->fetchAll();
$venueId = (int)($_GET['venue_id'] ?? ($venues[0]['venue_id'] ?? 1));
$selectedDate = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
$filterSport  = trim($_GET['sport'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' and ($_POST['action'] ?? '') === 'book_facility') {
    requireLogin();
    $facId     = (int)$_POST['facility_id'];
    $bDate     = $_POST['booking_date'];
    $startHour = (int)$_POST['start_hour'];
    $endHour   = (int)$_POST['end_hour'];
    $purpose   = trim($_POST['purpose'] ?? 'Latihan / Main Rutin');

    if ($endHour <= $startHour) {
        setFlash('Jam selesai harus lebih besar dari jam mulai.', 'err');
        header("Location: venue_detail.php?venue_id={$venueId}&date={$bDate}");
        exit;
    }

    $chk = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE facility_id = ? AND booking_date = ? AND status NOT IN ('rejected','cancelled') AND ? < end_hour AND ? > start_hour");
    $chk->execute([$facId, $bDate, $startHour, $endHour]);
    if ($chk->fetchColumn() > 0) {
        setFlash('Gagal booking: jam tersebut sudah terisi atau sedang dipesan tim lain.', 'err');
        header("Location: venue_detail.php?venue_id={$venueId}&date={$bDate}");
        exit;
    }

    $facStmt = $pdo->prepare("SELECT f.*, v.booking_policy FROM facilities f JOIN venues v ON f.venue_id = v.venue_id WHERE f.facility_id = ?");
    $facStmt->execute([$facId]);
    $fac = $facStmt->fetch();

    $totalPrice = ($endHour - $startHour) * (int)$fac['hourly_rate'];
    $status     = ($fac['booking_policy'] === 'instant') ? 'approved' : 'pending';

    $ins = $pdo->prepare("INSERT INTO bookings (facility_id, user_id, booking_date, start_hour, end_hour, total_price, purpose, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $ins->execute([$facId, $_SESSION['user_id'], $bDate, $startHour, $endHour, $totalPrice, $purpose, $status]);
    $newBkId = $pdo->lastInsertId();

    $pay = $pdo->prepare("INSERT INTO payments (ref_type, ref_id, user_id, amount, status) VALUES ('booking', ?, ?, ?, 'unpaid')");
    $pay->execute([$newBkId, $_SESSION['user_id'], $totalPrice]);

    setFlash($status === 'approved' ? "Booking #$newBkId langsung disetujui! Silakan selesaikan pembayaran." : "Booking #$newBkId diajukan, menunggu konfirmasi Admin.");
    header("Location: invoice.php?booking_id={$newBkId}");
    exit;
}

$vStmt = $pdo->prepare("SELECT v.*, COALESCE(GROUP_CONCAT(DISTINCT s.name ORDER BY s.sport_id SEPARATOR ' · '), '-') AS sports_list
                        FROM venues v
                        LEFT JOIN facilities f ON v.venue_id = f.venue_id AND f.is_active = 1
                        LEFT JOIN sports s ON f.sport_id = s.sport_id
                        WHERE v.venue_id = ?
                        GROUP BY v.venue_id");
$vStmt->execute([$venueId]);
$venue = $vStmt->fetch();

$allFacilities = [];
$facilities = [];
$bookedSlots = [];
$bannerPhoto = !empty($venue['photo_url']) ? $venue['photo_url'] : 'gedung(unggul).jpg';

if ($venue) {
    $fStmt = $pdo->prepare("SELECT f.*, s.name AS sport_name FROM facilities f JOIN sports s ON f.sport_id = s.sport_id WHERE f.venue_id = ? AND f.is_active = 1 ORDER BY s.sport_id ASC, f.facility_id ASC");
    $fStmt->execute([$venue['venue_id']]);
    $allFacilities = $fStmt->fetchAll();

    if ($filterSport === '') {
        $facilities = $allFacilities;
    } else {
        $facilities = array_values(array_filter($allFacilities, fn($item) => $item['sport_name'] === $filterSport));
        if (!empty($facilities) and !empty($facilities[0]['photo_url'])) {
            $bannerPhoto = $facilities[0]['photo_url'];
        }
    }

    $bStmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_date = ? AND status NOT IN ('rejected','cancelled')");
    $bStmt->execute([$selectedDate]);
    $bookedSlots = $bStmt->fetchAll();
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Jadwal &amp; Booking Unggul Sport Center — SPORTSPACE</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <header class="navbar">
    <div class="navbar-inner">
      <a href="index.php" class="brand"><span class="brand-badge">SP</span><span>SPORTSPACE</span></a>
      <nav class="nav-links">
        <a href="index.php" class="nav-link">Beranda</a>
        <a href="venue_detail.php" class="nav-link active">Gedung GOR</a>
        <a href="events.php" class="nav-link">Turnamen</a>
        <a href="cari_lawan.php" class="nav-link">Cari Lawan</a>
        <?php if (isLoggedIn()): ?>
          <a href="<?= roleHome(currentRole()) ?>" class="nav-link">Workspace Saya</a>
        <?php endif; ?>
      </nav>
      <?php if (isLoggedIn()): ?>
        <div style="display:flex;gap:8px;align-items:center;">
          <a href="riwayat.php" class="btn btn-sm">Riwayat Booking</a>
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

    <?php if (!$venue): ?>
      <div class="empty-state"><h3>Belum Ada Gedung GOR Aktif</h3><p>Admin belum menambahkan data GOR di Kota Malang.</p></div>
    <?php else: ?>
      <div class="asym-grid">
        <div class="card">
          <img id="venueBannerImg" class="card-img" style="width:100%;height:auto;object-fit:contain;display:block;" src="<?= e($bannerPhoto) ?>" alt="<?= e($venue['name']) ?>" />
          <div style="padding:24px;">
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
              <span class="eyebrow"><?= e($venue['area']) ?>, Malang</span>
              <span class="badge badge-accent">Hall Utama Multi-Sport: <?= e($venue['sports_list']) ?></span>
              <span class="badge <?= $venue['booking_policy'] === 'instant' ? 'badge-ok' : 'badge-warn' ?>">
                <?= $venue['booking_policy'] === 'instant' ? 'Konfirmasi Instan' : 'Perlu Persetujuan Admin' ?>
              </span>
            </div>
            <h1 style="font-size:28px;margin-top:6px;"><?= e($venue['name']) ?></h1>
            <p style="color:var(--ink-soft);margin:6px 0 14px;"><?= e($venue['address']) ?></p>
            <p style="font-size:14px;margin-bottom:18px;"><?= e($venue['description']) ?></p>

            <form method="GET" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;background:#F8FAFC;padding:12px;border-radius:var(--r-sm);border:1px solid var(--border);margin-bottom:18px;">
              <input type="hidden" name="venue_id" value="<?= $venue['venue_id'] ?>" />
              <label style="font-weight:700;font-size:13px;">Tanggal:</label>
              <input type="date" name="date" value="<?= e($selectedDate) ?>" min="<?= date('Y-m-d') ?>" class="input" style="width:auto;" onchange="this.form.submit()" />
              <select name="sport" class="select" style="width:auto;" onchange="this.form.submit()">
                <option value="">Semua Cabang (Futsal, Voli, Badminton, Basket)</option>
                <?php foreach (['Futsal','Voli','Badminton','Basket'] as $sp): ?>
                  <option value="<?= $sp ?>" <?= $filterSport === $sp ? 'selected' : '' ?>><?= $sp ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-dark btn-sm">Tampilkan Slot</button>
            </form>

            <?php if (empty($facilities)): ?>
              <div class="empty-state">
                <h3>Tidak Ada Lapangan untuk Olahraga Ini</h3>
                <p>Pilih filter cabang olahraga lain yang tersedia di Hall Utama.</p>
                <a href="?venue_id=<?= $venue['venue_id'] ?>&date=<?= e($selectedDate) ?>" class="btn btn-sm">Tampilkan Semua Lapangan</a>
              </div>
            <?php else: ?>
              <?php foreach ($facilities as $f): ?>
                <div style="margin-bottom:22px;padding:16px;border:1px solid var(--border);border-radius:var(--r-sm);background:#F8FAFC;">
                  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <div>
                      <strong><?= e($f['name']) ?></strong>
                      <span class="badge <?= sportBadgeClass($f['sport_name']) ?>"><?= e($f['sport_name']) ?></span>
                      <div style="font-size:12px;color:var(--ink-muted);margin-top:2px;">Area: <?= e($f['hall_name']) ?></div>
                    </div>
                    <span class="tabular" style="font-weight:800;color:var(--emerald-ink);"><?= rupiah($f['hourly_rate']) ?>/jam</span>
                  </div>
                  <div class="slot-grid">
                    <?php for ($h = (int)$f['open_hour']; $h < (int)$f['close_hour']; $h++):
                      $statusSlot = 'free';
                      foreach ($bookedSlots as $bs) {
                          if ($bs['facility_id'] == $f['facility_id'] and $h >= (int)$bs['start_hour'] and $h < (int)$bs['end_hour']) {
                              $statusSlot = ($bs['status'] === 'pending') ? 'pending' : 'booked';
                              break;
                          }
                      }
                    ?>
                      <div class="slot-item slot-<?= $statusSlot ?> tabular">
                        <strong><?= fmtHour($h) ?></strong><br>
                        <span style="font-size:11px;"><?= $statusSlot === 'free' ? 'Kosong' : ($statusSlot === 'pending' ? 'Pending' : 'Terisi') ?></span>
                      </div>
                    <?php endfor; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <form method="POST" class="panel panel-accent-emerald">
          <span class="eyebrow">Reservasi Lapangan</span>
          <h2 style="font-size:22px;margin:4px 0 14px;">Form Booking Lapangan</h2>
          <input type="hidden" name="action" value="book_facility" />

          <div class="field">
            <label>Pilih Lapangan &amp; Cabang Olahraga</label>
            <select name="facility_id" id="facilitySelect" class="select" required onchange="gantiFotoLapangan(this)">
              <?php foreach ($allFacilities as $f): ?>
                <option value="<?= $f['facility_id'] ?>" data-photo="<?= e($f['photo_url']) ?>" <?= ($filterSport !== '' and $f['sport_name'] === $filterSport) ? 'selected' : '' ?>>
                  [<?= e($f['sport_name']) ?>] <?= e($f['name']) ?> — <?= rupiah($f['hourly_rate']) ?>/jam
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Tanggal Main</label>
            <input type="date" name="booking_date" value="<?= e($selectedDate) ?>" min="<?= date('Y-m-d') ?>" class="input" required />
          </div>
          <div class="form-row">
            <div class="field">
              <label>Jam Mulai</label>
              <select name="start_hour" class="select">
                <?php for ($h = 7; $h <= 21; $h++): ?>
                  <option value="<?= $h ?>" <?= $h === 16 ? 'selected' : '' ?>><?= fmtHour($h) ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="field">
              <label>Jam Selesai</label>
              <select name="end_hour" class="select">
                <?php for ($h = 8; $h <= 22; $h++): ?>
                  <option value="<?= $h ?>" <?= $h === 18 ? 'selected' : '' ?>><?= fmtHour($h) ?></option>
                <?php endfor; ?>
              </select>
            </div>
          </div>
          <div class="field">
            <label>Keperluan / Nama Tim</label>
            <input type="text" name="purpose" class="input" required placeholder="Contoh: Sparring Futsal Arema Muda" />
          </div>

          <button type="submit" class="btn btn-primary" style="width:100%;margin-top:6px;">
            <?= isLoggedIn() ? 'Konfirmasi & Buat Invoice' : 'Login untuk Booking' ?>
          </button>
        </form>
      </div>
    <?php endif; ?>
  </main>

  <script>
    function gantiFotoLapangan(el) {
      var opt = el.options[el.selectedIndex];
      var foto = opt ? opt.getAttribute('data-photo') : '';
      if (foto) {
        document.getElementById('venueBannerImg').src = foto;
      }
    }
  </script>
</body>
</html>
