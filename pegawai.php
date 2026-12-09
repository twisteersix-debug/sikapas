<?php
// ============================================================
//  SIKAPAS.RIAU — Semua Pegawai
//  File: pegawai.php
//  Data via api/index.php?module=pegawai (list/get/save/delete)
// ============================================================
require_once 'includes/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();

// Daftar satker untuk dropdown form.
// Admin: semua satker. Non-admin: hanya satker sendiri
// (API juga memaksa satker_id ke satker user saat menyimpan).
if (isAdmin()) {
    $satkers = $db->query("SELECT id, nama FROM satker ORDER BY nama")->fetchAll();
} else {
    $sq = $db->prepare("SELECT s.id, s.nama FROM users u JOIN satker s ON s.id = u.satker_id WHERE u.id = ?");
    $sq->execute([$_SESSION['user_id']]);
    $satkers = $sq->fetchAll();
}

$pageTitle  = 'Semua Pegawai';
$activeMenu = 'pegawai';
include 'includes/layout.php';
?>
<div class="page-header">
  <div>
    <div class="ph-title">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Semua Pegawai
    </div>
    <div class="ph-sub">Daftar seluruh pegawai<?= isAdmin() ? ' di semua satker' : '' ?></div>
  </div>
  <?php if (canEdit()): ?>
  <button class="btn btn-primary" onclick="openForm()">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Tambah Pegawai
  </button>
  <?php endif; ?>
</div>

<!-- Stat mini -->
<div class="stat-mini-row">
  <div class="stat-mini"><div class="stat-mini-icon si-blue"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div><div><div class="stat-mini-val" id="st-total">0</div><div class="stat-mini-lbl">Total Pegawai</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-green"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div><div><div class="stat-mini-val" id="st-aktif">0</div><div class="stat-mini-lbl">Aktif</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-orange"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div><div><div class="stat-mini-val" id="st-pensiun">0</div><div class="stat-mini-lbl">Pensiun</div></div></div>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:16px">
  <div class="card-body" style="padding:12px 20px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="text" id="f-q" placeholder="🔍 Cari nama / NIP / jabatan..." class="form-control" style="flex:1;min-width:180px" oninput="loadData(1)">
    <select id="f-satker" class="form-control" style="width:220px" onchange="loadData(1)">
      <option value="">Semua Satker</option>
      <?php foreach ($satkers as $s): ?>
      <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <select id="f-status" class="form-control" style="width:160px" onchange="loadData(1)">
      <option value="">Semua Status</option>
      <option value="Aktif">Aktif</option>
      <option value="Pensiun">Pensiun</option>
      <option value="Dalam Proses">Dalam Proses</option>
    </select>
    <button class="btn btn-outline" onclick="resetFilter()">Reset</button>
  </div>
</div>

<div class="card">
  <div class="card-head"><span class="card-title" id="list-title">Daftar Pegawai</span></div>
  <div class="tbl-wrap">
    <table class="sikapas-tbl">
      <thead><tr><th>No</th><th>Nama</th><th>NIP</th><th>Jabatan</th><th>Golongan</th><th>Satker</th><th>TMT PNS</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody id="tbody"><tr><td colspan="9" class="loading">Memuat data pegawai...</td></tr></tbody>
    </table>
  </div>
  <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;padding:12px 20px;flex-wrap:wrap">
    <span id="page-info" style="font-size:13px;color:var(--gray-600)"></span>
    <span style="display:flex;gap:8px">
      <button class="btn btn-outline" id="btn-prev" onclick="loadData(curPage-1)">← Sebelumnya</button>
      <button class="btn btn-outline" id="btn-next" onclick="loadData(curPage+1)">Berikutnya →</button>
    </span>
  </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal-overlay" id="modal-form" onclick="if(event.target===this)closeModal('modal-form')">
  <div class="modal">
    <div class="modal-head">
      <span class="modal-title" id="modal-title">➕ Tambah Pegawai</span>
      <button class="modal-close" onclick="closeModal('modal-form')">✕</button>
    </div>
    <form onsubmit="return saveData(event)">
      <div class="modal-body">
        <input type="hidden" id="m-id">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">NIP <span style="color:var(--red)">*</span></label>
            <input type="text" id="m-nip" class="form-control" placeholder="NIP pegawai" required>
          </div>
          <div class="form-group">
            <label class="form-label">Nama Lengkap <span style="color:var(--red)">*</span></label>
            <input type="text" id="m-nama" class="form-control" placeholder="Nama pegawai" required>
          </div>
          <div class="form-group">
            <label class="form-label">Jabatan</label>
            <input type="text" id="m-jabatan" class="form-control" placeholder="Jabatan">
          </div>
          <div class="form-group">
            <label class="form-label">Golongan</label>
            <input type="text" id="m-golongan" class="form-control" placeholder="Contoh: III/b">
          </div>
          <div class="form-group">
            <label class="form-label">Satker</label>
            <select id="m-satker" class="form-control">
              <option value="">— Pilih Satker —</option>
              <?php foreach ($satkers as $s): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">TMT PNS</label>
            <input type="date" id="m-tmt" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select id="m-status" class="form-control">
              <option value="Aktif">Aktif</option>
              <option value="Pensiun">Pensiun</option>
              <option value="Dalam Proses">Dalam Proses</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">No Telepon</label>
            <input type="text" id="m-telp" class="form-control" placeholder="No HP / telepon">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" id="m-email" class="form-control" placeholder="email@contoh.id">
          </div>
          <div class="form-group">
            <label class="form-label">Tanggal Lahir</label>
            <input type="date" id="m-lahir" class="form-control">
          </div>
          <div class="form-group full">
            <label class="form-label">Alamat</label>
            <input type="text" id="m-alamat" class="form-control" placeholder="Alamat domisili">
          </div>
          <div class="form-group">
            <label class="form-label">No KTP</label>
            <input type="text" id="m-ktp" class="form-control" placeholder="16 digit">
          </div>
          <div class="form-group">
            <label class="form-label">No NPWP</label>
            <input type="text" id="m-npwp" class="form-control" placeholder="NPWP">
          </div>
          <div class="form-group full">
            <label class="form-label">No TASPEN</label>
            <input type="text" id="m-taspen" class="form-control" placeholder="No TASPEN">
          </div>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-form')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
const API = 'api/index.php';
const canEdit = <?= canEdit() ? 'true' : 'false' ?>;
const isAdmin = <?= isAdmin() ? 'true' : 'false' ?>;
let rows = [];

const BULAN = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
function fmtDate(iso) {
  if (!iso) return '<span style="color:var(--gray-400)">—</span>';
  const p = String(iso).split('-');
  if (p.length < 3) return esc(iso);
  return `${parseInt(p[2], 10)} ${BULAN[parseInt(p[1], 10)] || ''} ${p[0]}`;
}
function statusBadge(st) {
  if (st === 'Aktif')        return '<span class="badge badge-green">Aktif</span>';
  if (st === 'Pensiun')      return '<span class="badge badge-gray">Pensiun</span>';
  if (st === 'Dalam Proses') return '<span class="badge badge-orange">Dalam Proses</span>';
  return '<span class="badge badge-gray">' + esc(st || '-') + '</span>';
}

let curPage = 1, totalPages = 1, totalRows = 0;
async function loadData(page = 1) {
  curPage = Math.max(1, page);
  const q = document.getElementById('f-q').value;
  const satker = document.getElementById('f-satker').value;
  const status = document.getElementById('f-status').value;
  const url = `${API}?module=pegawai&action=list&q=${encodeURIComponent(q)}&satker_id=${encodeURIComponent(satker)}&status=${encodeURIComponent(status)}&page=${curPage}&per_page=50`;
  try {
    const r = await fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
    const res = await r.json();
    if (!res.success) { showToast(res.message || 'Gagal memuat data', 'error'); return; }
    rows = res.data || [];
    totalRows = res.total || 0;
    totalPages = res.pages || 1;
    if (res.stats) {
      document.getElementById('st-total').textContent = res.stats.total.toLocaleString('id-ID');
      document.getElementById('st-aktif').textContent = res.stats.aktif.toLocaleString('id-ID');
      document.getElementById('st-pensiun').textContent = res.stats.pensiun.toLocaleString('id-ID');
    }
    render(rows);
  } catch (e) {
    showToast('Gagal memuat data', 'error');
  }
}

function render(data) {
  document.getElementById('list-title').textContent = `Daftar Pegawai (${totalRows.toLocaleString('id-ID')})`;
  const from = totalRows ? (curPage - 1) * 50 + 1 : 0;
  const to = (curPage - 1) * 50 + data.length;
  document.getElementById('page-info').textContent = `Menampilkan ${from}–${to} dari ${totalRows.toLocaleString('id-ID')} pegawai · Halaman ${curPage} dari ${totalPages}`;
  document.getElementById('btn-prev').disabled = curPage <= 1;
  document.getElementById('btn-next').disabled = curPage >= totalPages;

  const tb = document.getElementById('tbody');
  if (!data.length) {
    tb.innerHTML = `<tr><td colspan="9" class="loading">Belum ada data pegawai</td></tr>`;
    return;
  }
  tb.innerHTML = data.map((d, i) => `
    <tr>
      <td style="color:var(--gray-400);font-size:12px">${(curPage - 1) * 50 + i + 1}</td>
      <td style="font-weight:600">${esc(d.nama)}</td>
      <td style="font-family:monospace;font-size:12px">${esc(d.nip)}</td>
      <td style="font-size:12px">${esc(d.jabatan) || '<span style="color:var(--gray-400)">—</span>'}</td>
      <td>${d.golongan ? `<span class="badge badge-gray">${esc(d.golongan)}</span>` : '<span style="color:var(--gray-400)">—</span>'}</td>
      <td style="font-size:12px">${esc(d.satker) || '<span style="color:var(--gray-400)">—</span>'}</td>
      <td style="white-space:nowrap;font-size:12px">${fmtDate(d.tmt_pns)}</td>
      <td>${statusBadge(d.status)}</td>
      <td style="white-space:nowrap">
        <a href="profil_pegawai.php?id=${d.id}" class="btn btn-sm btn-outline">Lihat</a>
        ${canEdit ? `<button class="btn btn-sm btn-outline" onclick="openForm(${d.id})">Edit</button>` : ''}
        ${isAdmin ? `<button class="btn btn-sm btn-danger" onclick="hapusData(${d.id},'${esc(d.nama)}')">Hapus</button>` : ''}
      </td>
    </tr>`).join('');
}

function resetFilter() {
  document.getElementById('f-q').value = '';
  document.getElementById('f-satker').value = '';
  document.getElementById('f-status').value = '';
  loadData(1);
}

function openForm(id) {
  const d = id ? rows.find(r => r.id == id) : null;
  document.getElementById('modal-title').textContent = d ? '✏️ Edit Pegawai' : '➕ Tambah Pegawai';
  document.getElementById('m-id').value      = d ? d.id : '';
  document.getElementById('m-nip').value     = d ? d.nip : '';
  document.getElementById('m-nama').value    = d ? d.nama : '';
  document.getElementById('m-jabatan').value = d ? (d.jabatan || '') : '';
  document.getElementById('m-golongan').value = d ? (d.golongan || '') : '';
  document.getElementById('m-satker').value  = d ? (d.satker_id || '') : '';
  document.getElementById('m-tmt').value     = d && d.tmt_pns ? String(d.tmt_pns).slice(0, 10) : '';
  document.getElementById('m-status').value  = d ? (d.status || 'Aktif') : 'Aktif';
  document.getElementById('m-telp').value    = d ? (d.no_telepon || '') : '';
  document.getElementById('m-email').value   = d ? (d.email || '') : '';
  document.getElementById('m-lahir').value   = d && d.tanggal_lahir ? String(d.tanggal_lahir).slice(0, 10) : '';
  document.getElementById('m-alamat').value  = d ? (d.alamat || '') : '';
  document.getElementById('m-ktp').value     = d ? (d.no_ktp || '') : '';
  document.getElementById('m-npwp').value    = d ? (d.no_npwp || '') : '';
  document.getElementById('m-taspen').value  = d ? (d.no_taspen || '') : '';
  openModal('modal-form');
}

async function saveData(e) {
  e.preventDefault();
  const payload = {
    id:            document.getElementById('m-id').value,
    nip:           document.getElementById('m-nip').value.trim(),
    nama:          document.getElementById('m-nama').value.trim(),
    jabatan:       document.getElementById('m-jabatan').value.trim(),
    golongan:      document.getElementById('m-golongan').value.trim(),
    satker_id:     document.getElementById('m-satker').value,
    tmt_pns:       document.getElementById('m-tmt').value,
    status:        document.getElementById('m-status').value,
    no_telepon:    document.getElementById('m-telp').value.trim(),
    email:         document.getElementById('m-email').value.trim(),
    tanggal_lahir: document.getElementById('m-lahir').value,
    alamat:        document.getElementById('m-alamat').value.trim(),
    no_ktp:        document.getElementById('m-ktp').value.trim(),
    no_npwp:       document.getElementById('m-npwp').value.trim(),
    no_taspen:     document.getElementById('m-taspen').value.trim()
  };
  try {
    const r = await fetch(`${API}?module=pegawai&action=save`, {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
      body: JSON.stringify(payload)
    });
    const res = await r.json();
    if (res.success) {
      showToast(res.message);
      closeModal('modal-form');
      loadData();
    } else {
      showToast(res.message || 'Gagal menyimpan', 'error');
    }
  } catch (err) {
    showToast('Gagal menyimpan', 'error');
  }
  return false;
}

async function hapusData(id, nama) {
  if (!confirm(`Hapus pegawai "${nama}"? Data KGB, tunjangan, dan SLKS miliknya ikut terhapus.`)) return;
  try {
    const r = await fetch(`${API}?module=pegawai&action=delete&id=${id}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
    const res = await r.json();
    if (res.success) { showToast(res.message); loadData(); }
    else showToast(res.message || 'Gagal menghapus', 'error');
  } catch (err) {
    showToast('Gagal menghapus', 'error');
  }
}

loadData();
</script>
<?php include 'includes/layout_close.php'; ?>
