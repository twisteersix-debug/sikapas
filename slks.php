<?php
// ============================================================
//  SIKAPAS.RIAU — SLKS / SKP
//  File: slks.php
//  Data via api/index.php?module=slks (list/save/delete)
//  Total & keterangan dihitung otomatis oleh API.
// ============================================================
require_once 'includes/config.php';
requireLogin();
$user = currentUser();

$pageTitle  = 'SLKS / SKP';
$activeMenu = 'slks';
include 'includes/layout.php';
?>
<div class="page-header">
  <div>
    <div class="ph-title">
      <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
      SLKS / SKP
    </div>
    <div class="ph-sub">Penilaian kinerja pegawai — SKP &amp; perilaku</div>
  </div>
  <?php if (canEdit()): ?>
  <button class="btn btn-primary" onclick="openForm()">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Tambah Penilaian
  </button>
  <?php endif; ?>
</div>

<!-- Stat mini -->
<div class="stat-mini-row">
  <div class="stat-mini"><div class="stat-mini-icon si-blue"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div><div><div class="stat-mini-val" id="st-total">0</div><div class="stat-mini-lbl">Total Penilaian</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-green"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div><div><div class="stat-mini-val" id="st-baik">0</div><div class="stat-mini-lbl">Sangat Baik</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-orange"><svg viewBox="0 0 24 24"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg></div><div><div class="stat-mini-val" id="st-rata">-</div><div class="stat-mini-lbl">Rata-rata Nilai</div></div></div>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:16px">
  <div class="card-body" style="padding:12px 20px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="text" id="f-q" placeholder="🔍 Cari nama / NIP..." class="form-control" style="flex:1;min-width:180px" oninput="loadData()">
    <input type="number" id="f-periode" placeholder="Periode (tahun, mis. <?= date('Y') ?>)" class="form-control" style="width:200px" min="2000" max="2100" onchange="loadData()">
    <button class="btn btn-outline" onclick="resetFilter()">Reset</button>
  </div>
</div>

<div class="card">
  <div class="card-head"><span class="card-title" id="list-title">Daftar Penilaian SLKS / SKP</span></div>
  <div class="tbl-wrap">
    <table class="sikapas-tbl">
      <thead><tr><th>No</th><th>Nama Pegawai</th><th>NIP</th><th>Periode</th><th>Nilai SKP</th><th>Perilaku</th><th>Total</th><th>Keterangan</th><?php if (canEdit()): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody id="tbody"><tr><td colspan="9" class="loading">Memuat data SLKS...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal-overlay" id="modal-form" onclick="if(event.target===this)closeModal('modal-form')">
  <div class="modal">
    <div class="modal-head">
      <span class="modal-title" id="modal-title">➕ Tambah Penilaian</span>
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
          <div class="form-group full">
            <label class="form-label">Periode (Tahun) <span style="color:var(--red)">*</span></label>
            <input type="number" id="m-periode" class="form-control" value="<?= date('Y') ?>" min="2000" max="2100" required>
          </div>
          <div class="form-group">
            <label class="form-label">Nilai SKP (0–100) <span style="color:var(--red)">*</span></label>
            <input type="number" id="m-skp" class="form-control" step="0.01" min="0" max="100" placeholder="Contoh: 92.5" required>
          </div>
          <div class="form-group">
            <label class="form-label">Nilai Perilaku (0–100) <span style="color:var(--red)">*</span></label>
            <input type="number" id="m-perilaku" class="form-control" step="0.01" min="0" max="100" placeholder="Contoh: 88" required>
          </div>
          <div class="form-group full">
            <div style="font-size:12px;color:var(--gray-400)">Total dan keterangan (Sangat Baik / Baik / Cukup / Kurang) dihitung otomatis dari rata-rata kedua nilai.</div>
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

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
function ketBadge(k) {
  if (k === 'Sangat Baik') return '<span class="badge badge-green">Sangat Baik</span>';
  if (k === 'Baik')       return '<span class="badge badge-blue">Baik</span>';
  if (k === 'Cukup')      return '<span class="badge badge-orange">Cukup</span>';
  if (k === 'Kurang')     return '<span class="badge badge-red">Kurang</span>';
  return '<span class="badge badge-gray">' + esc(k || '-') + '</span>';
}
function fmtNum(v) {
  if (v === null || v === undefined || v === '') return '-';
  return Number(v).toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2});
}

async function loadData() {
  const q = document.getElementById('f-q').value;
  // API list tidak punya filter periode — filter dilakukan di sisi klien.
  const url = `${API}?module=slks&action=list&q=${encodeURIComponent(q)}`;
  try {
    const r = await fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
    const res = await r.json();
    if (!res.success) { showToast(res.message || 'Gagal memuat data', 'error'); return; }
    rows = res.data || [];
    const per = document.getElementById('f-periode').value;
    const data = per ? rows.filter(d => String(d.periode) === String(per)) : rows;
    render(data);
  } catch (e) {
    showToast('Gagal memuat data', 'error');
  }
}

function render(data) {
  const total = data.map(d => parseFloat(d.total)).filter(v => !isNaN(v));
  document.getElementById('st-total').textContent = data.length;
  document.getElementById('st-baik').textContent = data.filter(d => d.keterangan === 'Sangat Baik').length;
  document.getElementById('st-rata').textContent = total.length
    ? (total.reduce((a, b) => a + b, 0) / total.length).toLocaleString('id-ID', {maximumFractionDigits: 1})
    : '-';
  document.getElementById('list-title').textContent = `Daftar Penilaian SLKS / SKP (${data.length})`;

  const tb = document.getElementById('tbody');
  if (!data.length) {
    tb.innerHTML = `<tr><td colspan="9" class="loading">Belum ada data SLKS</td></tr>`;
    return;
  }
  tb.innerHTML = data.map((d, i) => `
    <tr>
      <td style="color:var(--gray-400);font-size:12px">${i + 1}</td>
      <td style="font-weight:600">${esc(d.nama)}</td>
      <td style="font-family:monospace;font-size:12px">${esc(d.nip)}</td>
      <td style="font-weight:600">${esc(d.periode)}</td>
      <td>${fmtNum(d.nilai_skp)}</td>
      <td>${fmtNum(d.perilaku)}</td>
      <td style="font-weight:700">${fmtNum(d.total)}</td>
      <td>${ketBadge(d.keterangan)}</td>
      ${canEdit ? `<td style="white-space:nowrap">
        <button class="btn btn-sm btn-outline" onclick="openForm(${d.id})">Edit</button>
        <button class="btn btn-sm btn-danger" onclick="hapusData(${d.id},'${esc(d.nama)}')">Hapus</button>
      </td>` : ''}
    </tr>`).join('');
}

function resetFilter() {
  document.getElementById('f-q').value = '';
  document.getElementById('f-periode').value = '';
  loadData();
}

function openForm(id) {
  const d = id ? rows.find(r => r.id == id) : null;
  document.getElementById('modal-title').textContent = d ? '✏️ Edit Penilaian' : '➕ Tambah Penilaian';
  document.getElementById('m-id').value       = d ? d.id : '';
  document.getElementById('m-nip').value      = d ? d.nip : '';
  document.getElementById('m-periode').value  = d ? d.periode : new Date().getFullYear();
  document.getElementById('m-skp').value      = d ? (d.nilai_skp ?? '') : '';
  document.getElementById('m-perilaku').value = d ? (d.perilaku ?? '') : '';
  openModal('modal-form');
}

async function saveData(e) {
  e.preventDefault();
  const payload = {
    id:        document.getElementById('m-id').value,
    nip:       document.getElementById('m-nip').value.trim(),
    periode:   document.getElementById('m-periode').value,
    nilai_skp: document.getElementById('m-skp').value,
    perilaku:  document.getElementById('m-perilaku').value
  };
  try {
    const r = await fetch(`${API}?module=slks&action=save`, {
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
  if (!confirm(`Hapus data SLKS "${nama}"?`)) return;
  try {
    const r = await fetch(`${API}?module=slks&action=delete&id=${id}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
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
