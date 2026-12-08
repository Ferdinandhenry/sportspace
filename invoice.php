<?php
require_once 'config.php';
requireLogin();

$bookingId = (int)($_GET['booking_id'] ?? 0);

$stmt = $pdo->prepare("SELECT b.*, f.name AS fac_name, s.name AS sport_name, v.name AS venue_name, v.address, u.name AS user_name, u.email AS user_email
                       FROM bookings b
                       JOIN facilities f ON b.facility_id = f.facility_id
                       JOIN sports s ON f.sport_id = s.sport_id
                       JOIN venues v ON f.venue_id = v.venue_id
                       JOIN users u ON b.user_id = u.user_id
                       WHERE b.booking_id = ? LIMIT 1");
$stmt->execute([$bookingId]);
$bk = $stmt->fetch();

if (!$bk) {
    setFlash('Data invoice booking tidak ditemukan.', 'err');
    header('Location: dashboard.php');
    exit;
}

$pStmt = $pdo->prepare("SELECT * FROM payments WHERE ref_type = 'booking' AND ref_id = ? LIMIT 1");
$pStmt->execute([$bookingId]);
$pay = $pStmt->fetch();

if (!$pay) {
    $defaultVa = '880100856' . str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT);
    $pdo->prepare("INSERT INTO payments (ref_type, ref_id, user_id, amount, method, va_number, status) VALUES ('booking', ?, ?, ?, 'Virtual Account BCA', ?, 'unpaid')")
        ->execute([$bookingId, $bk['user_id'], $bk['total_price'], $defaultVa]);
    $pStmt->execute([$bookingId]);
    $pay = $pStmt->fetch();
}

$bankPrefixes = [
    'Virtual Account BCA'     => '88010',
    'Virtual Account Mandiri' => '89508',
    'Virtual Account BRI'     => '26215',
    'Virtual Account BNI'     => '82770',
    'QRIS (E-Wallet & M-Banking)' => '93600',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' and ($_POST['action'] ?? '') === 'confirm_pay') {
    $chosenMethod = trim($_POST['payment_method'] ?? 'Virtual Account BCA');
    $prefix = $bankPrefixes[$chosenMethod] ?? '88010';
    $generatedVa = $prefix . '0856' . str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT);

    $pdo->prepare("UPDATE payments SET status = 'paid', method = ?, va_number = ?, paid_at = CURRENT_TIMESTAMP WHERE payment_id = ?")
        ->execute([$chosenMethod, $generatedVa, $pay['payment_id']]);

    if ($bk['status'] === 'pending') {
        $pdo->prepare("UPDATE bookings SET status = 'approved' WHERE booking_id = ?")->execute([$bookingId]);
    }

    setFlash('Pembayaran berhasil dikonfirmasi lunas!');
    header("Location: invoice.php?booking_id={$bookingId}");
    exit;
}

$isPaid = ($pay['status'] === 'paid');
$currentMethod = $pay['method'] ?: 'Virtual Account BCA';
$currentVa = $pay['va_number'] ?: ('880100856' . str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT));
$invCode = 'INV-' . str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Invoice #<?= e($invCode) ?> — SPORTSPACE</title>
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
        <a href="<?= roleHome(currentRole()) ?>" class="nav-link">Workspace Saya</a>
      </nav>
      <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
  </header>

  <main class="container" style="max-width:820px;">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="panel panel-accent-emerald">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;padding-bottom:16px;border-bottom:1px solid var(--border);">
        <div>
          <span class="eyebrow">Bukti Reservasi &amp; Tagihan</span>
          <h1 style="font-size:30px;margin:4px 0;">INVOICE #<?= e($invCode) ?></h1>
          <div style="font-size:13.5px;color:var(--ink-soft);">Penyewa: <strong><?= e($bk['user_name']) ?></strong> (<?= e($bk['user_email']) ?>)</div>
        </div>
        <div style="text-align:right;">
          <span class="badge <?= $isPaid ? 'badge-ok' : 'badge-warn' ?>" style="font-size:13px;padding:6px 14px;">
            <?= $isPaid ? 'LUNAS (PAID)' : 'MENUNGGU PEMBAYARAN' ?>
          </span>
          <div style="font-size:12.5px;color:var(--ink-soft);margin-top:6px;">Status Jadwal: <strong><?= strtoupper(e($bk['status'])) ?></strong></div>
        </div>
      </div>

      <div class="table-wrap" style="margin:18px 0;">
        <table>
          <thead><tr><th>Deskripsi Lapangan</th><th>Jadwal Main</th><th>Durasi</th><th>Total</th></tr></thead>
          <tbody>
            <tr>
              <td>
                <strong><?= e($bk['venue_name']) ?></strong>
                <div style="font-size:12.5px;color:var(--ink-soft);">[<?= e($bk['sport_name']) ?>] <?= e($bk['fac_name']) ?> · <?= e($bk['address']) ?></div>
              </td>
              <td class="tabular"><?= e($bk['booking_date']) ?><br><?= fmtHour($bk['start_hour']) ?> – <?= fmtHour($bk['end_hour']) ?> WIB</td>
              <td class="tabular"><?= (int)$bk['end_hour'] - (int)$bk['start_hour'] ?> Jam</td>
              <td class="tabular"><strong style="font-size:18px;color:var(--emerald-ink);"><?= rupiah($bk['total_price']) ?></strong></td>
            </tr>
          </tbody>
        </table>
      </div>

      <?php if (!$isPaid): ?>
        <form method="POST" style="background:#F8FAFC;border:1px solid var(--border);border-radius:var(--r-md);padding:20px;">
          <input type="hidden" name="action" value="confirm_pay" />
          <span class="eyebrow">Pilih Metode Pembayaran</span>
          <h3 style="font-size:19px;margin:4px 0 14px;">Virtual Account Bank &amp; Kode QR (QRIS)</h3>

          <div class="field">
            <label>Pilih Bank Tujuan Transfer</label>
            <select name="payment_method" id="bankSelect" class="select" onchange="updateVaNumber()">
              <option value="Virtual Account BCA" data-prefix="88010">BCA Virtual Account (VA BCA)</option>
              <option value="Virtual Account Mandiri" data-prefix="89508">Mandiri Virtual Account (VA Mandiri)</option>
              <option value="Virtual Account BRI" data-prefix="26215">BRI Virtual Account (VA BRI)</option>
              <option value="Virtual Account BNI" data-prefix="82770">BNI Virtual Account (VA BNI)</option>
              <option value="QRIS (E-Wallet & M-Banking)" data-prefix="93600">QRIS Instan (GoPay / OVO / DANA / M-Banking)</option>
            </select>
          </div>

          <div class="grid-2" style="margin:14px 0;">
            <div style="background:#FFFFFF;border:1px solid var(--border-strong);border-radius:12px;padding:16px;">
              <div style="font-size:11.5px;font-weight:800;color:var(--ink-muted);text-transform:uppercase;">Nomor Virtual Account</div>
              <div id="bankLabel" style="font-size:13px;font-weight:700;color:var(--emerald-ink);margin-top:4px;">Virtual Account BCA</div>
              <div id="vaDisplay" class="tabular" style="font-family:'Space Grotesk',sans-serif;font-size:24px;font-weight:800;color:var(--ink);letter-spacing:1px;margin:8px 0;">
                88010 0856 <?= str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT) ?>
              </div>
              <div style="font-size:12px;color:var(--ink-muted);">a.n. <strong>SPORTSPACE UNGGUL SC</strong></div>
            </div>

            <div style="background:#FFFFFF;border:1px solid var(--border-strong);border-radius:12px;padding:16px;display:flex;align-items:center;gap:14px;">
              <svg width="96" height="96" viewBox="0 0 21 21" shape-rendering="crispEdges" style="border:4px solid #0F172A;border-radius:8px;flex-shrink:0;background:#fff;">
                <path fill="#0F172A" d="M0,0h7v7h-7z M1,1v5h5v-5z M2,2h3v3h-3z M14,0h7v7h-7z M15,1v5h5v-5z M16,2h3v3h-3z M0,14h7v7h-7z M1,15v5h5v-5z M2,16h3v3h-3z M9,1h2v2h-2z M12,2h1v3h-1z M8,4h2v2h-2z M10,6h3v2h-3z M1,9h3v2h-3z M6,8h2v3h-2z M9,9h3v3h-3z M14,9h2v2h-2z M18,8h2v3h-2z M8,13h2v2h-2z M11,14h3v2h-3z M16,13h3v2h-3z M9,17h2v3h-2z M13,17h2v3h-2z M17,17h3v3h-3z"/>
              </svg>
              <div>
                <div style="font-size:11.5px;font-weight:800;color:var(--indigo);text-transform:uppercase;">Scan Kode QRIS</div>
                <div style="font-size:13px;font-weight:700;margin:3px 0;">NMID: ID1020260084912</div>
                <div style="font-size:12px;color:var(--ink-muted);">Mendukung seluruh aplikasi bank &amp; e-wallet Indonesia.</div>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary" style="width:100%;">Konfirmasi Pembayaran Sekarang</button>
        </form>
      <?php else: ?>
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;border-radius:14px;padding:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
          <div>
            <div style="font-size:14px;color:#065F46;margin-bottom:4px;">
              Pembayaran lunas melalui <strong><?= e($currentMethod) ?></strong> · No. VA: <strong class="tabular"><?= e($currentVa) ?></strong>
            </div>
            <div style="font-size:13px;color:#047857;">Tunjukkan invoice dan kode QR ini kepada petugas Unggul Sport Center saat tiba di lokasi.</div>
          </div>
          <svg width="74" height="74" viewBox="0 0 21 21" shape-rendering="crispEdges" style="border:3px solid #065F46;border-radius:8px;background:#fff;flex-shrink:0;">
            <path fill="#065F46" d="M0,0h7v7h-7z M1,1v5h5v-5z M2,2h3v3h-3z M14,0h7v7h-7z M15,1v5h5v-5z M16,2h3v3h-3z M0,14h7v7h-7z M1,15v5h5v-5z M2,16h3v3h-3z M9,1h2v2h-2z M12,2h1v3h-1z M8,4h2v2h-2z M10,6h3v2h-3z M1,9h3v2h-3z M6,8h2v3h-2z M9,9h3v3h-3z M14,9h2v2h-2z M18,8h2v3h-2z M8,13h2v2h-2z M11,14h3v2h-3z M16,13h3v2h-3z M9,17h2v3h-2z M13,17h2v3h-2z M17,17h3v3h-3z"/>
          </svg>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <script>
    function updateVaNumber() {
      var sel = document.getElementById('bankSelect');
      var opt = sel.options[sel.selectedIndex];
      var prefix = opt.getAttribute('data-prefix') || '88010';
      var suffix = '<?= str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT) ?>';
      document.getElementById('bankLabel').textContent = sel.value;
      document.getElementById('vaDisplay').textContent = prefix + ' 0856 ' + suffix;
    }
  </script>
</body>
</html>