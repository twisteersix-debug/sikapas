<?php
// Router untuk PHP built-in server (php -S ... router.php).
// Catatan: file .php di sini tetap dieksekusi server, jadi yang
// diblokir adalah file yang TIDAK BOLEH diakses langsung:
// uploads/ (hanya lewat download.php, cek login + satker),
// includes/, migrations/, bin/, database.sql, .env, .git.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$blockedPrefixes = ['/uploads/', '/includes/', '/migrations/', '/bin/', '/.git'];
foreach ($blockedPrefixes as $prefix) {
    if (str_starts_with($path, $prefix)) {
        http_response_code(404);
        echo "Not Found";
        exit;
    }
}
$blockedFiles = ['database.sql', '.env', '.gitignore', 'composer.json', 'composer.lock'];
if (in_array(basename($path), $blockedFiles, true)) {
    http_response_code(404);
    echo "Not Found";
    exit;
}

$file = __DIR__ . $path;

if ($path !== '/' && file_exists($file) && !is_dir($file)) {
    return false; // serve file langsung (aset publik: logo.png, dsb.)
}

// Default routing
if ($path === '/' || $path === '') {
    require __DIR__ . '/index.php';
} else {
    $phpFile = __DIR__ . $path;
    if (file_exists($phpFile)) {
        require $phpFile;
    } else {
        http_response_code(404);
        echo "Not Found";
    }
}
