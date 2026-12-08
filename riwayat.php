<?php
require_once 'config.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_booking') {
    $bid = (int)$_POST['booking_id'];
    $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE booking_id = ? AND user_id = ?")->execute([$bid, $userId]);
    setFlash("Booking #$bid berhasil dibatalkan.");
    header('Location: riwayat.php');
    exit;
}

$bookings = $pdo->prepare("SELECT b.*, f.name AS fac_name, s.name AS sport_name, v.name AS venue_name, p.status AS pay_status
                           FROM bookings b
                           JOIN facilities f ON b.facility_id = f.facility_id
                           JOIN sports s ON f.sport_id = s.sport_id
                           JOIN venues v ON f.venue_id = v.venue_id
                           LEFT JOIN payments p ON p.ref_type = 'booking' AND p.ref_id = b.booking_id
                           WHERE b.user_id = ?
                           ORDER BY b.booking_id DESC");
$bookings->execute([$userId]);
$bookings = $bookings->fetchAll();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Riwayat Booking — SPORTSPACE Malang</title>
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
        <a href="<?= roleHome(currentRole()) ?>" class="nav-link">Workspace Saya</a>
        <a href="riwayat.php" class="nav-link active">Riwayat &amp; Invoice</a>
      </nav>
      <a href="profil.php" class="btn btn-sm"><?= e($_SESSION['name']) ?></a>
    </div>
  </header>

  <main class="container">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="panel panel-accent-emerald">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <div>
          <span class="eyebrow">Arsip Transaksi Sewa Lapangan</span>
          <h1 style="font-size:26px;">Riwayat Booking &amp; Status Pembayaran</h1>
        </div>
        <a href="venue_detail.php" class="btn btn-primary btn-sm">+ Booking Baru</a>
      </div>

      <?php if (empty($bookings)): ?>
        <div class="empty-state"><h3>Belum Ada Riwayat Transaksi</h3><p>Anda belum memiliki catatan pemesanan lapangan di Kota Malang.</p></div>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>ID</th><th>Gedung &amp; Lapangan</th><th>Tanggal &amp; Jam</th><th>Total</th><th>Status</th><th>Pembayaran</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($bookings as $b): ?>
                <tr>
                  <td class="tabular"><strong>#<?= $b['booking_id'] ?></strong></td>
                  <td><strong><?= e($b['venue_name']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><span class="badge <?= sportBadgeClass($b['sport_name']) ?>"><?= e($b['sport_name']) ?></span> <?= e($b['fac_name']) ?></div></td>
                  <td class="tabular"><?= e($b['booking_date']) ?> (<?= fmtHour($b['start_hour']) ?>–<?= fmtHour($b['end_hour']) ?>)</td>
                  <td class="tabular"><strong><?= rupiah($b['total_price']) ?></strong></td>
                  <td><span class="badge <?= $b['status'] === 'approved' ? 'badge-ok' : ($b['status'] === 'pending' ? 'badge-warn' : 'badge-err') ?>"><?= strtoupper($b['status']) ?></span></td>
                  <td><span class="badge <?= ($b['pay_status'] ?? 'unpaid') === 'paid' ? 'badge-ok' : 'badge-warn' ?>"><?= strtoupper($b['pay_status'] ?? 'UNPAID') ?></span></td>
                  <td>
                    <div style="display:flex;gap:6px;">
                      <a href="invoice.php?booking_id=<?= $b['booking_id'] ?>" class="btn btn-xs btn-dark">Invoice</a>
                      <?php if (in_array($b['status'], ['pending','approved'], true)): ?>
                        <form method="POST" onsubmit="return confirm('Batalkan jadwal booking ini?');">
                          <input type="hidden" name="action" value="cancel_booking" />
                          <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>" />
                          <button type="submit" class="btn btn-xs btn-danger">Batal</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>