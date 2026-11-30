<?php
// ============================================================
//  SIKAPAS.RIAU — Buat / reset akun admin via CLI saja
//  Pengganti reset.php, reset_password.php, dan setup_db.php
//  yang dulu bisa diakses siapa saja lewat browser.
//
//  Cara pakai (dari folder repo):
//      php bin/create-admin.php admin "PasswordKuat123"
//      php bin/create-admin.php operator1 "PasswordKuat123" operator 2
//
//  Argumen: username password [role] [satker_id]
//  - role default: admin
//  - kalau username sudah ada, password-nya di-update
//  - minimal 8 karakter, wajib ada huruf + angka
// ============================================================

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Hanya bisa dijalankan dari terminal (CLI).');
}

require_once __DIR__ . '/../includes/config.php';

$username = $argv[1] ?? '';
$password = $argv[2] ?? '';
$role     = $argv[3] ?? 'admin';
$satkerId = isset($argv[4]) && $argv[4] !== '' ? (int)$argv[4] : null;

if ($username === '' || $password === '') {
    fwrite(STDERR, "Pakai: php bin/create-admin.php <username> <password> [role] [satker_id]\n");
    exit(1);
}
if (!in_array($role, ['admin', 'operator', 'viewer', 'pegawai'], true)) {
    fwrite(STDERR, "Role tidak valid: admin | operator | viewer | pegawai\n");
    exit(1);
}
if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    fwrite(STDERR, "Password minimal 8 karakter, wajib ada huruf dan angka.\n");
    exit(1);
}
if ($role !== 'admin' && $satkerId === null) {
    fwrite(STDERR, "Role $role wajib punya satker_id (argumen ke-4).\n");
    exit(1);
}

$db = getDB();
$hash = password_hash($password, PASSWORD_BCRYPT);

$cek = $db->prepare("SELECT id FROM users WHERE username = ?");
$cek->execute([$username]);
if ($cek->fetch()) {
    $db->prepare("UPDATE users SET password = ?, role = ?, satker_id = ? WHERE username = ?")
       ->execute([$hash, $role, $satkerId, $username]);
    echo "Password user '$username' berhasil di-update (role: $role).\n";
} else {
    $nama = ucfirst($username);
    $db->prepare("INSERT INTO users (nama, username, password, role, satker_id) VALUES (?,?,?,?,?)")
       ->execute([$nama, $username, $hash, $role, $satkerId]);
    echo "User '$username' berhasil dibuat (role: $role).\n";
}
echo "Login di login.php dengan username tersebut.\n";
