<?php
require_once 'config.php';

if (isset($_GET['logout'])) {
    header('Location: logout.php');
    exit;
}

$pdo->prepare("UPDATE users SET name = 'Ferdinand Henry' WHERE email = 'user@sportspace.id'")->execute();
$pdo->prepare("UPDATE users SET name = 'Tyrese Maxey' WHERE email = 'organizer@sportspace.id'")->execute();
$pdo->prepare("UPDATE users SET name = 'Bryan Adams' WHERE email = 'admin@sportspace.id'")->execute();

$defaultAccounts = [
    ['Ferdinand Henry', 'user@sportspace.id', '0856-7711-2233', 'participant'],
    ['Tyrese Maxey', 'organizer@sportspace.id', '0812-3400-1122', 'organizer'],
    ['Bryan Adams', 'admin@sportspace.id', '0811-2900-4455', 'admin'],
];

$chkUser = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
$insUser = $pdo->prepare("INSERT INTO users (name, email, password, phone, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
$defaultHash = password_hash('malang2026', PASSWORD_DEFAULT);

foreach ($defaultAccounts as $acc) {
    $chkUser->execute([$acc[1]]);
    if ((int)$chkUser->fetchColumn() === 0) {
        $insUser->execute([$acc[0], $acc[1], $defaultHash, $acc[2], $acc[3]]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? 'login';

    if ($act === 'login') {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $stmt  = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            if (!isBool($user['is_active'])) {
                setFlash('Akun Anda sedang dinonaktifkan oleh Admin.', 'err');
            } else {
                session_regenerate_id(true);
                $resolvedName = $user['name'];
                if ($user['email'] === 'user@sportspace.id') {
                    $resolvedName = 'Ferdinand Henry';
                } elseif ($user['email'] === 'organizer@sportspace.id') {
                    $resolvedName = 'Tyrese Maxey';
                } elseif ($user['email'] === 'admin@sportspace.id') {
                    $resolvedName = 'Bryan Adams';
                }

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name']    = $resolvedName;
                $_SESSION['email']   = $user['email'];
                $_SESSION['role']    = $user['role'];
                setFlash('Berhasil login sebagai ' . $_SESSION['name'] . ' (' . strtoupper($user['role']) . ').');
                header('Location: ' . roleHome($user['role']));
                exit;
            }
        } else {
            setFlash('Email atau kata sandi salah.', 'err');
        }
    }

    if ($act === 'register') {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $role  = in_array($_POST['role'] ?? '', ['participant', 'organizer'], true) ? $_POST['role'] : 'participant';
        $hash  = password_hash($_POST['password'] ?? 'malang2026', PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$name, $email, $hash, $phone, $role]);
            $newId = $pdo->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user_id'] = $newId;
            $_SESSION['name']    = $name;
            $_SESSION['email']   = $email;
            $_SESSION['role']    = $role;
            setFlash('Registrasi berhasil! Anda otomatis login sebagai ' . $name . '.');
            header('Location: ' . roleHome($role));
            exit;
        } catch (PDOException $e) {
            setFlash('Email sudah digunakan akun lain.', 'err');
        }
    }
}

$flash = getFlash();
$mode  = $_GET['mode'] ?? 'login';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login &amp; Registrasi — SPORTSPACE Unggul Sport Center</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <header class="navbar">
    <div class="navbar-inner">
      <a href="index.php" class="brand"><span class="brand-badge">SP</span><span>SPORTSPACE MALANG</span></a>
      <a href="index.php" class="btn btn-sm">← Kembali ke Beranda</a>
    </div>
  </header>

  <main class="container">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="asym-grid" style="align-items:stretch;">
      <div class="panel-dark" style="background:linear-gradient(145deg,#0F172A 0%,#064E3B 55%,#1E1B4B 100%);display:flex;flex-direction:column;justify-content:space-between;">
        <div>
          <span class="eyebrow" style="color:#6EE7B7;">Autentikasi 3 Peran Aktif</span>
          <h1 style="font-size:30px;color:#FFFFFF;margin-top:8px;">Login sesuai peran pengguna, organizer, atau admin.</h1>
          <p style="color:#E2E8F0;margin-top:10px;font-size:14px;">
            Ketik email dan kata sandi pada form di kanan, atau klik kartu akun di bawah untuk mengisi otomatis dan masuk.
          </p>
        </div>

        <div style="margin-top:20px;">
          <div class="eyebrow" style="color:#FCD34D;margin-bottom:8px;">Pintasan Akun Demo (Password: malang2026)</div>
          <div class="role-switch-grid">
            <button type="button" onclick="quickLogin('user@sportspace.id','malang2026')" class="role-card-btn" style="text-align:left;cursor:pointer;border-left:4px solid #10B981;">
              <div style="font-size:11px;color:#6EE7B7;font-weight:800;">1. PENGGUNA / PEMAIN</div>
              <strong style="font-size:15px;color:#FFFFFF;">Ferdinand Henry (user@sportspace.id)</strong>
              <div style="font-size:12.5px;color:#E2E8F0;">Kapten Kaltim Elite · Booking lapangan Unggul Sport Center &amp; daftar turnamen</div>
            </button>
            <button type="button" onclick="quickLogin('organizer@sportspace.id','malang2026')" class="role-card-btn" style="text-align:left;cursor:pointer;border-left:4px solid #F59E0B;">
              <div style="font-size:11px;color:#FCD34D;font-weight:800;">2. ORGANIZER TURNAMEN</div>
              <strong style="font-size:15px;color:#FFFFFF;">Tyrese Maxey (organizer@sportspace.id)</strong>
              <div style="font-size:12.5px;color:#E2E8F0;">Kelola Elite Pro Championship, bagan pertandingan &amp; input skor</div>
            </button>
            <button type="button" onclick="quickLogin('admin@sportspace.id','malang2026')" class="role-card-btn" style="text-align:left;cursor:pointer;border-left:4px solid #3B82F6;">
              <div style="font-size:11px;color:#93C5FD;font-weight:800;">3. ADMINISTRATOR PENGELOLA GOR</div>
              <strong style="font-size:15px;color:#FFFFFF;">Bryan Adams (admin@sportspace.id)</strong>
              <div style="font-size:12.5px;color:#E2E8F0;">Kelola Unggul Sport Center, ACC booking, turnamen &amp; kasir</div>
            </button>
          </div>
        </div>
      </div>

      <div class="panel panel-accent-emerald">
        <div class="tab-bar">
          <a href="login.php?mode=login" class="tab-link <?= $mode === 'login' ? 'active' : '' ?>">Login Akun</a>
          <a href="login.php?mode=register" class="tab-link <?= $mode === 'register' ? 'active' : '' ?>">Daftar Akun Baru</a>
        </div>

        <?php if ($mode === 'login'): ?>
          <form method="POST" action="login.php" id="loginForm">
            <input type="hidden" name="action" value="login" />
            <div class="field">
              <label>Alamat Email</label>
              <input type="email" name="email" id="loginEmail" class="input" required placeholder="admin@sportspace.id" />
            </div>
            <div class="field">
              <label>Kata Sandi</label>
              <input type="password" name="password" id="loginPass" class="input" required placeholder="malang2026" />
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px;">Login ke Workspace</button>
          </form>
        <?php else: ?>
          <form method="POST" action="login.php?mode=register">
            <input type="hidden" name="action" value="register" />
            <div class="field"><label>Nama Lengkap</label><input type="text" name="name" class="input" required placeholder="Contoh: Ferdinand Henry" /></div>
            <div class="form-row">
              <div class="field"><label>Email</label><input type="email" name="email" class="input" required placeholder="nama@malang.id" /></div>
              <div class="field"><label>No. WhatsApp</label><input type="text" name="phone" class="input" required placeholder="0812-3456-7890" /></div>
            </div>
            <div class="form-row">
              <div class="field">
                <label>Pilih Peran Akun</label>
                <select name="role" class="select">
                  <option value="participant">Pengguna / Pemain</option>
                  <option value="organizer">Organizer Turnamen</option>
                </select>
              </div>
              <div class="field"><label>Kata Sandi</label><input type="password" name="password" class="input" required /></div>
            </div>
            <button type="submit" class="btn btn-dark" style="width:100%;margin-top:8px;">Daftar &amp; Langsung Login</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <script>
    function quickLogin(email, pass) {
      var emailInput = document.getElementById('loginEmail');
      var passInput = document.getElementById('loginPass');
      var form = document.getElementById('loginForm');
      if (emailInput && passInput && form) {
        emailInput.value = email;
        passInput.value = pass;
        form.submit();
      } else {
        window.location.href = 'login.php?mode=login';
      }
    }
  </script>
</body>
</html>