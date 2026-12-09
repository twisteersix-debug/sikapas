<?php
// SIKAPAS.RIAU — Mutasi Pegawai antar Satker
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
$msg = ''; $msgType = 'success';

// ── Proses mutasi ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'mutasi') {
    validateCsrf();
    if (!canEdit()) { $msg = 'Akses ditolak.'; $msgType = 'error'; }
    else {
        $pegawaiId = (int)($_POST['pegawai_id'] ?? 0);
        $tujuanId  = (int)($_POST['satker_tujuan_id'] ?? 0);
        $tgl       = $_POST['tgl_mutasi'] ?? date('Y-m-d');
        $nomorSk   = trim($_POST['nomor_sk'] ?? '') ?: null;
        $ket       = trim($_POST['keterangan'] ?? '') ?: null;

        $s = $db->prepare("SELECT p.id, p.nama, p.satker_id, s.nama AS satker_nama
                           FROM pegawai p LEFT JOIN satker s ON s.id=p.satker_id WHERE p.id=?");
        $s->execute([$pegawaiId]);
        $peg = $s->fetch();
        $t = $db->prepare("SELECT nama FROM satker WHERE id=?");
        $t->execute([$tujuanId]);
        $tujuan = $t->fetch();

        if (!$peg)            { $msg = 'Pegawai tidak ditemukan.'; $msgType = 'error'; }
        elseif (!$tujuan)     { $msg = 'Satker tujuan tidak valid.'; $msgType = 'error'; }
        elseif ((int)$peg['satker_id'] === $tujuanId) { $msg = 'Satker tujuan sama dengan satker asal.'; $msgType = 'error'; }
        elseif ($scope !== null && (int)$peg['satker_id'] !== $scope) { $msg = 'Anda hanya bisa memutasi pegawai dari satker Anda.'; $msgType = 'error'; }
        elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) { $msg = 'Tanggal mutasi tidak valid.'; $msgType = 'error'; }
        else {
            $db->beginTransaction();
            try {
                $db->prepare("INSERT INTO mutasi (pegawai_id, satker_asal_id, satker_tujuan_id, tgl_mutasi, nomor_sk, keterangan, created_by)
                              VALUES (?,?,?,?,?,?,?)")
                   ->execute([$pegawaiId, $peg['satker_id'] ?: null, $tujuanId, $tgl, $nomorSk, $ket, $_SESSION['user_id'] ?? null]);
                $db->prepare("UPDATE pegawai SET satker_id=? WHERE id=?")->execute([$tujuanId, $pegawaiId]);
                $db->commit();
                logActivity('mutasi', 'pegawai', "{$peg['nama']} : {$peg['satker_nama']} -> {$tujuan['nama']}");
                $msg = "Mutasi berhasil: {$peg['nama']} pindah dari {$peg['satker_nama']} ke {$tujuan['nama']}.";
            } catch (Exception $e) {
                $db->rollBack();
                $msg = 'Gagal menyimpan mutasi.'; $msgType = 'error';
            }
        }
    }
}

// ── Batalkan mutasi (admin): kembalikan ke satker asal ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'batal') {
    validateCsrf();
    if (!isAdmin()) { $msg = 'Hanya admin yang bisa membatalkan mutasi.'; $msgType = 'error'; }
    else {
        $mid = (int)($_POST['mutasi_id'] ?? 0);
        $s = $db->prepare("SELECT m.*, p.nama FROM mutasi m JOIN pegawai p ON p.id=m.pegawai_id WHERE m.id=?");
        $s->execute([$mid]);
        $m = $s->fetch();
        if ($m) {
            $db->beginTransaction();
            try {
                $db->prepare("UPDATE pegawai SET satker_id=? WHERE id=?")->execute([$m['satker_asal_id'], $m['pegawai_id']]);
                $db->prepare("DELETE FROM mutasi WHERE id=?")->execute([$mid]);
                $db->commit();
                logActivity('batal_mutasi', 'pegawai', $m['nama']);
                $msg = "Mutasi {$m['nama']} dibatalkan, kembali ke satker asal.";
            } catch (Exception $e) { $db->rollBack(); $msg = 'Gagal membatalkan mutasi.'; $msgType = 'error'; }
        }
    }
}

$satkers = $db->query("SELECT id, nama FROM satker ORDER BY nama")->fetchAll();

// Pegawai terpilih (dari pencarian)
$pegawaiPilih = null;
if (!empty($_GET['pegawai_id'])) {
    $s = $db->prepare("SELECT p.id, p.nama, p.nip, p.jabatan, s.nama AS satker_nama
                       FROM pegawai p LEFT JOIN satker s ON s.id=p.satker_id WHERE p.id=?");
    $s->execute([(int)$_GET['pegawai_id']]);
    $pegawaiPilih = $s->fetch() ?: null;
}
// Hasil pencarian pegawai
$q = trim($_GET['q'] ?? '');
$hasilCari = [];
if ($q !== '' && !$pegawaiPilih) {
    $scopeKl = ($scope === null) ? '' : ' AND p.satker_id = ' . (int)$scope;
    $s = $db->prepare("SELECT p.id, p.nama, p.nip, p.jabatan, s.nama AS satker_nama
                       FROM pegawai p LEFT JOIN satker s ON s.id=p.satker_id
                       WHERE (p.nama LIKE ? OR p.nip LIKE ?)$scopeKl ORDER BY p.nama LIMIT 20");
    $like = "%$q%";
    $s->execute([$like, $like]);
    $hasilCari = $s->fetchAll();
}

// Riwayat mutasi
$scopeKl = ($scope === null) ? '' : ' WHERE (m.satker_asal_id = ' . (int)$scope . ' OR m.satker_tujuan_id = ' . (int)$scope . ')';
$riwayat = $db->query("
  SELECT m.id, m.tgl_mutasi, m.nomor_sk, m.keterangan, p.nama, p.nip,
         sa.nama AS asal, st.nama AS tujuan
  FROM mutasi m
  JOIN pegawai p ON p.id = m.pegawai_id
  LEFT JOIN satker sa ON sa.id = m.satker_asal_id
  LEFT JOIN satker st ON st.id = m.satker_tujuan_id
  $scopeKl
  ORDER BY m.tgl_mutasi DESC, m.id DESC LIMIT 100
")->fetchAll();

$bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
function tglIndo($iso) { global $bulan; $p = explode('-', (string)$iso); return count($p)===3 ? (int)$p[2].' '.$bulan[(int)$p[1]].' '.$p[0] : $iso; }

$pageTitle  = 'Mutasi Pegawai';
$activeMenu = 'mutasi';
include 'includes/layout.php';
?>
<div class="page-header">
  <div>
    <div class="ph-title">
      <svg viewBox="0 0 24 24"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
      Mutasi Pegawai
    </div>
    <div class="ph-sub">Perpindahan pegawai antar satker — data pegawai otomatis pindah ke satker tujuan</div>
  </div>
</div>

<?php if ($msg): ?>
<div class="card" style="margin-bottom:16px;border-left:4px solid <?= $msgType==='error' ? '#dc2626' : '#16a34a' ?>">
  <div class="card-body" style="padding:14px 20px"><?= htmlspecialchars($msg) ?></div>
</div>
<?php endif; ?>

<?php if (canEdit()): ?>
<div class="card" style="margin-bottom:16px">
  <div class="card-head"><span class="card-title">Proses Mutasi Baru</span></div>
  <div class="card-body" style="padding:16px 20px">
    <?php if (!$pegawaiPilih): ?>
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap">
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari nama / NIP pegawai yang akan dimutasi..." class="form-control" style="flex:1;min-width:220px">
      <button class="btn btn-primary" type="submit">Cari Pegawai</button>
    </form>
    <?php if ($q !== ''): ?>
      <?php if (!$hasilCari): ?><p style="margin-top:12px;color:var(--gray-600)">Tidak ditemukan pegawai dengan kata kunci itu.</p><?php endif; ?>
      <?php foreach ($hasilCari as $h): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--gray-200)">
        <div><strong><?= htmlspecialchars($h['nama']) ?></strong><br>
        <small style="color:var(--gray-600)"><?= htmlspecialchars($h['nip']) ?> · <?= htmlspecialchars($h['jabatan'] ?: '-') ?> · <?= htmlspecialchars($h['satker_nama'] ?: '-') ?></small></div>
        <a class="btn btn-outline" href="mutasi.php?pegawai_id=<?= (int)$h['id'] ?>">Pilih</a>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
    <?php else: ?>
    <div style="margin-bottom:14px">
      <strong><?= htmlspecialchars($pegawaiPilih['nama']) ?></strong><br>
      <small style="color:var(--gray-600)"><?= htmlspecialchars($pegawaiPilih['nip']) ?> · <?= htmlspecialchars($pegawaiPilih['jabatan'] ?: '-') ?><br>
      Satker asal: <strong><?= htmlspecialchars($pegawaiPilih['satker_nama'] ?: '-') ?></strong></small>
      <a href="mutasi.php" style="margin-left:10px;font-size:13px">Ganti pegawai</a>
    </div>
    <form method="POST" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="mutasi">
      <input type="hidden" name="pegawai_id" value="<?= (int)$pegawaiPilih['id'] ?>">
      <div>
        <label class="form-label">Satker Tujuan *</label>
        <select name="satker_tujuan_id" class="form-control" required>
          <option value="">— Pilih Satker Tujuan —</option>
          <?php foreach ($satkers as $s): ?>
          <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label">Tanggal Mutasi *</label>
        <input type="date" name="tgl_mutasi" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div>
        <label class="form-label">Nomor SK</label>
        <input type="text" name="nomor_sk" class="form-control" placeholder="Nomor SK mutasi">
      </div>
      <div>
        <label class="form-label">Keterangan</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Alasan / catatan">
      </div>
      <div style="align-self:end">
        <button class="btn btn-primary" type="submit" onclick="return confirm('Proses mutasi pegawai ini ke satker tujuan?')">Proses Mutasi</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-head"><span class="card-title">Riwayat Mutasi (<?= count($riwayat) ?>)</span></div>
  <div class="tbl-wrap">
    <table class="sikapas-tbl">
      <thead><tr><th>No</th><th>Tanggal</th><th>Nama Pegawai</th><th>NIP</th><th>Satker Asal</th><th>Satker Tujuan</th><th>Nomor SK</th><th>Keterangan</th><?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody>
      <?php if (!$riwayat): ?><tr><td colspan="9" class="loading">Belum ada riwayat mutasi.</td></tr><?php endif; ?>
      <?php $no = 1; foreach ($riwayat as $r): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td style="white-space:nowrap"><?= htmlspecialchars(tglIndo($r['tgl_mutasi'])) ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($r['nama']) ?></td>
          <td style="font-family:monospace;font-size:12px"><?= htmlspecialchars($r['nip']) ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($r['asal'] ?: '-') ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($r['tujuan'] ?: '-') ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($r['nomor_sk'] ?: '-') ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($r['keterangan'] ?: '-') ?></td>
          <?php if (isAdmin()): ?>
          <td>
            <form method="POST" onsubmit="return confirm('Batalkan mutasi ini? Pegawai kembali ke satker asal.')">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="batal">
              <input type="hidden" name="mutasi_id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Batalkan</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include 'includes/layout_close.php'; ?>
