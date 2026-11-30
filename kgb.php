<?php
// ============================================================
//  SIKAPAS.RIAU — Kenaikan Gaji Berkala (KGB)
//  File: kgb.php
//  Data via api/index.php?module=kgb (list/save/delete)
// ============================================================
require_once 'includes/config.php';
requireLogin();
$user = currentUser();

$pageTitle  = 'Kenaikan Gaji Berkala';
$activeMenu = 'kgb';
include 'includes/layout.php';
?>
<div class="page-header">
  <div>
    <div class="ph-title">
      <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
      Kenaikan Gaji Berkala
    </div>
    <div class="ph-sub">Daftar KGB pegawai — TMT dan golongan</div>
  </div>
  <?php if (canEdit()): ?>
  <button class="btn btn-primary" onclick="openForm()">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Tambah KGB
  </button>
  <?php endif; ?>
</div>

<!-- Stat mini -->
<div class="stat-mini-row">
  <div class="stat-mini"><div class="stat-mini-icon si-blue"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div><div><div class="stat-mini-val" id="st-total">0</div><div class="stat-mini-lbl">Total KGB</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-green"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div><div><div class="stat-mini-val" id="st-bulan">0</div><div class="stat-mini-lbl">TMT Bulan Ini</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-orange"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div><div><div class="stat-mini-val" id="st-belum">0</div><div class="stat-mini-lbl">Status Belum</div></div></div>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:16px">
  <div class="card-body" style="padding:12px 20px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="text" id="f-q" placeholder="🔍 Cari nama / NIP..." class="form-control" style="flex:1;min-width:180px" oninput="loadData()">
    <select id="f-bulan" class="form-control" style="width:170px" onchange="loadData()">
      <option value="">Semua Bulan</option>
      <?php
      $namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
      for ($b = 1; $b <= 12; $b++): ?>
      <option value="<?= $b ?>"><?= $namaBulan[$b] ?></option>
      <?php endfor; ?>
    </select>
    <input type="number" id="f-tahun" placeholder="Tahun (mis. <?= date('Y') ?>)" class="form-control" style="width:150px" min="2000" max="2100" onchange="loadData()">
    <button class="btn btn-outline" onclick="resetFilter()">Reset</button>
  </div>
</div>

<div class="card">
  <div class="card-head"><span class="card-title" id="list-title">Daftar KGB</span></div>
  <div class="tbl-wrap">
    <table class="sikapas-tbl">
      <thead><tr><th>No</th><th>Nama Pegawai</th><th>NIP</th><th>Golongan</th><th>TMT</th><th>No SK</th><th>Status</th><?php if (canEdit()): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody id="tbody"><tr><td colspan="8" class="loading">Memuat data KGB...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal-overlay" id="modal-form" onclick="if(event.target===this)closeModal('modal-form')">
  <div class="modal">
    <div class="modal-head">
      <span class="modal-title" id="modal-title">➕ Tambah KGB</span>
      <button class="modal-close" onclick="closeModal('modal-form')">✕</button>
    </div>
    <form onsubmit="return saveData(event)">
      <div class="modal-body">
        <input type="hidden" id="m-id">
        <div class="form-grid">
          <div class="form-group full">
            <label class="form-label">NIP Pegawai <span style="color:var(--red)">*</span></label>
            <input type="text" id="m-nip" class="form-control" placeholder="Ketik NIP pegawai..." required>
          </div>
          <div class="form-group">
            <label class="form-label">Golongan Lama <span style="color:var(--red)">*</span></label>
            <input type="text" id="m-gol-lama" class="form-control" placeholder="Contoh: III/a" required>
          </div>
          <div class="form-group">
            <label class="form-label">Golongan Baru <span style="color:var(--red)">*</span></label>
            <input type="text" id="m-gol-baru" class="form-control" placeholder="Contoh: III/b" required>
          </div>
          <div class="form-group">
            <label class="form-label">TMT <span style="color:var(--red)">*</span></label>
            <input type="date" id="m-tmt" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">No SK</label>
            <input type="text" id="m-no-sk" class="form-control" placeholder="Nomor SK KGB">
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
let rows = [];

const BULAN = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
function fmtDate(iso) {
  if (!iso) return '-';
  const p = String(iso).split('-');
  if (p.length < 3) return esc(iso);
  return `${parseInt(p[2], 10)} ${BULAN[parseInt(p[1], 10)] || ''} ${p[0]}`;
}
function statusBadge(st) {
  if (st === 'Selesai') return '<span class="badge badge-green">Selesai</span>';
  if (st === 'Proses')  return '<span class="badge badge-orange">Proses</span>';
  return '<span class="badge badge-gray">Belum</span>';
}

async function loadData() {
  const q     = document.getElementById('f-q').value;
  const bulan = document.getElementById('f-bulan').value;
  const tahun = document.getElementById('f-tahun').value;
  let url = `${API}?module=kgb&action=list&q=${encodeURIComponent(q)}`;
  if (bulan) url += `&bulan=${bulan}`;
  if (tahun) url += `&tahun=${tahun}`;
  try {
    const r = await fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
    const res = await r.json();
    if (!res.success) { showToast(res.message || 'Gagal memuat data', 'error'); return; }
    rows = res.data || [];
    render(rows);
  } catch (e) {
    showToast('Gagal memuat data', 'error');
  }
}

function render(data) {
  const now = new Date();
  const bulanIni = data.filter(d => {
    const p = String(d.tmt || '').split('-');
    return p.length === 3 && parseInt(p[1], 10) === now.getMonth() + 1 && parseInt(p[0], 10) === now.getFullYear();
  }).length;
  document.getElementById('st-total').textContent = data.length;
  document.getElementById('st-bulan').textContent = bulanIni;
  document.getElementById('st-belum').textContent = data.filter(d => (d.status || 'Belum') === 'Belum').length;
  document.getElementById('list-title').textContent = `Daftar KGB (${data.length})`;

  const tb = document.getElementById('tbody');
  if (!data.length) {
    tb.innerHTML = `<tr><td colspan="8" class="loading">Belum ada data KGB</td></tr>`;
    return;
  }
  tb.innerHTML = data.map((d, i) => `
    <tr>
      <td style="color:var(--gray-400);font-size:12px">${i + 1}</td>
      <td style="font-weight:600">${esc(d.nama)}</td>
      <td style="font-family:monospace;font-size:12px">${esc(d.nip)}</td>
      <td style="white-space:nowrap"><span class="badge badge-gray">${esc(d.gol_lama)}</span> → <span class="badge badge-blue">${esc(d.gol_baru)}</span></td>
      <td style="white-space:nowrap;font-weight:600">${fmtDate(d.tmt)}</td>
      <td style="font-size:12px">${esc(d.no_sk) || '<span style="color:var(--gray-400)">—</span>'}</td>
      <td>${statusBadge(d.status)}</td>
      ${canEdit ? `<td style="white-space:nowrap">
        <button class="btn btn-sm btn-outline" onclick="openForm(${d.id})">Edit</button>
        <button class="btn btn-sm btn-danger" onclick="hapusData(${d.id},'${esc(d.nama)}')">Hapus</button>
      </td>` : ''}
    </tr>`).join('');
}

function resetFilter() {
  document.getElementById('f-q').value = '';
  document.getElementById('f-bulan').value = '';
  document.getElementById('f-tahun').value = '';
  loadData();
}

function openForm(id) {
  const d = id ? rows.find(r => r.id == id) : null;
  document.getElementById('modal-title').textContent = d ? '✏️ Edit KGB' : '➕ Tambah KGB';
  document.getElementById('m-id').value       = d ? d.id : '';
  document.getElementById('m-nip').value      = d ? d.nip : '';
  document.getElementById('m-gol-lama').value = d ? d.gol_lama : '';
  document.getElementById('m-gol-baru').value = d ? d.gol_baru : '';
  document.getElementById('m-tmt').value      = d ? String(d.tmt).slice(0, 10) : '';
  document.getElementById('m-no-sk').value    = d ? (d.no_sk || '') : '';
  openModal('modal-form');
}

async function saveData(e) {
  e.preventDefault();
  const payload = {
    id:       document.getElementById('m-id').value,
    nip:      document.getElementById('m-nip').value.trim(),
    gol_lama: document.getElementById('m-gol-lama').value.trim(),
    gol_baru: document.getElementById('m-gol-baru').value.trim(),
    tmt:      document.getElementById('m-tmt').value,
    no_sk:    document.getElementById('m-no-sk').value.trim()
  };
  try {
    const r = await fetch(`${API}?module=kgb&action=save`, {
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
  if (!confirm(`Hapus data KGB "${nama}"?`)) return;
  try {
    const r = await fetch(`${API}?module=kgb&action=delete&id=${id}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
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
