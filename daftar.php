<?php
// SIKAPAS.RIAU — Daftar Khusus (dari sheet Excel rekapitulasi)
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();

$KATEGORI = [
  'purnabakti'    => ['Daftar Purnabakti', 'Pegawai purnabakti per unit kerja', ['unit_kerja'=>'Unit Kerja']],
  'tenaga_medis'  => ['Tenaga Medis', 'Dokter, dokter gigi, perawat, dan bidan', ['kolom1'=>'Kelompok','jabatan'=>'Jabatan','pangkat'=>'Pangkat/Golongan','unit_kerja'=>'Unit Penugasan','keterangan'=>'Keterangan','kolom2'=>'Status']],
  'pejabat_kanwil'=> ['Pejabat Struktural', 'Pejabat Kanwil dan Kepala UPT', ['jabatan'=>'Jabatan / Unit','pangkat'=>'Pangkat/Golongan']],
  'jf_pkp'        => ['JF Pembina Keamanan', 'Jabatan Fungsional Pembina Keamanan Pemasyarakatan', ['jabatan'=>'Jabatan','pangkat'=>'Pangkat/Golongan','pendidikan'=>'Pendidikan','unit_kerja'=>'Unit Kerja','keterangan'=>'Keterangan']],
  'jf_pk'         => ['JF Pembimbing Kemasyarakatan', 'Jabatan Fungsional Pembimbing Kemasyarakatan', ['jabatan'=>'Jabatan','pangkat'=>'Pangkat/Golongan','pendidikan'=>'Pendidikan','unit_kerja'=>'Unit Kerja','keterangan'=>'Keterangan']],
  'perbantuan'    => ['Perbantuan', 'Pegawai perbantuan antar unit kerja', ['jabatan'=>'Jabatan','pangkat'=>'Pangkat','unit_kerja'=>'UPT Asal','kolom1'=>'UPT Perbantuan','kolom2'=>'Surat Perintah']],
  'operator_sdm'  => ['Operator SDM', 'Operator STAR ASN / SIMWAIPAS per UPT', ['unit_kerja'=>'Nama UPT','kolom1'=>'Hak Akses STAR ASN/SIMWAIPAS','kolom2'=>'PIC/Verifikator Zona']],
];
$kat = $_GET['kategori'] ?? 'purnabakti';
if (!isset($KATEGORI[$kat])) $kat = 'purnabakti';
[$judul, $sub, $kolom] = $KATEGORI[$kat];
$q = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM daftar_khusus WHERE kategori = ?";
$params = [$kat];
if ($q !== '') {
    $sql .= " AND (nama LIKE ? OR nip LIKE ? OR unit_kerja LIKE ? OR jabatan LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like);
}
$sql .= " ORDER BY unit_kerja, nama";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$showNip = in_array($kat, ['tenaga_medis','pejabat_kanwil','jf_pkp','jf_pk','perbantuan'], true);

$pageTitle  = $judul;
$activeMenu = 'daftar_' . $kat;
include 'includes/layout.php';
?>
<div class="page-header">
  <div>
    <div class="ph-title">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <?= htmlspecialchars($judul) ?>
    </div>
    <div class="ph-sub"><?= htmlspecialchars($sub) ?> — <?= count($rows) ?> data</div>
  </div>
</div>

<div class="card" style="margin-bottom:16px">
  <div class="card-body" style="padding:12px 20px">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap">
      <input type="hidden" name="kategori" value="<?= htmlspecialchars($kat) ?>">
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari nama / NIP / unit kerja..." class="form-control" style="flex:1;min-width:200px">
      <button class="btn btn-primary" type="submit">Cari</button>
      <?php if ($q !== ''): ?><a class="btn btn-outline" href="daftar.php?kategori=<?= htmlspecialchars($kat) ?>">Reset</a><?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="tbl-wrap">
    <table class="sikapas-tbl">
      <thead><tr>
        <th>No</th><th>Nama</th>
        <?php if ($showNip): ?><th>NIP</th><?php endif; ?>
        <?php foreach ($kolom as $label): ?><th><?= htmlspecialchars($label) ?></th><?php endforeach; ?>
      </tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="<?= 2 + ($showNip?1:0) + count($kolom) ?>" class="loading">Tidak ada data.</td></tr>
      <?php endif; ?>
      <?php $no = 1; foreach ($rows as $r): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><?= htmlspecialchars($r['nama']) ?></td>
          <?php if ($showNip): ?><td><?= htmlspecialchars($r['nip'] ?? '-') ?></td><?php endif; ?>
          <?php foreach (array_keys($kolom) as $k): ?>
          <td><?= htmlspecialchars($r[$k] ?: '-') ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include 'includes/layout_close.php'; ?>
