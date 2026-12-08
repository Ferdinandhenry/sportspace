<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$DB_HOST = 'localhost';
$DB_PORT = '3306';
$DB_NAME = 'sportspace_db';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};charset=utf8mb4";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$DB_NAME}`");
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:24px;background:#FEE2E2;color:#991B1B;border-radius:12px;margin:20px;'>
            <h3>Koneksi MySQL XAMPP Gagal</h3>
            <p>Pastikan service <strong>MySQL</strong> di XAMPP Control Panel sudah berstatus <strong>Running</strong>.</p>
            <small>Detail: " . htmlspecialchars($e->getMessage()) . "</small>
         </div>");
}

function e($str): string {
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string {
    return 'Rp ' . number_format((float)($angka ?? 0), 0, ',', '.');
}

function fmtHour($h): string {
    return str_pad((string)(int)$h, 2, '0', STR_PAD_LEFT) . ':00';
}

function isBool($val): bool {
    return in_array($val, [true, 1, '1', 't', 'true'], true);
}

function setFlash(string $msg, string $type = 'ok'): void {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function getFlash(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function currentRole(): string {
    return $_SESSION['role'] ?? 'guest';
}

function roleHome(string $role): string {
    if ($role === 'admin') return 'admin.php';
    if ($role === 'organizer') return 'organizer.php';
    return 'dashboard.php';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlash('Silakan masuk ke akun terlebih dahulu.', 'err');
        header('Location: login.php');
        exit;
    }
}

function requireRole(array $allowedRoles): void {
    requireLogin();
    if (!in_array(currentRole(), $allowedRoles, true)) {
        setFlash('Halaman tersebut bukan untuk peran akun Anda. Dialihkan ke ruang kerja Anda.', 'err');
        header('Location: ' . roleHome(currentRole()));
        exit;
    }
}

function sportBadgeClass(string $sport): string {
    $s = strtolower(trim($sport));
    if ($s === 'futsal') return 'badge-futsal';
    if ($s === 'voli') return 'badge-voli';
    if ($s === 'badminton') return 'badge-badminton';
    if ($s === 'basket') return 'badge-basket';
    return 'badge-neutral';
}

function logAdminActivity(PDO $pdo, string $module, string $action): void {
    $adminId = $_SESSION['user_id'] ?? null;
    $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, module, action) VALUES (?, ?, ?)");
    $stmt->execute([$adminId, $module, $action]);
}