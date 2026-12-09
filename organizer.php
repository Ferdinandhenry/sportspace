<?php
require_once 'config.php';
requireRole(['organizer']);

if (($_SESSION['email'] ?? '') === 'organizer@sportspace.id' && ($_SESSION['name'] ?? '') !== 'Tyrese Maxey') {
    $_SESSION['name'] = 'Tyrese Maxey';
    $pdo->prepare("UPDATE users SET name = 'Tyrese Maxey' WHERE email = 'organizer@sportspace.id'")->execute();
}

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['name'];

function resolveMaxPlayersBySportId(int $sportId): int {
    if ($sportId === 3) return 4;  // Badminton
    if ($sportId === 1) return 14; // Futsal
    return 12;                     // Voli & Basket
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'create_event') {
        $spId       = (int)$_POST['sport_id'];
        $category   = trim($_POST['category'] ?? '');
        $maxPlayers = resolveMaxPlayersBySportId($spId);

        $stmt = $pdo->prepare("INSERT INTO events (organizer_id, sport_id, category, title, format, quota, max_players, fee, start_date, end_date, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published')");
        $stmt->execute([
            $userId,
            $spId,
            $category,
            trim($_POST['title']),
            $_POST['format'],
            (int)$_POST['quota'],
            $maxPlayers,
            (int)$_POST['fee'],
            $_POST['start_date'],
            $_POST['end_date'],
            trim($_POST['description'])
        ]);
        setFlash("Turnamen baru berhasil dibuat ($category · maks. $maxPlayers pemain) dan langsung ditayangkan!");
    }

    if ($act === 'save_score') {
        $mid = (int)$_POST['match_id'];
        $sa  = (int)$_POST['score_a'];
        $sb  = (int)$_POST['score_b'];
        $pdo->prepare("UPDATE matches SET score_a = ?, score_b = ?, status = 'completed' WHERE match_id = ?")->execute([$sa, $sb, $mid]);
        setFlash("Skor pertandingan #$mid berhasil diperbarui ($sa : $sb).");
    }

    if ($act === 'add_match') {
        $eid   = (int)$_POST['event_id'];
        $round = trim($_POST['round_label']);
        $ta    = trim($_POST['team_a']);
        $tb    = trim($_POST['team_b']);
        $mdate = $_POST['match_date'];
        $mhour = (int)$_POST['start_hour'];
        $pdo->prepare("INSERT INTO matches (event_id, round_label, team_a, team_b, match_date, start_hour, status) VALUES (?, ?, ?, ?, ?, ?, 'scheduled')")
            ->execute([$eid, $round, $ta, $tb, $mdate, $mhour]);
        setFlash("Jadwal pertandingan '$ta vs $tb' ditambahkan ke bagan.");
    }

    if ($act === 'confirm_reg_payment') {
        $rid = (int)$_POST['reg_id'];
        $pdo->prepare("UPDATE event_registrations SET payment_status = 'paid', status = 'confirmed' WHERE reg_id = ?")->execute([$rid]);
        setFlash("Pembayaran pendaftaran tim #$rid telah dikonfirmasi lunas.");
    }

    header('Location: organizer.php');
    exit;
}

$myEvents = $pdo->prepare("SELECT e.*, s.name AS sport_name, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.event_id) AS reg_count FROM events e JOIN sports s ON e.sport_id = s.sport_id WHERE e.organizer_id = ? ORDER BY e.event_id DESC");
$myEvents->execute([$userId]);
$myEvents = $myEvents->fetchAll();

$myRegs = $pdo->prepare("SELECT r.*, e.title AS event_title FROM event_registrations r JOIN events e ON r.event_id = e.event_id WHERE e.organizer_id = ? ORDER BY r.reg_id DESC");
$myRegs->execute([$userId]);
$myRegs = $myRegs->fetchAll();

$myMatches = $pdo->prepare("SELECT m.*, e.title AS event_title FROM matches m JOIN events e ON m.event_id = e.event_id WHERE e.organizer_id = ? ORDER BY m.match_id ASC");
$myMatches->execute([$userId]);
$myMatches = $myMatches->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel Organizer Turnamen — <?= e($userName) ?> | SPORTSPACE</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body class="theme-organizer">
  <header class="navbar navbar-organizer">
    <div class="navbar-inner">
      <a href="organizer.php" class="brand"><span class="brand-badge brand-badge-org">OG</span><span>SPORTSPACE ORGANIZER</span></a>
      <nav class="nav-links">
        <a href="organizer.php" class="nav-link active">Manajemen Turnamen</a>
        <a href="events.php" class="nav-link">Halaman Publik Event</a>
        <a href="venue_detail.php" class="nav-link">Sewa Unggul Sport Center</a>
      </nav>
      <div style="display:flex;gap:8px;align-items:center;">
        <span class="role-pill role-pill-org">PANEL ORGANIZER</span>
        <a href="profil.php" class="btn btn-sm"><?= e($userName) ?></a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
      </div>
    </div>
  </header>

  <main class="container">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="panel-org-banner" style="margin-bottom:22px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
      <div>
        <span class="eyebrow" style="color:#FCD34D;">Event Director · <?= e($userName) ?></span>
        <h1 style="font-size:28px;color:#FFFFFF;margin-top:4px;">Halo, <?= e($userName) ?>! Pusat Kendali Turnamen</h1>
        <p style="margin:6px 0 0;color:#F8FAFC;font-size:14px;">Buat turnamen baru di Unggul Sport Center, susun bagan pertandingan, verifikasi tim peserta, dan input skor.</p>
      </div>
      <a href="venue_detail.php" class="btn btn-sm" style="background:#F59E0B;color:#1E1B4B;border:none;">Booking Lapangan Unggul SC →</a>
    </div>

    <div class="grid-3" style="margin-bottom:22px;">
      <div class="kpi-card kpi-indigo"><span class="eyebrow" style="color:var(--indigo);">Turnamen Dikelola</span><div class="kpi-value tabular"><?= count($myEvents) ?> Event</div></div>
      <div class="kpi-card kpi-orange"><span class="eyebrow" style="color:var(--orange);">Total Tim Mendaftar</span><div class="kpi-value tabular"><?= count($myRegs) ?> Tim</div></div>
      <div class="kpi-card"><span class="eyebrow">Pertandingan Dijadwalkan</span><div class="kpi-value tabular"><?= count($myMatches) ?> Match</div></div>
    </div>

    <div class="asym-grid">
      <div style="display:grid;gap:20px;">
        <section class="panel panel-accent-indigo">
          <h2 style="font-size:20px;margin-bottom:14px;">Daftar Turnamen Saya</h2>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Nama Turnamen</th><th>Cabang &amp; Format</th><th>Peserta</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($myEvents as $ev): ?>
                  <tr>
                    <td>
                      <strong><?= e($ev['title']) ?></strong>
                      <?php if (!empty($ev['category'])): ?>
                        <div style="font-size:11.5px;color:var(--indigo);font-weight:700;margin-top:2px;"><?= e($ev['category']) ?> · Maks. <?= (int)($ev['max_players'] ?? 12) ?> Pemain</div>
                      <?php endif; ?>
                      <div style="font-size:12px;color:var(--ink-muted);">Mulai <?= e($ev['start_date']) ?> · HTM <?= rupiah($ev['fee']) ?></div>
                    </td>
                    <td><span class="badge <?= sportBadgeClass($ev['sport_name']) ?>"><?= e($ev['sport_name']) ?></span> <span class="badge badge-neutral"><?= strtoupper(e($ev['format'])) ?></span></td>
                    <td class="tabular"><strong><?= (int)$ev['reg_count'] ?> / <?= (int)$ev['quota'] ?></strong> Tim</td>
                    <td><span class="badge <?= $ev['status'] === 'published' ? 'badge-ok' : 'badge-warn' ?>"><?= strtoupper($ev['status']) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="panel">
          <h2 style="font-size:20px;margin-bottom:14px;">Match Center — Input Skor Pertandingan</h2>
          <div class="grid-2">
            <?php foreach ($myMatches as $m): ?>
              <form method="POST" class="kpi-card kpi-indigo">
                <input type="hidden" name="action" value="save_score" />
                <input type="hidden" name="match_id" value="<?= $m['match_id'] ?>" />
                <div class="eyebrow" style="color:var(--indigo);"><?= e($m['event_title']) ?> · <?= e($m['round_label']) ?></div>
                <div style="font-weight:800;margin:6px 0;font-size:15px;"><?= e($m['team_a']) ?> vs <?= e($m['team_b']) ?></div>
                <div style="display:flex;gap:6px;align-items:center;margin-top:8px;">
                  <input type="number" name="score_a" value="<?= (int)$m['score_a'] ?>" class="input tabular" style="width:65px;" />
                  <strong>:</strong>
                  <input type="number" name="score_b" value="<?= (int)$m['score_b'] ?>" class="input tabular" style="width:65px;" />
                  <button type="submit" class="btn btn-indigo btn-xs">Simpan Skor</button>
                </div>
              </form>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="panel">
          <h2 style="font-size:20px;margin-bottom:14px;">Verifikasi Tim Peserta Turnamen</h2>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Tim Peserta</th><th>Turnamen</th><th>Pembayaran</th><th>Tindakan</th></tr></thead>
              <tbody>
                <?php foreach ($myRegs as $r): ?>
                  <tr>
                    <td><strong><?= e($r['team_name']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><?= e($r['members_text']) ?></div></td>
                    <td><?= e($r['event_title']) ?></td>
                    <td><span class="badge <?= $r['payment_status'] === 'paid' ? 'badge-ok' : 'badge-warn' ?>"><?= strtoupper($r['payment_status']) ?></span></td>
                    <td>
                      <?php if ($r['payment_status'] !== 'paid'): ?>
                        <form method="POST">
                          <input type="hidden" name="action" value="confirm_reg_payment" />
                          <input type="hidden" name="reg_id" value="<?= $r['reg_id'] ?>" />
                          <button type="submit" class="btn btn-primary btn-xs">Konfirmasi Lunas</button>
                        </form>
                      <?php else: ?>
                        <span style="font-size:12px;color:var(--emerald-ink);font-weight:700;">Siap Bertanding</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <div style="display:grid;gap:20px;">
        <form method="POST" class="panel panel-accent-indigo">
          <span class="eyebrow" style="color:var(--indigo);">Kompetisi Baru</span>
          <h3 style="font-size:20px;margin:4px 0 12px;">Buat Turnamen Baru</h3>
          <input type="hidden" name="action" value="create_event" />
          <div class="field"><label>Judul Turnamen</label><input type="text" name="title" class="input" required placeholder="Contoh: Unggul Student Hoops Cup" /></div>
          <div class="form-row">
            <div class="field">
              <label>Cabang Olahraga</label>
              <select name="sport_id" id="orgSportSelect" onchange="syncOrgCategory()" class="select">
                <option value="4">Basket</option>
                <option value="1">Futsal</option>
                <option value="2">Voli</option>
                <option value="3">Badminton</option>
              </select>
            </div>
            <div class="field">
              <label>Format</label>
              <select name="format" class="select">
                <option value="Half Round Robin + Playoff">Half Round Robin + Playoff</option>
                <option value="Knockout">Sistem Gugur</option>
                <option value="Round Robin">Round Robin</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="field">
              <label>Kategori Pertandingan</label>
              <select name="category" id="orgCategorySelect" class="select" required></select>
            </div>
            <div class="field">
              <label>Maks. Pemain / Tim</label>
              <input type="text" id="orgMaxPlayersInfo" class="input tabular" readonly />
            </div>
          </div>
          <div class="form-row">
            <div class="field"><label>Kuota Tim</label><input type="number" name="quota" class="input" value="12" min="2" /></div>
            <div class="field"><label>Biaya Pendaftaran (Rp)</label><input type="number" name="fee" class="input" value="500000" step="10000" /></div>
          </div>
          <div class="form-row">
            <div class="field"><label>Tanggal Mulai</label><input type="date" name="start_date" class="input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required /></div>
            <div class="field"><label>Tanggal Selesai</label><input type="date" name="end_date" class="input" value="<?= date('Y-m-d', strtotime('+6 days')) ?>" required /></div>
          </div>
          <div class="field"><label>Ketentuan Turnamen</label><textarea name="description" rows="2" class="textarea" placeholder="Sistem pertandingan dan total hadiah"></textarea></div>
          <button type="submit" class="btn btn-indigo" style="width:100%;">Publikasikan Turnamen</button>
        </form>

        <?php if (!empty($myEvents)): ?>
          <form method="POST" class="panel panel-accent-orange">
            <span class="eyebrow" style="color:var(--orange);">Susun Bagan</span>
            <h3 style="font-size:19px;margin:4px 0 12px;">Tambah Jadwal Pertandingan</h3>
            <input type="hidden" name="action" value="add_match" />
            <div class="field">
              <label>Pilih Turnamen</label>
              <select name="event_id" class="select">
                <?php foreach ($myEvents as $ev): ?>
                  <option value="<?= $ev['event_id'] ?>"><?= e($ev['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label>Babak / Ronde</label><input type="text" name="round_label" class="input" required placeholder="Contoh: Playoff · Semifinal 1" /></div>
            <div class="form-row">
              <div class="field"><label>Tim A</label><input type="text" name="team_a" class="input" required placeholder="Nama Tim A" /></div>
              <div class="field"><label>Tim B</label><input type="text" name="team_b" class="input" required placeholder="Nama Tim B" /></div>
            </div>
            <div class="form-row">
              <div class="field"><label>Tanggal Main</label><input type="date" name="match_date" class="input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required /></div>
              <div class="field"><label>Jam Kick-Off</label><input type="number" name="start_hour" class="input" value="16" min="7" max="22" /></div>
            </div>
            <button type="submit" class="btn btn-orange" style="width:100%;">+ Masukkan ke Bagan</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <script>
    const ORG_RULES = {
      '1': { max: '14 Pemain', cats: ["Putra (Men's Futsal)", "Putri (Women's Futsal)"] },
      '2': { max: '12 Pemain', cats: ["Putra (Men's Volleyball)", "Putri (Women's Volleyball)"] },
      '3': { max: '4 Pemain',  cats: ["Tunggal Putra (Men's Singles) — MS", "Tunggal Putri (Women's Singles) — WS", "Ganda Putra (Men's Doubles) — MD", "Ganda Putri (Women's Doubles) — WD", "Ganda Campuran (Mixed Doubles) — XD"] },
      '4': { max: '12 Pemain', cats: ["Putra (Men's Basketball)", "Putri (Women's Basketball)"] }
    };

    function syncOrgCategory() {
      const spId = document.getElementById('orgSportSelect').value;
      const catSelect = document.getElementById('orgCategorySelect');
      const maxInfo = document.getElementById('orgMaxPlayersInfo');
      const rule = ORG_RULES[spId] || ORG_RULES['4'];

      maxInfo.value = rule.max;
      catSelect.innerHTML = '';
      rule.cats.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c;
        opt.textContent = c;
        catSelect.appendChild(opt);
      });
    }
    document.addEventListener('DOMContentLoaded', syncOrgCategory);
  </script>
</body>
</html>
