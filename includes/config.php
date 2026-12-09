<?php
// Halaman aplikasi jangan di-cache browser (menu/data selalu terbaru)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}
// ============================================================
//  SIPATEN — Konfigurasi Database & Session v2.0
// ============================================================

// Kredensial khusus server ini (mis. InfinityFree) dibaca dari
// includes/config.local.php kalau file itu ada. File tersebut
// TIDAK ikut repo/ZIP (lihat .gitignore + config.local.example.php),
// jadi tidak tertimpa saat update lewat ZIP. Kalau tidak ada,
// dipakai environment variable (Railway) atau nilai default di bawah.
if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

if (!defined('DB_HOST')) define('DB_HOST', getenv('MYSQLHOST')     ?: 'mysql.railway.internal');
if (!defined('DB_PORT')) define('DB_PORT', getenv('MYSQLPORT')     ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('MYSQLDATABASE') ?: 'railway');
if (!defined('DB_USER')) define('DB_USER', getenv('MYSQLUSER')     ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('MYSQLPASSWORD') ?: '');
define('DB_CHARSET', 'utf8mb4');
define('APP_NAME',   'SIKAPAS.RIAU');
define('APP_VERSION','2.1');
define('UPLOAD_DIR', __DIR__ . '/../uploads/dokumen/');
define('UPLOAD_MAX_MB', 10);
define('SESSION_LIFETIME', 3600 * 8);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $url = getenv('MYSQL_URL') ?: getenv('MYSQL_PUBLIC_URL') ?: '';
        if ($url) {
            $parsed = parse_url($url);
            $host   = $parsed['host'];
            $port   = $parsed['port'] ?? 3306;
            $dbname = ltrim($parsed['path'], '/');
            $user   = $parsed['user'];
            $pass   = $parsed['pass'];
        } else {
            $host   = DB_HOST;
            $port   = DB_PORT;
            $dbname = DB_NAME;
            $user   = DB_USER;
            $pass   = DB_PASS;
        }
        $dsn  = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
        $opts = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, $user, $pass, $opts);
        } catch (PDOException $e) {
            // Jangan bocorkan detail error DB (host/user/pesan driver)
            // ke browser — itu info buat penyerang. Detailnya ke log.
            error_log('SIKAPAS DB error: ' . $e->getMessage());
            http_response_code(500);
            die(json_encode(['success'=>false,'message'=>'Gagal terhubung ke database. Periksa konfigurasi.']));
        }
    }
    return $pdo;
}

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

function requireLogin(): void {
    startSession();
    if (empty($_SESSION['user_id'])) {
        if (isAjax()) {
            http_response_code(401);
            die(json_encode(['success'=>false,'message'=>'Sesi habis.']));
        }
        header('Location: login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        if (isAjax()) {
            http_response_code(403);
            die(json_encode(['success'=>false,'message'=>'Hanya admin.']));
        }
        header('Location: index.php');
        exit;
    }
}

function requireOperator(): void {
    requireLogin();
    if (isViewer()) {
        if (isAjax()) {
            http_response_code(403);
            die(json_encode(['success'=>false,'message'=>'Akses ditolak.']));
        }
        header('Location: index.php');
        exit;
    }
}

function currentUser(): array  { return $_SESSION['user'] ?? []; }
function isAdmin(): bool       { return ($_SESSION['user']['role'] ?? '') === 'admin'; }
function isOperator(): bool    { return ($_SESSION['user']['role'] ?? '') === 'operator'; }
function isViewer(): bool      { return ($_SESSION['user']['role'] ?? '') === 'viewer'; }
function isPegawai(): bool     { return ($_SESSION['user']['role'] ?? '') === 'pegawai'; }
function canEdit(): bool       { return isAdmin() || isOperator(); }
function isAjax(): bool        { return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'; }

function jsonResponse(bool $ok, string $msg, array $data=[]): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success'=>$ok,'message'=>$msg], $data));
    exit;
}


// ── CSRF: token per sesi, dipakai semua form POST & aksi tulis ──
// Token dicek dengan hash_equals (timing-safe). Form biasa pakai
// csrf_field(), API fetch pakai header X-Requested-With (dicek
// di api/index.php) karena JSON tidak membawa form field.
function csrf_token(): string {
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
function validateCsrf(): void {
    startSession();
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || $sent === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(403);
        die('Akses ditolak: token keamanan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

function sanitize(string $v): string { return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8'); }
function formatRupiah(float $n): string { return 'Rp '.number_format($n,0,',','.'); }

// Log aktivitas
function logActivity(string $aksi, string $modul, string $detail = ''): void {
    try {
        $db = getDB();
        $uid  = $_SESSION['user_id'] ?? null;
        $nama = $_SESSION['user']['nama'] ?? 'System';
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '';
        $db->prepare("INSERT INTO activity_log (user_id, user_nama, aksi, modul, detail, ip_address) VALUES (?,?,?,?,?,?)")
           ->execute([$uid, $nama, $aksi, $modul, $detail, $ip]);
    } catch (Exception $e) {
        // silent fail
    }
}
