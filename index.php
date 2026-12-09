<?php
require_once 'config.php';

if (isset($_SESSION['email']) and $_SESSION['email'] === 'user@sportspace.id' and ($_SESSION['name'] ?? '') !== 'Ferdinand Henry') {
    $_SESSION['name'] = 'Ferdinand Henry';
    $pdo->prepare("UPDATE users SET name = 'Ferdinand Henry' WHERE email = 'user@sportspace.id'")->execute();
}

$user = null;
if (isset($_SESSION['user_id'])) {
    $user = [
        'user_id' => $_SESSION['user_id'],
        'name' => $_SESSION['name'] ?? 'Ferdinand Henry',
        'role' => $_SESSION['role'] ?? 'participant',
    ];
}

$selectedSport = $_GET['sport'] ?? 'Semua';
$sportsList = $pdo->query("SELECT sport_id, name FROM sports ORDER BY sport_id ASC")->fetchAll(PDO::FETCH_ASSOC);

$sqlArenas = "
    SELECT 
        s.sport_id,
        s.name AS sport_name,
        v.venue_id,
        v.name AS venue_name,
        v.area,
        v.address,
        v.is_verified,
        MIN(f.facility_id) AS first_facility_id,
        MAX(f.hall_name) AS hall_name,
        MAX(f.photo_url) AS photo_url,
        MIN(f.hourly_rate) AS min_rate,
        COUNT(f.facility_id) AS court_count,
        GROUP_CONCAT(f.name ORDER BY f.facility_id SEPARATOR ' • ') AS court_names
    FROM facilities f
    JOIN venues v ON f.venue_id = v.venue_id
    JOIN sports s ON f.sport_id = s.sport_id
    WHERE v.is_active = 1 AND f.is_active = 1
";
$params = [];
if ($selectedSport !== 'Semua') {
    $sqlArenas .= " AND s.name = ? ";
    $params[] = $selectedSport;
}
$sqlArenas .= " GROUP BY s.sport_id, s.name, v.venue_id, v.name, v.area, v.address, v.is_verified ORDER BY s.sport_id ASC";

$stmtArenas = $pdo->prepare($sqlArenas);
$stmtArenas->execute($params);
$arenas = $stmtArenas->fetchAll(PDO::FETCH_ASSOC);

$event = $pdo->query("
    SELECT e.*, s.name AS sport_name 
    FROM events e 
    JOIN sports s ON e.sport_id = s.sport_id 
    WHERE e.status = 'published' 
    ORDER BY e.event_id ASC LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$matches = [];
if ($event) {
    $stmtM = $pdo->prepare("SELECT * FROM matches WHERE event_id = ? ORDER BY match_id ASC LIMIT 5");
    $stmtM->execute([$event['event_id']]);
    $matches = $stmtM->fetchAll(PDO::FETCH_ASSOC);
}

$sparrings = $pdo->query("SELECT * FROM sparring_requests WHERE status = 'open' ORDER BY sparring_id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

$roleLink = 'dashboard.php';
$roleLabel = 'Workspace Pemain';
if ($user) {
    if ($user['role'] === 'admin') {
        $roleLink = 'admin.php';
        $roleLabel = 'Back-Office Admin';
    } elseif ($user['role'] === 'organizer') {
        $roleLink = 'organizer.php';
        $roleLabel = 'Panel Organizer';
    }
}

$cardThemes = [
    'Futsal' => [
        'badge_bg'  => '#DCFCE7',
        'badge_txt' => '#166534',
        'loc_txt'   => '#059669',
        'btn_bg'    => '#10B981',
        'btn_txt'   => '#052E16',
    ],
    'Voli' => [
        'badge_bg'  => '#FEF3C7',
        'badge_txt' => '#92400E',
        'loc_txt'   => '#D97706',
        'btn_bg'    => '#F59E0B',
        'btn_txt'   => '#451A03',
    ],
    'Badminton' => [
        'badge_bg'  => '#DBEAFE',
        'badge_txt' => '#1E40AF',
        'loc_txt'   => '#0284C7',
        'btn_bg'    => '#0284C7',
        'btn_txt'   => '#FFFFFF',
    ],
    'Basket' => [
        'badge_bg'  => '#FFEDD5',
        'badge_txt' => '#9A3412',
        'loc_txt'   => '#EA580C',
        'btn_bg'    => '#EA580C',
        'btn_txt'   => '#FFFFFF',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPORTSPACE — Unggul Sport Center Malang</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { margin: 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #F1F5F9; color: #0F172A; }
        .topbar { background: #0B192C; color: #fff; padding: 14px 32px; display: flex; align-items: center; justify-content: space-between; gap: 16px; position: sticky; top: 0; z-index: 50; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 18px; letter-spacing: .5px; text-decoration: none; color: #fff; }
        .brand-badge { background: #10B981; color: #052E16; padding: 6px 9px; border-radius: 9px; font-weight: 900; font-size: 13px; }
        .nav-links { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .nav-links a { color: #E2E8F0; text-decoration: none; padding: 8px 15px; border-radius: 999px; font-size: 14px; font-weight: 600; }
        .nav-links a.active { background: #10B981; color: #052E16; font-weight: 700; }
        .nav-links a:hover:not(.active) { background: rgba(255,255,255,.1); color: #fff; }
        .user-pill { display: flex; align-items: center; gap: 8px; }
        .role-tag { background: #064E3B; color: #6EE7B7; padding: 5px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; text-transform: uppercase; }
        .user-btn { background: #fff; color: #0F172A; padding: 7px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; text-decoration: none; }
        .hero-wrap { max-width: 1220px; margin: 22px auto 0; padding: 0 20px; }
        .hero-banner { background: linear-gradient(135deg, #064E3B 0%, #0F172A 100%); color: #FFFFFF; border-radius: 22px; padding: 32px 34px; display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap; box-shadow: 0 18px 36px -12px rgba(15, 23, 42, 0.25); }
        .hero-banner h1 { margin: 8px 0 8px; font-size: 28px; color: #FFFFFF !important; font-weight: 800; }
        .hero-banner p { margin: 0; color: #E2E8F0; font-size: 14.5px; max-width: 680px; line-height: 1.55; }
        .main-grid { max-width: 1220px; margin: 24px auto 48px; padding: 0 20px; display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start; }
        .section-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: 14px; flex-wrap: wrap; }
        .eyebrow { font-size: 11px; font-weight: 800; letter-spacing: .8px; color: #059669; text-transform: uppercase; }
        .section-title { margin: 4px 0 0; font-size: 22px; font-weight: 800; color: #0F172A; }
        .filter-bar { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
        .filter-pill { padding: 7px 14px; border-radius: 999px; text-decoration: none; font-size: 13px; font-weight: 700; background: #fff; color: #334155; border: 1px solid #E2E8F0; }
        .filter-pill.active { background: #0F172A; color: #fff; border-color: #0F172A; }
        .cards-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }
        .arena-card { background: #FFFFFF; border-radius: 18px; overflow: hidden; box-shadow: 0 6px 20px rgba(15,23,42,.06); border: 1px solid #E2E8F0; display: flex; flex-direction: column; transition: transform .18s ease, box-shadow .18s ease; }
        .arena-card:hover { transform: translateY(-4px); box-shadow: 0 14px 28px rgba(15,23,42,.12); }
        .arena-img { width: 100%; height: 185px; object-fit: cover; display: block; }
        .arena-body { padding: 18px; display: flex; flex-direction: column; flex: 1; background: #FFFFFF; }
        .arena-meta { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px; }
        .arena-loc { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .4px; }
        .verified-pill { background: #DCFCE7; color: #166534; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; }
        .arena-title { margin: 0 0 8px; font-size: 18px; font-weight: 800; color: #0F172A; }
        .sport-badge { display: inline-block; padding: 4px 11px; border-radius: 999px; font-size: 12px; font-weight: 700; margin-bottom: 10px; width: fit-content; }
        .arena-info-box { background: #F8FAFC; border: 1px solid #F1F5F9; padding: 10px 12px; border-radius: 12px; margin-bottom: 12px; }
        .arena-desc { font-size: 13px; color: #1E293B; line-height: 1.45; margin: 0 0 5px; }
        .arena-addr { font-size: 12px; color: #64748B; margin: 0; }
        .arena-foot { margin-top: auto; padding-top: 12px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .price-txt { font-size: 14.5px; font-weight: 800; color: #0F172A; }
        .btn-slot { text-decoration: none; padding: 9px 16px; border-radius: 10px; font-size: 13px; font-weight: 800; }
        .side-stack { display: flex; flex-direction: column; gap: 20px; }
        .side-card { background: #FFFFFF; border-radius: 18px; padding: 20px; box-shadow: 0 6px 20px rgba(15,23,42,.06); border: 1px solid #E2E8F0; border-top: 4px solid #4F46E5; }
        .match-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #F1F5F9; font-size: 13px; }
        .btn-purple { display: block; text-align: center; background: #4F46E5; color: #fff; text-decoration: none; padding: 11px; border-radius: 11px; font-weight: 700; font-size: 13px; margin-top: 14px; }
        .dark-card { background: linear-gradient(145deg, #1E1B18, #0F172A); color: #FFFFFF; border-radius: 18px; padding: 22px; box-shadow: 0 14px 28px -10px rgba(15, 23, 42, 0.25); }
        .dark-card h3 { color: #FFFFFF !important; margin: 0 0 14px; font-size: 22px; font-weight: 800; font-family: 'Space Grotesk', sans-serif; letter-spacing: -0.02em; }
        .spar-item { background: rgba(255,255,255,.08); border-radius: 12px; padding: 12px 14px; margin-bottom: 10px; border: 1px solid rgba(255,255,255,.08); }
        .btn-orange { display: block; text-align: center; background: #F97316; color: #fff; text-decoration: none; padding: 11px; border-radius: 11px; font-weight: 800; font-size: 13px; margin-top: 12px; }
        @media (max-width: 960px) {
            .main-grid { grid-template-columns: 1fr; }
            .cards-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<header class="topbar">
    <a href="index.php" class="brand">
        <span class="brand-badge">SP</span>
        <span>SPORTSPACE</span>
    </a>
    <nav class="nav-links">
        <a href="index.php" class="active">Beranda</a>
        <a href="venue_detail.php?venue_id=1">Gedung GOR</a>
        <a href="events.php">Turnamen</a>
        <a href="cari_lawan.php">Cari Lawan</a>
        <?php if ($user): ?>
            <a href="<?= htmlspecialchars($roleLink) ?>"><?= htmlspecialchars($roleLabel) ?></a>
        <?php endif; ?>
    </nav>
    <div class="user-pill">
        <?php if ($user): ?>
            <span class="role-tag"><?= htmlspecialchars($user['role']) ?></span>
            <a href="profil.php" class="user-btn"><?= htmlspecialchars($user['name']) ?></a>
            <a href="logout.php" style="background:#DC2626;color:#fff;padding:7px 14px;border-radius:999px;font-size:13px;font-weight:700;text-decoration:none;">Logout</a>
        <?php else: ?>
            <a href="login.php" class="user-btn">Login / Daftar</a>
        <?php endif; ?>
    </div>
</header>

<section class="hero-wrap">
    <div class="hero-banner">
        <div>
            <span style="background:rgba(16,185,129,.22);color:#6EE7B7;padding:5px 12px;border-radius:999px;font-size:11px;font-weight:800;letter-spacing:.5px;">UNGGUL SPORT CENTER • MALANG</span>
            <h1>Booking Lapangan Olahraga di Unggul Sport Center Malang</h1>
            <p>Pilih lapangan Futsal, Voli, Badminton, maupun Basket di <strong style="color:#FFFFFF;">Hall Utama Unggul Sport Center (Karanglo, Malang)</strong> dengan jadwal slot real-time dan sistem anti-bentrok.</p>
        </div>
        <a href="venue_detail.php?venue_id=1" style="background:#10B981;color:#052E16;text-decoration:none;padding:13px 20px;border-radius:12px;font-weight:800;font-size:14px;">Lihat Semua Jadwal Slot →</a>
    </div>
</section>

<main class="main-grid" id="arena">
    <section>
        <div class="section-head">
            <div>
                <div class="eyebrow">PILIHAN ARENA DI UNGGUL SPORT CENTER</div>
                <h2 class="section-title">Lapangan Berdasarkan Cabang (<?= count($arenas) ?> Arena)</h2>
            </div>
            <a href="venue_detail.php?venue_id=1" style="background:#0F172A;color:#fff;text-decoration:none;padding:9px 15px;border-radius:10px;font-size:13px;font-weight:700;">Kalender Slot Jam →</a>
        </div>

        <div class="filter-bar">
            <a href="index.php" class="filter-pill <?= $selectedSport === 'Semua' ? 'active' : '' ?>">Semua Cabang</a>
            <?php foreach ($sportsList as $sp): ?>
                <a href="index.php?sport=<?= urlencode($sp['name']) ?>#arena" class="filter-pill <?= $selectedSport === $sp['name'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($sp['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="cards-grid">
            <?php foreach ($arenas as $ar): ?>
                <?php $t = $cardThemes[$ar['sport_name']] ?? $cardThemes['Futsal']; ?>
                <article class="arena-card">
                    <img src="<?= htmlspecialchars($ar['photo_url']) ?>" alt="Lapangan <?= htmlspecialchars($ar['sport_name']) ?> Unggul Sport Center" class="arena-img">
                    <div class="arena-body">
                        <div class="arena-meta">
                            <span class="arena-loc" style="color:<?= $t['loc_txt'] ?>;"><?= htmlspecialchars($ar['area']) ?> • <?= (int)$ar['court_count'] ?> LAPANGAN</span>
                            <?php if ((int)$ar['is_verified'] === 1): ?>
                                <span class="verified-pill">Terverifikasi</span>
                            <?php endif; ?>
                        </div>
                        <h3 class="arena-title"><?= htmlspecialchars($ar['venue_name']) ?> — <?= htmlspecialchars($ar['sport_name']) ?></h3>
                        <span class="sport-badge" style="background:<?= $t['badge_bg'] ?>;color:<?= $t['badge_txt'] ?>;">
                            <?= htmlspecialchars($ar['sport_name']) ?> • <?= htmlspecialchars($ar['hall_name']) ?>
                        </span>
                        <div class="arena-info-box">
                            <p class="arena-desc"><strong>Unit Lapangan:</strong> <?= htmlspecialchars($ar['court_names']) ?></p>
                            <p class="arena-addr"><?= htmlspecialchars($ar['address']) ?></p>
                        </div>
                        <div class="arena-foot">
                            <span class="price-txt">Mulai Rp <?= number_format((int)$ar['min_rate'], 0, ',', '.') ?>/jam</span>
                            <a href="venue_detail.php?venue_id=<?= (int)$ar['venue_id'] ?>&sport=<?= urlencode($ar['sport_name']) ?>" class="btn-slot" style="background:<?= $t['btn_bg'] ?>;color:<?= $t['btn_txt'] ?>;">Cek Slot</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <aside class="side-stack">
        <div class="side-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <span style="font-size:11px;font-weight:800;color:#4F46E5;text-transform:uppercase;">Turnamen Basket</span>
                <a href="events.php" style="font-size:12px;font-weight:700;color:#4F46E5;text-decoration:none;">Semua Event</a>
            </div>
            <?php if ($event): ?>
                <span class="sport-badge" style="background:#FFEDD5;color:#9A3412;"><?= htmlspecialchars($event['sport_name']) ?> • <?= htmlspecialchars($event['format']) ?></span>
                <h3 style="margin:0 0 4px;font-size:18px;font-weight:800;color:#0F172A;"><?= htmlspecialchars($event['title']) ?></h3>
                <p style="margin:0 0 14px;font-size:12px;color:#475569;">Mulai <?= htmlspecialchars($event['start_date']) ?> • Biaya Rp <?= number_format((int)$event['fee'], 0, ',', '.') ?></p>
                <div style="font-size:11px;font-weight:800;color:#4F46E5;margin-bottom:6px;">HASIL &amp; JADWAL PERTANDINGAN</div>
                <?php foreach ($matches as $m): ?>
                    <div class="match-row">
                        <span><?= htmlspecialchars($m['team_a']) ?> vs <?= htmlspecialchars($m['team_b']) ?></span>
                        <strong><?= $m['status'] === 'completed' ? ((int)$m['score_a'] . ' - ' . (int)$m['score_b']) : (sprintf('%02d:00', $m['start_hour'])) ?></strong>
                    </div>
                <?php endforeach; ?>
                <a href="events.php" class="btn-purple">Daftar Tim / Lihat Bagan</a>
            <?php endif; ?>
        </div>

        <div class="dark-card">
            <h3>Butuh Lawan Tanding?</h3>
            <?php foreach ($sparrings as $sp): ?>
                <div class="spar-item">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                        <strong style="font-size:14px;color:#FFFFFF;"><?= htmlspecialchars($sp['team_name']) ?></strong>
                        <span style="background:#FFFFFF;color:#0F172A;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:800;"><?= htmlspecialchars($sp['sport_name']) ?></span>
                    </div>
                    <div style="font-size:12px;color:#E2E8F0;"><?= htmlspecialchars($sp['play_date']) ?> • <?= htmlspecialchars($sp['venue_area']) ?></div>
                </div>
            <?php endforeach; ?>
            <a href="cari_lawan.php" class="btn-orange">Buka Papan Cari Lawan</a>
        </div>
    </aside>
</main>

</body>
</html>
