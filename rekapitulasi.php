<?php
// SIKAPAS.RIAU — Rekapitulasi Pegawai per Satker
// Meniru sheet REKAPITULASI: total, jenis kelamin, pendidikan, jenis jabatan.
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();

function userSatkerId(): ?int {
    global $db;
    if (isAdmin()) return null;
    $s = $db->prepare("SELECT satker_id FROM users WHERE id=?");
    $s->execute([$_SESSION['user_id']]);
    $r = $s->fetch();
    return ($r && $r['satker_id']) ? (int)$r['satker_id'] : -1;
}
$scope = userSatkerId();
$where = ($scope === null) ? '' : 'WHERE s.id = ' . (int)$scope;

$rows = $db->query("
  SELECT s.id, s.nama,
    COUNT(p.id) AS total,
    SUM(p.jenis_kelamin='Laki-Laki') AS laki,
    SUM(p.jenis_kelamin='Perempuan') AS perempuan,
    SUM(p.pendidikan LIKE '%MAGISTER%' OR p.pendidikan LIKE '%Magister%') AS magister,
    SUM(p.pendidikan='S1-PROFESI') AS profesi,
    SUM(p.pendidikan='S-1') AS s1,
    SUM(p.pendidikan LIKE 'Diploma/Sarjana%') AS diploma_s1,
    SUM(p.pendidikan='Diploma-3') AS d3,
    SUM(p.pendidikan='SLTA') AS slta,
    SUM(p.jenis_jabatan='ESELON II.a') AS es2a,
    SUM(p.jenis_jabatan='ESELON III.a') AS es3a,
    SUM(p.jenis_jabatan='ESELON III.b') AS es3b,
    SUM(p.jenis_jabatan='ESELON IV.a') AS es4a,
    SUM(p.jenis_jabatan='ESELON IV.b') AS es4b,
    SUM(p.jenis_jabatan='ESELON V.a') AS es5a,
    SUM(p.jenis_jabatan='FUNGSIONAL') AS fungsional,
    SUM(p.jenis_jabatan='PELAKSANA') AS pelaksana
  FROM satker s LEFT JOIN pegawai p ON p.satker_id = s.id
  $where
  GROUP BY s.id, s.nama
  ORDER BY (s.kode='KANWIL') DESC, total DESC
")->fetchAll();

$tot = ['total'=>0,'laki'=>0,'perempuan'=>0,'fungsional'=>0,'pelaksana'=>0];
foreach ($rows as $r) foreach ($tot as $k => $_) $tot[$k] += (int)$r[$k];
$eselon = 0;
foreach ($rows as $r) $eselon += (int)$r['es2a']+(int)$r['es3a']+(int)$r['es3b']+(int)$r['es4a']+(int)$r['es4b']+(int)$r['es5a'];

$pageTitle  = 'Rekapitulasi Pegawai';
$activeMenu = 'rekapitulasi';
include 'includes/layout.php';
?>
<div class="page-header">
  <div>
    <div class="ph-title">
      <svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      Rekapitulasi Pegawai
    </div>
    <div class="ph-sub">Jenis kelamin, pendidikan, dan jenis jabatan per unit kerja — Kanwil Ditjenpas Riau</div>
  </div>
</div>

<div class="stat-mini-row">
  <div class="stat-mini"><div class="stat-mini-icon si-blue"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div><div><div class="stat-mini-val"><?= number_format($tot['total'],0,',','.') ?></div><div class="stat-mini-lbl">Total Pegawai</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-green"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg></div><div><div class="stat-mini-val"><?= number_format($tot['laki'],0,',','.') ?> / <?= number_format($tot['perempuan'],0,',','.') ?></div><div class="stat-mini-lbl">Laki-laki / Perempuan</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-orange"><svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div><div><div class="stat-mini-val"><?= number_format($eselon,0,',','.') ?></div><div class="stat-mini-lbl">Pejabat Eselon</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-blue"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg></div><div><div class="stat-mini-val"><?= number_format($tot['fungsional'],0,',','.') ?> / <?= number_format($tot['pelaksana'],0,',','.') ?></div><div class="stat-mini-lbl">Fungsional / Pelaksana</div></div></div>
</div>

<div class="card">
  <div class="card-head"><span class="card-title">Rekapitulasi per Unit Kerja (<?= count($rows) ?> satker)</span></div>
  <div class="tbl-wrap">
    <table class="sikapas-tbl">
      <thead>
        <tr>
          <th rowspan="2">No</th><th rowspan="2">Unit Kerja</th><th rowspan="2">Jumlah</th>
          <th colspan="2">Jenis Kelamin</th>
          <th colspan="6">Pendidikan Terakhir</th>
          <th colspan="8">Jenis Jabatan</th>
        </tr>
        <tr>
          <th>L</th><th>P</th>
          <th>Magister</th><th>S1-Profesi</th><th>S-1</th><th>Diploma/S1</th><th>D-3</th><th>SLTA</th>
          <th>II.a</th><th>III.a</th><th>III.b</th><th>IV.a</th><th>IV.b</th><th>V.a</th><th>Fungsional</th><th>Pelaksana</th>
        </tr>
      </thead>
      <tbody>
      <?php $no = 1; $sum = []; foreach ($rows as $r): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><a href="pegawai_satker.php"><?= htmlspecialchars($r['nama']) ?></a></td>
          <?php foreach (['total','laki','perempuan','magister','profesi','s1','diploma_s1','d3','slta','es2a','es3a','es3b','es4a','es4b','es5a','fungsional','pelaksana'] as $k): $sum[$k] = ($sum[$k] ?? 0) + (int)$r[$k]; ?>
          <td><?= (int)$r[$k] ?: '-' ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
        <tr style="font-weight:700">
          <td colspan="2">TOTAL</td>
          <?php foreach (['total','laki','perempuan','magister','profesi','s1','diploma_s1','d3','slta','es2a','es3a','es3b','es4a','es4b','es5a','fungsional','pelaksana'] as $k): ?>
          <td><?= number_format($sum[$k] ?? 0,0,',','.') ?></td>
          <?php endforeach; ?>
        </tr>
      </tbody>
    </table>
  </div>
</div>
<?php include 'includes/layout_close.php'; ?>
