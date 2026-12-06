<?php
/**
 * API Catatan Gurun — akun & sinkronisasi data.
 * Satu file, tanpa library. Tabel dibuat otomatis saat pertama dipanggil.
 *
 *   GET  ?a=me        → data akun yang sedang masuk
 *   POST ?a=register  → {name,email,password}
 *   POST ?a=login     → {email,password}
 *   POST ?a=logout
 *   POST ?a=password  → {old,new}
 *   GET  ?a=pull      → {rev,data}
 *   POST ?a=push      → {baseRev,data}  (409 jika data di server lebih baru)
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

const TOKEN_COOKIE = 'cg_token';
const TOKEN_DAYS   = 90;
const MAX_DATA     = 4 * 1024 * 1024;   // 4 MB data per akun
const MAX_FAILS    = 8;                 // percobaan login gagal per email per 15 menit
const MAX_FAILS_IP = 30;                // percobaan login gagal per IP per 15 menit

function out(int $code, array $body = []): never {
  http_response_code($code);
  echo json_encode($body, JSON_UNESCAPED_UNICODE);
  exit;
}

$cfgFile = __DIR__ . '/config.php';
if (!is_file($cfgFile)) out(500, ['error' => 'config.php belum dibuat. Salin config.sample.php menjadi config.php.']);
$cfg = require $cfgFile;

try {
  $db = new PDO(
    "mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset=utf8mb4",
    $cfg['db_user'], $cfg['db_pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
  );
} catch (Throwable $e) {
  out(500, ['error' => 'Tidak bisa terhubung ke database. Periksa isi config.php.']);
}

$db->exec("CREATE TABLE IF NOT EXISTS cg_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  pass VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS cg_tokens (
  hash CHAR(64) PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  INDEX (user_id),
  FOREIGN KEY (user_id) REFERENCES cg_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS cg_data (
  user_id INT UNSIGNED PRIMARY KEY,
  rev INT UNSIGNED NOT NULL DEFAULT 0,
  data LONGTEXT NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES cg_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS cg_fails (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  email VARCHAR(190) NOT NULL,
  at DATETIME NOT NULL,
  INDEX (ip, at), INDEX (email, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['a'] ?? '';

// Perlindungan CSRF: setiap POST wajib membawa header khusus, yang tidak bisa dikirim situs lain.
if ($method === 'POST' && ($_SERVER['HTTP_X_APP'] ?? '') !== 'catatan-gurun') out(403, ['error' => 'Permintaan ditolak.']);

function input(bool $assoc = true): array|object {
  $raw = file_get_contents('php://input', false, null, 0, MAX_DATA + 1024) ?: '';
  if (strlen($raw) > MAX_DATA) out(413, ['error' => 'Data terlalu besar.']);
  $j = json_decode($raw, $assoc);
  return (is_array($j) || is_object($j)) ? $j : [];
}
function now(): string { return gmdate('Y-m-d H:i:s'); }
function isHttps(): bool {
  return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}
function setTokenCookie(string $value, int $expires): void {
  setcookie(TOKEN_COOKIE, $value, [
    'expires' => $expires, 'path' => '/', 'secure' => isHttps(), 'httponly' => true, 'samesite' => 'Lax',
  ]);
}
function startSession(PDO $db, int $userId): void {
  $token = bin2hex(random_bytes(32));
  $exp = time() + TOKEN_DAYS * 86400;
  $db->prepare('INSERT INTO cg_tokens (hash,user_id,expires_at) VALUES (?,?,?)')
     ->execute([hash('sha256', $token), $userId, gmdate('Y-m-d H:i:s', $exp)]);
  $db->prepare('DELETE FROM cg_tokens WHERE user_id=? AND expires_at<?')->execute([$userId, now()]);
  setTokenCookie($token, $exp);
}
function currentUser(PDO $db): ?array {
  $t = $_COOKIE[TOKEN_COOKIE] ?? '';
  if (!preg_match('/^[a-f0-9]{64}$/', $t)) return null;
  $st = $db->prepare('SELECT u.id,u.name,u.email FROM cg_tokens t JOIN cg_users u ON u.id=t.user_id WHERE t.hash=? AND t.expires_at>?');
  $st->execute([hash('sha256', $t), now()]);
  return $st->fetch() ?: null;
}
function requireUser(PDO $db): array {
  return currentUser($db) ?? out(401, ['error' => 'Belum masuk.']);
}
function publicUser(array $u): array { return ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email']]; }
function clientIp(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }

switch ("$method $action") {

  case 'GET me':
    out(200, ['user' => publicUser(requireUser($db)), 'allowRegister' => (bool)$cfg['allow_register']]);

  case 'GET status': // dipakai layar login: apakah pendaftaran dibuka?
    out(200, ['allowRegister' => (bool)$cfg['allow_register']]);

  case 'POST register': {
    if (!$cfg['allow_register']) out(403, ['error' => 'Pendaftaran akun baru sedang ditutup.']);
    $in = input();
    $name = trim((string)($in['name'] ?? ''));
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $pass = (string)($in['password'] ?? '');
    if ($name === '' || mb_strlen($name) > 80) out(422, ['error' => 'Isi nama (maks. 80 huruf).']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) out(422, ['error' => 'Alamat email tidak valid.']);
    if (strlen($pass) < 8) out(422, ['error' => 'Password minimal 8 karakter.']);
    $st = $db->prepare('SELECT 1 FROM cg_users WHERE email=?'); $st->execute([$email]);
    if ($st->fetch()) out(409, ['error' => 'Email ini sudah terdaftar. Silakan masuk.']);
    $db->prepare('INSERT INTO cg_users (email,name,pass,created_at) VALUES (?,?,?,?)')
       ->execute([$email, $name, password_hash($pass, PASSWORD_DEFAULT), now()]);
    $id = (int)$db->lastInsertId();
    startSession($db, $id);
    out(201, ['user' => ['id' => $id, 'name' => $name, 'email' => $email]]);
  }

  case 'POST login': {
    $in = input();
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $pass = (string)($in['password'] ?? '');
    $since = gmdate('Y-m-d H:i:s', time() - 900);
    // batasi per email (8x) dan per IP (30x, longgar karena satu WiFi bisa dipakai banyak orang)
    $st = $db->prepare('SELECT SUM(email=?) e, SUM(ip=?) i FROM cg_fails WHERE at>? AND (email=? OR ip=?)');
    $st->execute([$email, clientIp(), $since, $email, clientIp()]);
    $f = $st->fetch();
    if ((int)$f['e'] >= MAX_FAILS || (int)$f['i'] >= MAX_FAILS_IP) out(429, ['error' => 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.']);
    $st = $db->prepare('SELECT * FROM cg_users WHERE email=?'); $st->execute([$email]);
    $u = $st->fetch();
    if (!$u || !password_verify($pass, $u['pass'])) {
      $db->prepare('INSERT INTO cg_fails (ip,email,at) VALUES (?,?,?)')->execute([clientIp(), $email, now()]);
      $db->prepare('DELETE FROM cg_fails WHERE at<?')->execute([gmdate('Y-m-d H:i:s', time() - 86400)]);
      out(401, ['error' => 'Email atau password salah.']);
    }
    if (password_needs_rehash($u['pass'], PASSWORD_DEFAULT)) {
      $db->prepare('UPDATE cg_users SET pass=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
    }
    startSession($db, (int)$u['id']);
    out(200, ['user' => publicUser($u)]);
  }

  case 'POST logout': {
    $t = $_COOKIE[TOKEN_COOKIE] ?? '';
    if ($t !== '') $db->prepare('DELETE FROM cg_tokens WHERE hash=?')->execute([hash('sha256', $t)]);
    setTokenCookie('', time() - 3600);
    out(200, ['ok' => true]);
  }

  case 'POST password': {
    $u = requireUser($db);
    $in = input();
    $st = $db->prepare('SELECT pass FROM cg_users WHERE id=?'); $st->execute([$u['id']]);
    if (!password_verify((string)($in['old'] ?? ''), $st->fetch()['pass'])) out(401, ['error' => 'Password lama salah.']);
    if (strlen((string)($in['new'] ?? '')) < 8) out(422, ['error' => 'Password baru minimal 8 karakter.']);
    $db->prepare('UPDATE cg_users SET pass=? WHERE id=?')->execute([password_hash((string)$in['new'], PASSWORD_DEFAULT), $u['id']]);
    // keluarkan perangkat lain, pertahankan sesi ini
    $db->prepare('DELETE FROM cg_tokens WHERE user_id=? AND hash<>?')->execute([$u['id'], hash('sha256', $_COOKIE[TOKEN_COOKIE] ?? '')]);
    out(200, ['ok' => true]);
  }

  case 'GET pull': {
    $u = requireUser($db);
    $st = $db->prepare('SELECT rev,data FROM cg_data WHERE user_id=?'); $st->execute([$u['id']]);
    $row = $st->fetch();
    out(200, ['rev' => $row ? (int)$row['rev'] : 0, 'data' => $row ? json_decode($row['data']) : null]);
  }

  case 'POST push': {
    $u = requireUser($db);
    $in = input(false);   // sebagai objek, agar {} tidak berubah menjadi []
    if (!is_object($in) || !isset($in->data) || !is_object($in->data)) out(422, ['error' => 'Data tidak valid.']);
    $base = (int)($in->baseRev ?? -1);
    $json = json_encode($in->data, JSON_UNESCAPED_UNICODE);
    $db->beginTransaction();
    $st = $db->prepare('SELECT rev,data FROM cg_data WHERE user_id=? FOR UPDATE'); $st->execute([$u['id']]);
    $row = $st->fetch();
    $cur = $row ? (int)$row['rev'] : 0;
    if ($base !== $cur) {
      $db->rollBack();
      out(409, ['rev' => $cur, 'data' => $row ? json_decode($row['data']) : null]);
    }
    if ($row) $db->prepare('UPDATE cg_data SET rev=?, data=?, updated_at=? WHERE user_id=?')->execute([$cur + 1, $json, now(), $u['id']]);
    else $db->prepare('INSERT INTO cg_data (user_id,rev,data,updated_at) VALUES (?,?,?,?)')->execute([$u['id'], 1, $json, now()]);
    $db->commit();
    out(200, ['rev' => $cur + 1]);
  }

  default:
    out(404, ['error' => 'Tidak ditemukan.']);
}
