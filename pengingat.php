<?php
// SIKAPAS.RIAU — Pengingat Pensiun seluruh pegawai
// Tgl pensiun dihitung otomatis: tanggal lahir + 58 tahun (BUP).
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();

$sid = null;
if (!isAdmin()) {
    $s = $db->prepare("SELECT satker_id FROM users WHERE id=?");
    $s->execute([$_SESSION['user_id']]);
    $r = $s->fetch();
    $sid = ($r && $r['satker_id']) ? (int)$r['satker_id'] : -1;
}
$scopeKl = ($sid === null) ? '' : (($sid === -1) ? ' AND 1=0' : " AND p.satker_id=$sid");

$q        = trim($_GET['q'] ?? '');
$filter   = $_GET['filter'] ?? '';
$satkerId = (int)($_GET['satker_id'] ?? 0);
$tahun    = (int)($_GET['tahun'] ?? 0);
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 50;
$offset   = ($page - 1) * $perPage;

$where  = "p.tanggal_lahir IS NOT NULL$scopeKl";
$params = [];
if ($q !== '')     { $where .= " AND (p.nama LIKE ? OR p.nip LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($satkerId > 0) { $where .= " AND p.satker_id = ?"; $params[] = $satkerId; }
if ($tahun > 0)    { $where .= " AND YEAR(DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR)) = ?"; $params[] = $tahun; }
if ($filter === 'soon')      $where .= " AND DATEDIFF(DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR), CURDATE()) BETWEEN 0 AND 90";
elseif ($filter === 'year')  $where .= " AND DATEDIFF(DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR), CURDATE()) BETWEEN 0 AND 365";
elseif ($filter === 'lewat') $where .= " AND DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR) < CURDATE()";

$stmt = $db->prepare("SELECT COUNT(*) FROM pegawai p WHERE $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $db->prepare("
  SELECT p.id, p.nama, p.nip, p.jabatan, p.tanggal_lahir, s.nama AS satker,
         DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR) AS tgl_pensiun,
         DATEDIFF(DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR), CURDATE()) AS sisa_hari,
         TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) AS umur
  FROM pegawai p
  LEFT JOIN satker s ON s.id = p.satker_id
  WHERE $where
  ORDER BY tgl_pensiun ASC, p.nama ASC
  LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$stats = $db->query("
  SELECT COUNT(*) AS total,
    SUM(DATEDIFF(DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR), CURDATE()) BETWEEN 0 AND 90) AS soon,
    SUM(DATEDIFF(DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR), CURDATE()) BETWEEN 0 AND 365) AS year,
    SUM(DATE_ADD(p.tanggal_lahir, INTERVAL 58 YEAR) < CURDATE()) AS lewat
  FROM pegawai p WHERE p.tanggal_lahir IS NOT NULL$scopeKl")->fetch();

$satkers = $db->query("SELECT id, nama FROM satker ORDER BY nama")->fetchAll();
$tahunList = $db->query("SELECT DISTINCT YEAR(DATE_ADD(tanggal_lahir, INTERVAL 58 YEAR)) AS th
                         FROM pegawai WHERE tanggal_lahir IS NOT NULL ORDER BY th")->fetchAll();

$bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
function tglIndo($iso) { global $bulan; $p = explode('-', (string)$iso); return count($p)===3 ? (int)$p[2].' '.$bulan[(int)$p[1]].' '.$p[0] : $iso; }
function pageUrl($p) { $qs = $_GET; $qs['page'] = $p; return 'pengingat.php?' . http_build_query($qs); }

$pageTitle = 'Pengingat Pensiun';
$activeMenu = 'pengingat';
include 'includes/layout.php';
?>
<div class="page-header">
  <div class="page-header-left">
    <div class="ph-title"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>Pengingat Pensiun</div>
    <div class="ph-sub">Monitoring jadwal pensiun seluruh pegawai (BUP 58 tahun dari tanggal lahir)</div>
  </div>
</div>

<div class="stat-mini-row">
  <div class="stat-mini"><div class="stat-mini-icon si-blue"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div><div><div class="stat-mini-val"><?= number_format((int)$stats['total'],0,',','.') ?></div><div class="stat-mini-lbl">Total Pegawai Termonitor</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-red"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div><div><div class="stat-mini-val"><?= number_format((int)$stats['soon'],0,',','.') ?></div><div class="stat-mini-lbl">Pensiun ≤ 90 Hari</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-orange"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div><div><div class="stat-mini-val"><?= number_format((int)$stats['year'],0,',','.') ?></div><div class="stat-mini-lbl">Pensiun dalam 1 Tahun</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-green"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div><div><div class="stat-mini-val"><?= number_format((int)$stats['lewat'],0,',','.') ?></div><div class="stat-mini-lbl">Sudah Lewat BUP</div></div></div>
</div>

<div class="card" style="margin-bottom:16px">
  <div class="card-body" style="padding:12px 20px">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari nama / NIP..." class="form-control" style="flex:1;min-width:180px">
      <select name="satker_id" class="form-control" style="width:230px">
        <option value="">Semua Satker</option>
        <?php foreach ($satkers as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= $satkerId === (int)$s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="tahun" class="form-control" style="width:150px">
        <option value="">Semua Tahun</option>
        <?php foreach ($tahunList as $t): ?>
        <option value="<?= (int)$t['th'] ?>" <?= $tahun === (int)$t['th'] ? 'selected' : '' ?>>Pensiun <?= (int)$t['th'] ?></option>
        <?php endforeach; ?>
      </select>
      <select name="filter" class="form-control" style="width:200px">
        <option value="">Semua</option>
        <option value="soon" <?= $filter==='soon'?'selected':'' ?>>Pensiun ≤ 90 Hari</option>
        <option value="year" <?= $filter==='year'?'selected':'' ?>>Dalam 1 Tahun</option>
        <option value="lewat" <?= $filter==='lewat'?'selected':'' ?>>Sudah Lewat BUP</option>
      </select>
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="pengingat.php" class="btn btn-outline">Reset</a>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-head"><span class="card-title">Daftar Pengingat Pensiun (<?= number_format($total,0,',','.') ?> pegawai)</span></div>
  <div class="tbl-wrap">
    <table class="sikapas-tbl">
      <thead><tr><th>No</th><th>Nama Pegawai</th><th>NIP</th><th>Jabatan</th><th>Satker</th><th>Tanggal Lahir</th><th>Tgl Pensiun</th><th>Umur</th><th>Sisa</th><th>Status</th></tr></thead>
      <tbody>
        <?php if ($rows): ?>
        <?php foreach ($rows as $i => $r):
          $sisa = (int)$r['sisa_hari'];
          if ($sisa < 0)        { $bc = 'badge-gray';   $bt = 'Sudah Lewat BUP'; }
          elseif ($sisa <= 90)  { $bc = 'badge-red';    $bt = 'Sangat Dekat'; }
          elseif ($sisa <= 180) { $bc = 'badge-orange'; $bt = 'Dekat'; }
          elseif ($sisa <= 365) { $bc = 'badge-blue';   $bt = 'Dalam 1 Tahun'; }
          else                  { $bc = 'badge-green';  $bt = 'Masih Lama'; }
          if ($sisa >= 0) {
              $th = intdiv($sisa, 365); $bl = intdiv($sisa % 365, 30);
              $sisaTxt = $th > 0 ? "$th thn $bl bln" : ($bl > 0 ? "$bl bln " . ($sisa % 30) . " hari" : "$sisa hari");
          } else $sisaTxt = abs($sisa) . ' hari lalu';
        ?>
        <tr>
          <td style="color:var(--gray-400);font-size:12px"><?= $offset + $i + 1 ?></td>
          <td style="font-weight:600"><a href="profil_pegawai.php?id=<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['nama']) ?></a></td>
          <td style="font-family:monospace;font-size:12px"><?= htmlspecialchars($r['nip']) ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($r['jabatan'] ?: '-') ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($r['satker'] ?: '-') ?></td>
          <td style="white-space:nowrap;font-size:12px"><?= htmlspecialchars(tglIndo($r['tanggal_lahir'])) ?></td>
          <td style="white-space:nowrap;font-weight:600"><?= htmlspecialchars(tglIndo($r['tgl_pensiun'])) ?></td>
          <td><?= (int)$r['umur'] ?> tahun</td>
          <td style="font-weight:700;color:<?= $sisa<=90&&$sisa>=0?'var(--red)':($sisa<=365&&$sisa>=0?'var(--orange)':'var(--gray-600)') ?>"><?= $sisaTxt ?></td>
          <td><span class="badge <?= $bc ?>"><?= $bt ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php else: ?><tr><td colspan="10" class="loading">Tidak ada data pengingat pensiun</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;padding:12px 20px;flex-wrap:wrap">
    <span style="font-size:13px;color:var(--gray-600)">Menampilkan <?= $total ? $offset+1 : 0 ?>–<?= $offset + count($rows) ?> dari <?= number_format($total,0,',','.') ?> pegawai · Halaman <?= $page ?> dari <?= $pages ?></span>
    <span style="display:flex;gap:8px">
      <?php if ($page > 1): ?><a class="btn btn-outline" href="<?= htmlspecialchars(pageUrl($page-1)) ?>">← Sebelumnya</a><?php endif; ?>
      <?php if ($page < $pages): ?><a class="btn btn-outline" href="<?= htmlspecialchars(pageUrl($page+1)) ?>">Berikutnya →</a><?php endif; ?>
    </span>
  </div>
</div>
<?php include 'includes/layout_close.php'; ?>
