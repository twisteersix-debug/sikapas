<?php
// ============================================================
//  SIKAPAS.RIAU — Unduh file lewat login (bukan URL langsung)
//  Dulu semua file di uploads/ bisa diunduh siapa saja tanpa
//  login, cukup menebak URL-nya (mis. uploads/dokumen/KTP.pdf).
//  Sekarang router.php + uploads/.htaccess memblokir akses
//  langsung ke uploads/, dan file hanya keluar lewat sini,
//  setelah requireLogin + cek satker.
// ============================================================
require_once 'includes/config.php';
requireLogin();

$db  = getDB();
$uid = $_SESSION['user_id'];
$type = $_GET['type'] ?? '';
$id   = (int)($_GET['id'] ?? 0);
if ($id <= 0 || !in_array($type, ['arsip', 'dokumen', 'foto'], true)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

// Satker user (null = admin). Non-admin tanpa satker = tolak.
$satkerId = null;
if (!isAdmin()) {
    $s = $db->prepare("SELECT satker_id FROM users WHERE id=?");
    $s->execute([$uid]);
    $r = $s->fetch();
    $satkerId = ($r && $r['satker_id']) ? (int)$r['satker_id'] : -1;
}

$path = '';
$nama = '';
if ($type === 'arsip') {
    // Arsip bersifat global antar satker (tidak terikat pegawai).
    $st = $db->prepare("SELECT path_file, nama_file FROM arsip WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) { http_response_code(404); exit('File tidak ditemukan.'); }
    $path = $row['path_file'];
    $nama = $row['nama_file'];
} elseif ($type === 'dokumen') {
    $st = $db->prepare("SELECT d.path_file, d.nama_file, p.satker_id FROM dokumen_pegawai d JOIN pegawai p ON p.id=d.pegawai_id WHERE d.id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) { http_response_code(404); exit('File tidak ditemukan.'); }
    if ($satkerId !== null && (int)$row['satker_id'] !== $satkerId) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    $path = $row['path_file'];
    $nama = $row['nama_file'];
} else { // foto pegawai
    $st = $db->prepare("SELECT foto, satker_id FROM pegawai WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row || empty($row['foto'])) { http_response_code(404); exit('File tidak ditemukan.'); }
    if ($satkerId !== null && (int)$row['satker_id'] !== $satkerId) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    $path = $row['foto'];
    $nama = basename($row['foto']);
}

// Path harus benar-benar di dalam folder uploads (cegah ../ traversal
// lewat isi database yang sudah dirusak).
$base = realpath(__DIR__ . '/uploads');
$full = realpath(__DIR__ . '/' . $path);
if ($full === false || $base === false || strncmp($full, $base, strlen($base)) !== 0 || !is_file($full)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$mime = mime_content_type($full) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $nama) . '"');
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;
