<?php
// ============================================================
//  SIKAPAS.RIAU — Tunjangan
//  File: tunjangan.php
//  Data via api/index.php?module=tunjangan (list/save/delete)
// ============================================================
require_once 'includes/config.php';
requireLogin();
$user = currentUser();

$pageTitle  = 'Tunjangan';
$activeMenu = 'tunjangan';
include 'includes/layout.php';
?>
<div class="page-header">
  <div>
    <div class="ph-title">
      <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
      Tunjangan
    </div>
    <div class="ph-sub">Daftar tunjangan pegawai per periode</div>
  </div>
  <?php if (canEdit()): ?>
  <button class="btn btn-primary" onclick="openForm()">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Tambah Tunjangan
  </button>
  <?php endif; ?>
</div>

<!-- Stat mini -->
<div class="stat-mini-row">
  <div class="stat-mini"><div class="stat-mini-icon si-blue"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div><div><div class="stat-mini-val" id="st-total">0</div><div class="stat-mini-lbl">Total Tunjangan</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-green"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div><div><div class="stat-mini-val" id="st-aktif">0</div><div class="stat-mini-lbl">Status Aktif</div></div></div>
  <div class="stat-mini"><div class="stat-mini-icon si-orange"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div><div><div class="stat-mini-val" id="st-nominal" style="font-size:18px">Rp 0</div><div class="stat-mini-lbl">Total Nominal Aktif</div></div></div>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:16px">
  <div class="card-body" style="padding:12px 20px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="text" id="f-q" placeholder="🔍 Cari nama / NIP..." class="form-control" style="flex:1;min-width:180px" oninput="loadData()">
    <select id="f-status" class="form-control" style="width:170px" onchange="loadData()">
      <option value="">Semua Status</option>
      <option value="Aktif">Aktif</option>
      <option value="Verifikasi">Verifikasi</option>
      <option value="Nonaktif">Nonaktif</option>
    </select>
    <button class="btn btn-outline" onclick="resetFilter()">Reset</button>
  </div>
</div>

<div class="card">
  <div class="card-head"><span class="card-title" id="list-title">Daftar Tunjangan</span></div>
  <div class="tbl-wrap">
    <table class="sikapas-tbl">
      <thead><tr><th>No</th><th>Nama Pegawai</th><th>NIP</th><th>Jenis Tunjangan</th><th>Nominal</th><th>Periode</th><th>Status</th><?php if (canEdit()): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody id="tbody"><tr><td colspan="8" class="loading">Memuat data tunjangan...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal-overlay" id="modal-form" onclick="if(event.target===this)closeModal('modal-form')">
  <div class="modal">
    <div class="modal-head">
      <span class="modal-title" id="modal-title">➕ Tambah Tunjangan</span>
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
            <label class="form-label">Jenis Tunjangan <span style="color:var(--red)">*</span></label>
            <input type="text" id="m-jenis" class="form-control" list="list-jenis" placeholder="Contoh: Tunjangan Kinerja" required>
            <datalist id="list-jenis">
              <option value="Tunjangan Kinerja"></option>
              <option value="Tunjangan Makan"></option>
              <option value="Tunjangan Jabatan"></option>
              <option value="Tunjangan Keluarga"></option>
              <option value="Tunjangan Fungsional"></option>
              <option value="Tunjangan Kemahalan"></option>
            </datalist>
          </div>
          <div class="form-group">
            <label class="form-label">Nominal (Rp) <span style="color:var(--red)">*</span></label>
            <input type="number" id="m-nominal" class="form-control" min="0" step="1000" placeholder="Contoh: 1500000" required>
          </div>
          <div class="form-group">
            <label class="form-label">Periode</label>
            <input type="text" id="m-periode" class="form-control" placeholder="Contoh: Mei 2026">
          </div>
          <div class="form-group full">
            <label class="form-label">Status</label>
            <select id="m-status" class="form-control">
              <option value="Aktif">Aktif</option>
              <option value="Verifikasi">Verifikasi</option>
              <option value="Nonaktif">Nonaktif</option>
            </select>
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
function statusBadge(st) {
  if (st === 'Aktif')      return '<span class="badge badge-green">Aktif</span>';
  if (st === 'Verifikasi') return '<span class="badge badge-orange">Verifikasi</span>';
  return '<span class="badge badge-gray">Nonaktif</span>';
}
function fmtRp(v) {
  const n = parseFloat(String(v).replace(/[^\d.,-]/g, '').replace(/\./g, '').replace(',', '.'));
  if (isNaN(n)) return 'Rp 0';
  return 'Rp ' + n.toLocaleString('id-ID');
}

async function loadData() {
  const q = document.getElementById('f-q').value;
  // API list tidak punya filter status — filter dilakukan di sisi klien.
  const url = `${API}?module=tunjangan&action=list&q=${encodeURIComponent(q)}`;
  try {
    const r = await fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
    const res = await r.json();
    if (!res.success) { showToast(res.message || 'Gagal memuat data', 'error'); return; }
    rows = res.data || [];
    const st = document.getElementById('f-status').value;
    const data = st ? rows.filter(d => d.status === st) : rows;
    render(data);
  } catch (e) {
    showToast('Gagal memuat data', 'error');
  }
}

function render(data) {
  const aktif = data.filter(d => d.status === 'Aktif');
  const totalNominal = aktif.reduce((sum, d) => {
    const n = parseFloat(d.nominal);
    return sum + (isNaN(n) ? 0 : n);
  }, 0);
  document.getElementById('st-total').textContent = data.length;
  document.getElementById('st-aktif').textContent = aktif.length;
  document.getElementById('st-nominal').textContent = 'Rp ' + totalNominal.toLocaleString('id-ID');
  document.getElementById('list-title').textContent = `Daftar Tunjangan (${data.length})`;

  const tb = document.getElementById('tbody');
  if (!data.length) {
    tb.innerHTML = `<tr><td colspan="8" class="loading">Belum ada data tunjangan</td></tr>`;
    return;
  }
  tb.innerHTML = data.map((d, i) => `
    <tr>
      <td style="color:var(--gray-400);font-size:12px">${i + 1}</td>
      <td style="font-weight:600">${esc(d.nama)}</td>
      <td style="font-family:monospace;font-size:12px">${esc(d.nip)}</td>
      <td>${esc(d.jenis_tunjangan)}</td>
      <td style="white-space:nowrap;font-weight:600">${d.nominal_fmt ? 'Rp ' + esc(d.nominal_fmt) : fmtRp(d.nominal)}</td>
      <td style="font-size:12px">${esc(d.periode) || '<span style="color:var(--gray-400)">—</span>'}</td>
      <td>${statusBadge(d.status)}</td>
      ${canEdit ? `<td style="white-space:nowrap">
        <button class="btn btn-sm btn-outline" onclick="openForm(${d.id})">Edit</button>
        <button class="btn btn-sm btn-danger" onclick="hapusData(${d.id},'${esc(d.nama)}')">Hapus</button>
      </td>` : ''}
    </tr>`).join('');
}

function resetFilter() {
  document.getElementById('f-q').value = '';
  document.getElementById('f-status').value = '';
  loadData();
}

function openForm(id) {
  const d = id ? rows.find(r => r.id == id) : null;
  document.getElementById('modal-title').textContent = d ? '✏️ Edit Tunjangan' : '➕ Tambah Tunjangan';
  document.getElementById('m-id').value      = d ? d.id : '';
  document.getElementById('m-nip').value     = d ? d.nip : '';
  document.getElementById('m-jenis').value   = d ? d.jenis_tunjangan : '';
  document.getElementById('m-nominal').value = d ? d.nominal : '';
  document.getElementById('m-periode').value = d ? (d.periode || '') : '';
  document.getElementById('m-status').value  = d ? d.status : 'Aktif';
  openModal('modal-form');
}

async function saveData(e) {
  e.preventDefault();
  const payload = {
    id:              document.getElementById('m-id').value,
    nip:             document.getElementById('m-nip').value.trim(),
    jenis_tunjangan: document.getElementById('m-jenis').value.trim(),
    nominal:         document.getElementById('m-nominal').value,
    periode:         document.getElementById('m-periode').value.trim(),
    status:          document.getElementById('m-status').value
  };
  try {
    const r = await fetch(`${API}?module=tunjangan&action=save`, {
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
  if (!confirm(`Hapus data tunjangan "${nama}"?`)) return;
  try {
    const r = await fetch(`${API}?module=tunjangan&action=delete&id=${id}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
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
