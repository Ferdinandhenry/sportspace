<?php
require_once 'config.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($name !== '') {
        $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE user_id = ?")->execute([$name, $phone, $userId]);
        $_SESSION['name'] = $name;
        setFlash('Profil akun berhasil diperbarui.');
    }
    header('Location: profil.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
$stmt->execute([$userId]);
$u = $stmt->fetch();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profil Akun — <?= e($u['name'] ?? 'Ferdinand Henry') ?> | SPORTSPACE</title>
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

  <main class="container" style="max-width:680px;">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <form method="POST" class="panel panel-accent-emerald">
      <span class="eyebrow">Pengaturan Akun <?= strtoupper(e($u['role'] ?? 'participant')) ?></span>
      <h1 style="font-size:26px;margin:4px 0 16px;">Profil Pengguna</h1>
      <div class="field">
        <label>Nama Lengkap</label>
        <input type="text" name="name" class="input" value="<?= e($u['name'] ?? 'Ferdinand Henry') ?>" required />
      </div>
      <div class="field">
        <label>Email</label>
        <input type="email" class="input" value="<?= e($u['email'] ?? 'user@sportspace.id') ?>" disabled />
      </div>
      <div class="field">
        <label>Nomor WhatsApp</label>
        <input type="text" name="phone" class="input" value="<?= e($u['phone'] ?? '0856-7711-2233') ?>" />
      </div>
      <div style="display:flex;gap:10px;margin-top:12px;">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="<?= roleHome(currentRole()) ?>" class="btn">Kembali ke Workspace</a>
      </div>
    </form>
  </main>
</body>
</html>