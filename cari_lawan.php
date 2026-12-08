<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    $act = $_POST['action'] ?? '';

    if ($act === 'create_sparring') {
        $stmt = $pdo->prepare("INSERT INTO sparring_requests (user_id, team_name, sport_name, skill_level, venue_area, play_date, split_fee, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open')");
        $stmt->execute([
            $_SESSION['user_id'],
            trim($_POST['team_name']),
            $_POST['sport_name'],
            $_POST['skill_level'],
            $_POST['venue_area'],
            trim($_POST['play_date']),
            (int)$_POST['split_fee'],
            trim($_POST['notes'])
        ]);
        setFlash('Ajakan sparring tim Anda berhasil ditayangkan!');
    }

    if ($act === 'accept_sparring') {
        $sid = (int)$_POST['sparring_id'];
        $opp = trim($_POST['opponent_team']);
        $pdo->prepare("UPDATE sparring_requests SET opponent_team = ?, status = 'matched' WHERE sparring_id = ?")->execute([$opp, $sid]);
        setFlash("Tantangan sparring diterima oleh '$opp'!");
    }

    header('Location: cari_lawan.php');
    exit;
}

$filterSport = $_GET['sport'] ?? '';
$sql = "SELECT * FROM sparring_requests";
$params = [];
if ($filterSport !== '') {
    $sql .= " WHERE sport_name = ?";
    $params[] = $filterSport;
}
$sql .= " ORDER BY sparring_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cari Lawan Sparring Malang — SPORTSPACE</title>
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
        <a href="cari_lawan.php" class="nav-link active">Cari Lawan</a>
        <?php if (isLoggedIn()): ?>
          <a href="<?= roleHome(currentRole()) ?>" class="nav-link">Workspace Saya</a>
        <?php endif; ?>
      </nav>
      <?php if (isLoggedIn()): ?>
        <a href="profil.php" class="btn btn-sm"><?= e($_SESSION['name']) ?></a>
      <?php else: ?>
        <a href="login.php" class="btn btn-primary btn-sm">Masuk</a>
      <?php endif; ?>
    </div>
  </header>

  <main class="container">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
      <div>
        <span class="eyebrow" style="color:var(--orange);">Matchmaking Komunitas Malang</span>
        <h1 style="font-size:28px;">Papan Cari Lawan &amp; Patungan Lapangan</h1>
      </div>
      <div style="display:flex;gap:6px;">
        <a href="cari_lawan.php" class="btn btn-sm <?= $filterSport === '' ? 'btn-dark' : '' ?>">Semua</a>
        <?php foreach (['Futsal','Basket','Badminton'] as $sp): ?>
          <a href="?sport=<?= $sp ?>" class="btn btn-sm <?= $filterSport === $sp ? 'btn-orange' : '' ?>"><?= $sp ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="asym-grid">
      <div style="display:grid;gap:14px;">
        <?php if (empty($list)): ?>
          <div class="empty-state"><h3>Belum Ada Ajakan Sparring</h3><p>Jadilah tim pertama yang membuat jadwal sparring di Malang.</p></div>
        <?php else: ?>
          <?php foreach ($list as $sp): ?>
            <div class="panel" style="border-left:5px solid <?= $sp['status'] === 'open' ? 'var(--orange-bright)' : 'var(--emerald-bright)' ?>;">
              <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;">
                <div>
                  <span class="badge <?= sportBadgeClass($sp['sport_name']) ?>"><?= e($sp['sport_name']) ?></span>
                  <span class="badge badge-neutral"><?= e($sp['skill_level']) ?></span>
                  <span class="badge <?= $sp['status'] === 'open' ? 'badge-warn' : 'badge-ok' ?>"><?= $sp['status'] === 'open' ? 'Terbuka' : 'Matched' ?></span>
                  <h3 style="font-size:21px;margin-top:8px;"><?= e($sp['team_name']) ?></h3>
                </div>
                <div style="text-align:right;">
                  <div class="eyebrow" style="color:var(--orange);">Patungan / Tim</div>
                  <div class="tabular" style="font-weight:800;font-size:18px;"><?= rupiah($sp['split_fee']) ?></div>
                </div>
              </div>
              <p style="font-size:14px;color:var(--ink-soft);margin:10px 0 8px;"><?= e($sp['notes']) ?></p>
              <div style="font-size:13px;color:var(--ink-muted);margin-bottom:12px;">
                <strong>Jadwal:</strong> <?= e($sp['play_date']) ?> · <strong>Kecamatan:</strong> <?= e($sp['venue_area']) ?>
              </div>

              <?php if ($sp['status'] === 'open'): ?>
                <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
                  <input type="hidden" name="action" value="accept_sparring" />
                  <input type="hidden" name="sparring_id" value="<?= $sp['sparring_id'] ?>" />
                  <input type="text" name="opponent_team" class="input" required placeholder="Nama tim penantang Anda..." style="max-width:260px;" />
                  <button type="submit" class="btn btn-orange btn-sm">Terima Tantangan</button>
                </form>
              <?php else: ?>
                <div style="font-size:13px;font-weight:700;color:var(--emerald-ink);">Lawan Terkonfirmasi: <?= e($sp['opponent_team'] ?: 'Tim Komunitas Malang') ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <form method="POST" class="panel panel-accent-orange">
        <span class="eyebrow" style="color:var(--orange);">Posting Jadwal Baru</span>
        <h2 style="font-size:21px;margin:4px 0 14px;">Buat Ajakan Sparring</h2>
        <input type="hidden" name="action" value="create_sparring" />
        <div class="field"><label>Nama Tim Anda</label><input type="text" name="team_name" class="input" required placeholder="Contoh: Dinoyo Ballers" /></div>
        <div class="form-row">
          <div class="field">
            <label>Cabang Olahraga</label>
            <select name="sport_name" class="select">
              <option value="Futsal">Futsal</option>
              <option value="Basket">Basket</option>
              <option value="Badminton">Badminton</option>
            </select>
          </div>
          <div class="field">
            <label>Level Permainan</label>
            <select name="skill_level" class="select">
              <option value="Fun / Santai">Fun / Santai</option>
              <option value="Menengah">Menengah</option>
              <option value="Kompetitif">Kompetitif</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="field">
            <label>Area Kecamatan</label>
            <select name="venue_area" class="select">
              <option value="Lowokwaru">Lowokwaru</option>
              <option value="Klojen">Klojen</option>
              <option value="Sukun">Sukun</option>
              <option value="Blimbing">Blimbing</option>
              <option value="Kedungkandang">Kedungkandang</option>
            </select>
          </div>
          <div class="field"><label>Patungan Lapangan (Rp)</label><input type="number" name="split_fee" class="input" value="80000" step="5000" /></div>
        </div>
        <div class="field"><label>Hari &amp; Jam Main</label><input type="text" name="play_date" class="input" required placeholder="Contoh: Jumat, 19:00 - 21:00 WIB" /></div>
        <div class="field"><label>Catatan Tambahan</label><textarea name="notes" rows="2" class="textarea" placeholder="Sistem main, jumlah pemain, atau nama GOR"></textarea></div>
        <button type="submit" class="btn btn-orange" style="width:100%;">Tayangkan Ajakan Sparring</button>
      </form>
    </div>
  </main>
</body>
</html>