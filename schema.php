<?php
require_once 'config.php';

$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = '{$DB_NAME}'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $tbl) {
    $pdo->exec("DROP TABLE IF EXISTS `{$tbl}`");
}

$sql = "
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) DEFAULT '0812-0000-0000',
    role VARCHAR(30) NOT NULL DEFAULT 'participant',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sports (
    sport_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE venues (
    venue_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NULL,
    name VARCHAR(150) NOT NULL,
    city VARCHAR(60) NOT NULL DEFAULT 'Malang',
    area VARCHAR(80) NOT NULL,
    address TEXT NOT NULL,
    description TEXT,
    booking_policy VARCHAR(30) NOT NULL DEFAULT 'instant',
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    photo_url TEXT,
    CONSTRAINT fk_venues_owner FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE facilities (
    facility_id INT AUTO_INCREMENT PRIMARY KEY,
    venue_id INT NOT NULL,
    sport_id INT NOT NULL,
    hall_name VARCHAR(100) NOT NULL DEFAULT 'Hall Utama',
    name VARCHAR(120) NOT NULL,
    hourly_rate INT NOT NULL,
    capacity INT NOT NULL DEFAULT 12,
    open_hour INT NOT NULL DEFAULT 7,
    close_hour INT NOT NULL DEFAULT 22,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    photo_url TEXT,
    CONSTRAINT fk_fac_venue FOREIGN KEY (venue_id) REFERENCES venues(venue_id) ON DELETE CASCADE,
    CONSTRAINT fk_fac_sport FOREIGN KEY (sport_id) REFERENCES sports(sport_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    facility_id INT NOT NULL,
    user_id INT NOT NULL,
    booking_date DATE NOT NULL,
    start_hour INT NOT NULL,
    end_hour INT NOT NULL,
    total_price INT NOT NULL,
    purpose VARCHAR(200),
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    reject_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bk_fac FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE,
    CONSTRAINT fk_bk_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT NOT NULL,
    sport_id INT NOT NULL,
    title VARCHAR(160) NOT NULL,
    event_type VARCHAR(40) NOT NULL DEFAULT 'tournament',
    format VARCHAR(80) NOT NULL DEFAULT 'Half Round Robin + Playoff',
    quota INT NOT NULL DEFAULT 12,
    fee INT NOT NULL DEFAULT 500000,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    description TEXT,
    status VARCHAR(30) NOT NULL DEFAULT 'published',
    CONSTRAINT fk_ev_org FOREIGN KEY (organizer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_ev_sport FOREIGN KEY (sport_id) REFERENCES sports(sport_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE teams (
    team_id INT AUTO_INCREMENT PRIMARY KEY,
    captain_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    sport_name VARCHAR(50) NOT NULL,
    members_list TEXT,
    CONSTRAINT fk_team_cap FOREIGN KEY (captain_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE event_registrations (
    reg_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    team_name VARCHAR(120) NOT NULL,
    members_text TEXT,
    status VARCHAR(30) NOT NULL DEFAULT 'confirmed',
    payment_status VARCHAR(30) NOT NULL DEFAULT 'unpaid',
    CONSTRAINT fk_reg_ev FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE matches (
    match_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    round_label VARCHAR(80) NOT NULL,
    team_a VARCHAR(120) NOT NULL,
    team_b VARCHAR(120) NOT NULL,
    score_a INT NOT NULL DEFAULT 0,
    score_b INT NOT NULL DEFAULT 0,
    match_date DATE NOT NULL,
    start_hour INT NOT NULL DEFAULT 9,
    status VARCHAR(30) NOT NULL DEFAULT 'scheduled',
    CONSTRAINT fk_match_ev FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sparring_requests (
    sparring_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    team_name VARCHAR(120) NOT NULL,
    sport_name VARCHAR(50) NOT NULL,
    skill_level VARCHAR(40) NOT NULL,
    venue_area VARCHAR(80) NOT NULL,
    play_date VARCHAR(100) NOT NULL,
    split_fee INT NOT NULL DEFAULT 80000,
    notes TEXT,
    opponent_team VARCHAR(120),
    status VARCHAR(30) NOT NULL DEFAULT 'open',
    CONSTRAINT fk_spar_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    ref_type VARCHAR(30) NOT NULL,
    ref_id INT NOT NULL,
    user_id INT NOT NULL,
    amount INT NOT NULL,
    method VARCHAR(80) NOT NULL DEFAULT 'Virtual Account BCA',
    va_number VARCHAR(60) DEFAULT '8801008560001',
    status VARCHAR(30) NOT NULL DEFAULT 'unpaid',
    paid_at DATETIME NULL,
    CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE admin_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NULL,
    module VARCHAR(50) NOT NULL,
    action TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
";

$pdo->exec($sql);

$passHash = password_hash('malang2026', PASSWORD_DEFAULT);

$stmtUser = $pdo->prepare("INSERT INTO users (name, email, password, phone, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
$stmtUser->execute(['Nadia Kusuma', 'admin@sportspace.id', $passHash, '0811-2900-4455', 'admin']);
$stmtUser->execute(['Bima Pratama', 'organizer@sportspace.id', $passHash, '0812-3400-1122', 'organizer']);
$stmtUser->execute(['Ferdinand Henry', 'user@sportspace.id', $passHash, '0856-7711-2233', 'participant']);

$pdo->exec("INSERT INTO sports (name) VALUES ('Futsal'), ('Voli'), ('Badminton'), ('Basket')");

$stmtVenue = $pdo->prepare("INSERT INTO venues (owner_id, name, city, area, address, description, booking_policy, is_verified, is_active, photo_url) VALUES (?, ?, 'Malang', ?, ?, ?, ?, ?, 1, ?)");
$stmtVenue->execute([
    1,
    'Unggul Sport Center',
    'Karanglo',
    'Jl. Raya Karanglo No. 84, Banjararum, Singosari, Malang',
    'Gedung olahraga terpadu yang dikelola Admin dengan 1 Hall Utama berisi beberapa lapangan (Futsal, Voli, Badminton, dan Basket) dalam satu area.',
    'instant',
    1,
    'gedung(unggul).jpg'
]);

$fotoFutsal = 'futsal(unggul).jpg';
$fotoVoli = 'voli(unggul).jpg';
$fotoBadminton = 'badminton(unggul).jpg';
$fotoBasket = 'basket(unggul).jpeg';

$stmtFac = $pdo->prepare("INSERT INTO facilities (venue_id, sport_id, hall_name, name, hourly_rate, capacity, open_hour, close_hour, photo_url) VALUES (?, ?, ?, ?, ?, ?, 7, 22, ?)");
$stmtFac->execute([1, 1, 'Hall Utama (Multi-Sport Arena)', 'Lapangan Futsal 1 (Interlock)', 175000, 14, $fotoFutsal]);
$stmtFac->execute([1, 1, 'Hall Utama (Multi-Sport Arena)', 'Lapangan Futsal 2 (Interlock)', 175000, 14, $fotoFutsal]);
$stmtFac->execute([1, 2, 'Hall Utama (Multi-Sport Arena)', 'Lapangan Voli Indoor (Court V1)', 150000, 12, $fotoVoli]);
$stmtFac->execute([1, 3, 'Hall Utama (Multi-Sport Arena)', 'Court Badminton 1 (Karpet)', 85000, 4, $fotoBadminton]);
$stmtFac->execute([1, 3, 'Hall Utama (Multi-Sport Arena)', 'Court Badminton 2 (Karpet)', 85000, 4, $fotoBadminton]);
$stmtFac->execute([1, 4, 'Hall Utama (Multi-Sport Arena)', 'Lapangan Basket Utama (Court A)', 250000, 12, $fotoBasket]);

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$dayAfter = date('Y-m-d', strtotime('+3 days'));

$stmtBk = $pdo->prepare("INSERT INTO bookings (facility_id, user_id, booking_date, start_hour, end_hour, total_price, purpose, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmtBk->execute([6, 3, $dayAfter, 10, 12, 500000, 'Latihan Tim Kaltim Elite — Elite Pro Championship', 'approved']);
$stmtBk->execute([4, 3, $tomorrow, 16, 18, 170000, 'Latihan Ganda Putra Unggul Sport Center', 'approved']);
$stmtBk->execute([3, 3, $today, 18, 20, 300000, 'Sparring Voli Komunitas Malang', 'pending']);

$stmtEv = $pdo->prepare("INSERT INTO events (organizer_id, sport_id, title, event_type, format, quota, fee, start_date, end_date, description, status) VALUES (?, ?, ?, 'tournament', ?, ?, ?, ?, ?, ?, ?)");
$stmtEv->execute([
    2,
    4,
    'Elite Pro Championship',
    'Half Round Robin + Playoff',
    12,
    500000,
    $tomorrow,
    date('Y-m-d', strtotime('+6 days')),
    'Kejuaraan bola basket antar klub elite nasional di Lapangan Basket Utama (Court A) Unggul Sport Center dengan sistem Half Round Robin + Playoff.',
    'published'
]);

$kaltimRoster = 'Ferdinand Henry, Rafly Pratama, Aldi Firmansyah, Wildan Nugroho, Fauzan Ramadhan, Haikal Saputra, Bayu Kurniawan, Rendi Wijaya, Ilham Setiawan, Yusuf Maulana, Wahyu Hidayat, Tegar Kusuma';

$stmtTeam = $pdo->prepare("INSERT INTO teams (captain_id, name, sport_name, members_list) VALUES (?, ?, ?, ?)");
$stmtTeam->execute([3, 'Kaltim Elite', 'Basket', $kaltimRoster]);

$epcTeams = [
    [2, 'Dewa United Elite', 'Raditya Pratama, Kevin Wijaya, Darren Santoso, Farrel Kusuma, Bintang Ramadhan, Alvian Nugroho, Gavin Halim, Nicolas Tan, Rayhan Saputra, Brandon Hartono, Joshua Salim, Kenneth Setiawan', 'paid'],
    [2, 'MVP Basketball', 'Reza Mahendra, Nathan Kurniawan, Akbar Hidayat, Gerald Wibowo, Tristan Gunawan, Calvin Suryadi, Fajar Permana, Bryan Wijaya, Naufal Hakim, Reno Prasetyo, Evan Lie, Vincent Tanjung', 'paid'],
    [2, 'Go Jakarta', 'Adrian Mahendra, Daffa Kurniawan, Bagas Wicaksono, Dimas Saputra, Rafael Tanuwijaya, Satria Wibowo, Keanu Pratama, Arkan Syahputra, Gibran Nugroho, Fathan Wijaya, Rizky Akbar, Zaki Ramadhan', 'paid'],
    [2, 'Spartan Academy', 'Matthew Pranata, Gideon Santoso, Timothy Siahaan, Samuel Kristianto, Daniel Tuhumury, Yehezkiel Tampubolon, Josua Simanjuntak, Kevin Manurung, Christian Sitorus, Gabriel Pangaribuan, Andreas Situmorang, Stefanus Wibowo', 'paid'],
    [2, 'Pacific Surabaya', 'Steven Hartono, Michael Wijaya, Jason Tanoto, Andrew Kusuma, William Sutanto, Nicholas Ongko, Christopher Lim, Hendra Gunawan, Alvin Setiawan, Richard Tjandra, Felix Halim, Jonathan Chandra', 'paid'],
    [2, 'Hang Tuah Academy', 'Rayhan Alfarizi, Sultan Hidayat, Rafa Kusuma, Malik Setiawan, Arya Kurniawan, Farrel Permana, Gilang Ramadhan, Yoga Mahendra, Bagas Aditya, Daffa Hakim, Aldi Saputra, Reza Pahlevi', 'paid'],
    [2, 'Rajawali Medan', 'Dionisius Sinaga, Partogi Hutapea, Horas Lumbantobing, Mangapul Siregar, Togar Simbolon, Hotman Nainggolan, Sahat Pardede, Poltak Nababan, Maruli Sitompul, Jhonny Panjaitan, Binsar Gultom, Bonar Silalahi', 'paid'],
    [2, 'CLS Knight', 'Kenneth Wijaya, Darren Tan, Leonardus Surya, Albertus Ong, Kevin Hartono, Justin Santoso, Brian Kusuma, Aaron Gunawan, Sean Pratama, Ryan Setiawan, Owen Halim, Dylan Saputra', 'paid'],
    [3, 'Kaltim Elite', $kaltimRoster, 'paid'],
];

$stmtReg = $pdo->prepare("INSERT INTO event_registrations (event_id, user_id, team_name, members_text, status, payment_status) VALUES (1, ?, ?, ?, 'confirmed', ?)");
foreach ($epcTeams as $t) {
    $stmtReg->execute([$t[0], $t[1], $t[2], $t[3]]);
}

$stmtMt = $pdo->prepare("INSERT INTO matches (event_id, round_label, team_a, team_b, score_a, score_b, match_date, start_hour, status) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmtMt->execute(['Half Round Robin · Grup A', 'Kaltim Elite', 'Go Jakarta', 82, 76, $tomorrow, 10, 'completed']);
$stmtMt->execute(['Half Round Robin · Grup A', 'Dewa United Elite', 'MVP Basketball', 89, 84, $tomorrow, 12, 'completed']);
$stmtMt->execute(['Half Round Robin · Grup B', 'CLS Knight', 'Pacific Surabaya', 74, 71, $tomorrow, 14, 'completed']);
$stmtMt->execute(['Half Round Robin · Grup B', 'Hang Tuah Academy', 'Spartan Academy', 68, 65, $tomorrow, 16, 'completed']);
$stmtMt->execute(['Half Round Robin · Grup A', 'Kaltim Elite', 'Rajawali Medan', 0, 0, date('Y-m-d', strtotime('+2 days')), 14, 'scheduled']);
$stmtMt->execute(['Playoff · Semifinal 1', 'Kaltim Elite', 'CLS Knight', 0, 0, date('Y-m-d', strtotime('+4 days')), 16, 'scheduled']);
$stmtMt->execute(['Playoff · Semifinal 2', 'Dewa United Elite', 'Hang Tuah Academy', 0, 0, date('Y-m-d', strtotime('+4 days')), 18, 'scheduled']);
$stmtMt->execute(['Playoff · Grand Final', 'Pemenang SF 1', 'Pemenang SF 2', 0, 0, date('Y-m-d', strtotime('+6 days')), 20, 'scheduled']);

$stmtSp = $pdo->prepare("INSERT INTO sparring_requests (user_id, team_name, sport_name, skill_level, venue_area, play_date, split_fee, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open')");
$stmtSp->execute([3, 'Kaltim Elite', 'Basket', 'Kompetitif', 'Unggul Sport Center (Karanglo)', 'Besok, 19:00 - 21:00 WIB', 125000, 'Scrimmage game 4x10 menit di Lapangan Basket Utama (Court A).']);
$stmtSp->execute([2, 'Karanglo Spikers', 'Voli', 'Menengah', 'Unggul Sport Center (Karanglo)', 'Sabtu, 18:00 - 20:00 WIB', 75000, 'Sparring voli 3 set di Lapangan Voli Indoor Hall Utama.']);
$stmtSp->execute([3, 'Singosari Shuttle', 'Badminton', 'Fun / Santai', 'Unggul Sport Center (Karanglo)', 'Minggu, 09:00 - 11:00 WIB', 42500, 'Booking Court Badminton 1 & 2 di Hall Utama.']);

$stmtPay = $pdo->prepare("INSERT INTO payments (ref_type, ref_id, user_id, amount, method, va_number, status, paid_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmtPay->execute(['booking', 1, 3, 500000, 'Virtual Account BCA', '8801008560001', 'paid', date('Y-m-d H:i:s')]);
$stmtPay->execute(['booking', 2, 3, 170000, 'Virtual Account Mandiri', '8950808560002', 'paid', date('Y-m-d H:i:s')]);
$stmtPay->execute(['booking', 3, 3, 300000, 'Virtual Account BNI', '8277008560003', 'unpaid', null]);

$pdo->exec("INSERT INTO admin_logs (admin_id, module, action) VALUES (1, 'Venue', 'Mengelola Unggul Sport Center Malang (Futsal, Voli, Badminton & Basket dalam 1 Hall Utama)')");
$pdo->exec("INSERT INTO admin_logs (admin_id, module, action) VALUES (1, 'Turnamen', 'Menyetujui publikasi Elite Pro Championship (Basket - Half Round Robin + Playoff)')");

echo "<div style='font-family:sans-serif;max-width:640px;margin:40px auto;padding:28px;background:linear-gradient(135deg,#064E3B,#0F172A);color:#fff;border-radius:18px;'>
        <h2 style='margin-top:0;color:#34D399;'>Database SPORTSPACE Berhasil Diperbarui!</h2>
        <p style='color:#E2E8F0;'>Akun Participant <strong>Ferdinand Henry</strong>, tim <strong>Kaltim Elite</strong>, dan turnamen basket <strong>Elite Pro Championship</strong> (9 tim × 12 pemain) siap digunakan.</p>
        <a href='index.php' style='display:inline-block;margin-top:12px;padding:12px 20px;background:#10B981;color:#052E16;text-decoration:none;border-radius:10px;font-weight:800;'>Buka Beranda SPORTSPACE →</a>
      </div>";