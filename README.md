# SIKAPAS.RIAU — Sistem Informasi Kepegawaian (Kanwil Riau, Kemenimipas)

Aplikasi web PHP native (tanpa framework) untuk mengelola data pegawai,
KGB, tunjangan, SLKS/SKP, pengingat pensiun, dokumen pegawai, dan arsip file
per satuan kerja.

## Cara Cepat (XAMPP / Lokal)

### 1. Persiapan
- Install XAMPP: https://www.apachefriends.org
- Pastikan Apache & MySQL sudah jalan (tombol Start di XAMPP Control Panel)

### 2. Salin File
```
Salin folder sikapas/ ke:
  C:\xampp\htdocs\sikapas\
```

### 3. Buat Database
- Buka browser → http://localhost/phpmyadmin
- Klik tab "Import" → pilih file **database.sql** → klik "Go"
  (file ini membuat database `sipaten_db` — nama lama yang dipertahankan
  supaya instalasi yang sudah ada tidak rusak; isinya sudah SIKAPAS v2.0)

### 4. Buat Akun Admin (WAJIB — tidak ada password default)
Repo ini publik, jadi **tidak ada akun/password default** di dalam kode.
Buat akun lewat terminal (bukan lewat browser):
```
cd C:\xampp\htdocs\sikapas
php bin/create-admin.php admin "PasswordKuat123"
```
Password minimal 8 karakter, wajib ada huruf dan angka.

### 5. Konfigurasi Database (bila bukan default XAMPP)
Edit file `includes/config.php`, atau isi environment variable
`MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`
(atau satu URL di `MYSQL_URL` — dipakai di Railway).

### 6. Buka Aplikasi
- Buka browser → http://localhost/sikapas
- Login dengan akun yang dibuat di langkah 4.

### Migrasi dari database v1.0
Database lama (dibuat dari `database.sql` v1.0) **tidak cocok** dengan kode
sekarang: tabel `activity_log`, `dokumen_pegawai`, `pengingat` belum ada,
begitu pula kolom `users.satker_id`, `users.pegawai_id`, kolom-kolom pegawai
(`no_telepon`, `email`, `tanggal_lahir`, `alamat`, `no_ktp`, `no_npwp`,
`no_taspen`, `foto`) dan kolom satker (`kode`, `alamat`). Jalankan sekali:
```
mysql -u root -p sipaten_db < migrations/001-v2-schema.sql
```
Lalu **reset password admin** (hash lama `Admin123!` tertulis di repo
publik v1.0, anggap sudah bocor):
```
php bin/create-admin.php admin "PasswordBaruYangKuat"
```

## Struktur Folder
```
sikapas/
├── index.php          ← Dashboard utama
├── login.php          ← Halaman login
├── logout.php         ← Proses logout
├── download.php       ← Unduh file (wajib login + cek satker)
├── database.sql       ← Skema v2.0 + data awal
├── migrations/        ← Migrasi v1.0 → v2.0
├── bin/
│   └── create-admin.php ← Buat/reset akun via CLI (bukan web)
├── includes/
│   ├── config.php     ← Konfigurasi DB, session, CSRF, helper
│   ├── layout.php     ← Sidebar + topbar
│   └── layout_close.php
├── api/
│   └── index.php      ← Semua endpoint API (CRUD)
└── uploads/
    ├── dokumen/       ← File dokumen pegawai (tidak bisa diakses langsung)
    └── foto/          ← Foto pegawai
```

## Fitur
| Modul | Fungsi |
|-------|--------|
| Dashboard | Statistik per satker (operator/viewer hanya satkernya) |
| Data Pegawai | CRUD pegawai + pencarian NIP/nama, foto |
| Pengingat Pensiun | Hitung otomatis dari tanggal lahir + 58 tahun |
| Dokumen Pegawai | Upload KTP/NPWP/TASPEN/dll per pegawai |
| Arsip File | Upload, download, hapus dokumen |
| Kenaikan Gaji | API siap (`api/index.php?module=kgb`) — **belum ada halaman UI** |
| Tunjangan | API siap (`module=tunjangan`) — **belum ada halaman UI** |
| SLKS/SKP | API siap (`module=slks`) — **belum ada halaman UI** |
| Kelola User | Admin: tambah/edit/hapus user + reset password acak |
| Log Aktivitas | Admin saja |

## Peran & Batas Akses
| Peran | Akses |
|-------|-------|
| admin | Semua satker |
| operator | Hanya satkernya; bisa tambah/edit, tidak bisa hapus pegawai |
| viewer | Hanya satkernya; baca saja |
| pegawai | Hanya satkernya (dipakai akun yang terhubung ke data pegawai) |

Operator/viewer **wajib** punya `satker_id`. Akun non-admin tanpa satker
tidak bisa melihat data apa pun (dulu celahnya: dianggap admin).

## Keamanan
- Password di-hash dengan bcrypt; tidak ada password default di repo.
  File sekali-pakai `reset.php`, `reset_password.php`, dan `setup_db.php`
  sudah **dihapus** — ketiganya dulu bisa diakses siapa saja tanpa login
  dan mereset password akun mana pun.
- Semua query pakai PDO prepared statement.
- Semua form POST memakai token CSRF; aksi tulis API wajib memakai header
  `X-Requested-With: XMLHttpRequest`.
- File upload tidak bisa diakses lewat URL langsung — hanya lewat
  `download.php` setelah login dan cek satker (lihat `uploads/.htaccess`
  dan `router.php`).
- Session cookie `httponly`, `SameSite=Lax`; error database tidak
  dibocorkan ke browser.
- Validasi upload: foto dicek MIME asli (JPG/PNG/WEBP, maks 2 MB),
  dokumen/arsip dicek ekstensi (maks 10 MB).

## Hosting Online (Railway)
1. Push repo ini ke GitHub, hubungkan ke Railway (builder Dockerfile).
2. Tambah service MySQL di Railway — variable `MYSQL_URL` / `MYSQLHOST`
   dst. terisi otomatis.
3. Import `database.sql` sekali via Railway MySQL console, lalu buat admin:
   `php bin/create-admin.php admin "PasswordKuat123"` (Railway shell).
4. Akses via domain Railway Anda.

## Teknologi
- **Backend**: PHP 8.2 (native, tanpa framework)
- **Database**: MySQL 5.7+ / MariaDB 10+
- **Frontend**: HTML5 + CSS3 + Vanilla JS (fetch API)
- **Web Server**: Apache (XAMPP) / Nginx / PHP built-in server via `router.php`
- **Autentikasi**: Session PHP + bcrypt password
