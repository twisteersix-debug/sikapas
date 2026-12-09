<?php
// ============================================================
//  CONTOH config.local.php — salin file ini menjadi
//  includes/config.local.php lalu isi kredensial database
//  server ini. File config.local.php TIDAK ikut repo/ZIP
//  (lihat .gitignore), jadi tidak tertimpa saat update.
// ============================================================

define('DB_HOST', 'sql104.infinityfree.com');   // host MySQL (BUKAN localhost)
define('DB_PORT', '3306');
define('DB_NAME', 'if0_43575047_sikapas');      // nama database
define('DB_USER', 'if0_43575047');              // username MySQL
define('DB_PASS', 'ISI_PASSWORD_MYSQL_DI_SINI');
