<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$facilities  = $facilities ?? [];
$departments = $departments ?? [];
$role        = strtolower((string) session()->get('role'));
$canEdit     = in_array($role, ['administrator', 'facilities'], true);
$total       = count($facilities);
$cards = [
  ['key' => 'total',    'tone' => 'tone-maroon',  'icon' => 'bi-buildings-fill',           'label' => 'Total Facilities', 'value' => $total],
  ['key' => 'joborder', 'tone' => 'tone-neutral', 'icon' => 'bi-file-earmark-text',        'label' => 'Job Order (JO)',   'value' => count(array_filter($facilities, static fn($f) => $f['classification'] === 'Job Order'))],
  ['key' => 'open',     'tone' => 'tone-gold',    'icon' => 'bi-tools',                    'label' => 'With Open Requests', 'value' => count(array_filter($facilities, static fn($f) => (int) $f['open_requests'] > 0))],
  ['key' => 'urgent',   'tone' => 'tone-maroon',  'icon' => 'bi-exclamation-triangle-fill','label' => 'With Urgent Requests', 'value' => count(array_filter($facilities, static fn($f) => (int) $f['urgent_requests'] > 0))],
];
$safetyStates = array_values(array_unique(array_column($facilities, 'safety_status')));
sort($safetyStates);
?>
<style>
  .fac-modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); align-items:center; justify-content:center; z-index:100; }
  .fac-modal .modal-box { background:var(--card); border-radius:10px; width:min(520px,94vw); padding:22px; }
  .fac-modal h3 { margin:0 0 12px; font-size:17px; }
  .fac-modal .fg { display:flex; flex-direction:column; gap:4px; margin-bottom:10px; }
  .fac-modal label { font-size:13px; color:var(--muted); }
  .fac-modal input, .fac-modal select { padding:8px; border:1px solid var(--line); border-radius:6px; font:inherit; }
  .fac-modal .modal-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:14px; }
  .fac-none { color:var(--muted); }
  #facTable { table-layout:fixed; width:100%; }
  #facTable th:nth-child(1), #facTable td:nth-child(1) { width:22%; }
  #facTable th:nth-child(2), #facTable td:nth-child(2) { width:11%; }
  #facTable th:nth-child(3), #facTable td:nth-child(3) { width:12%; }
  #facTable th:nth-child(4), #facTable td:nth-child(4) { width:11%; }
  #facTable th:nth-child(5), #facTable td:nth-child(5) { width:16%; }
  #facTable th:nth-child(6), #facTable td:nth-child(6) { width:10%; }
  #facTable th:nth-child(7), #facTable td:nth-child(7) { width:10%; }
  #facTable th:nth-child(8), #facTable td:nth-child(8) { width:8%; }
</style>

<div class="page-header">
  <div>
    <h1><?= esc($title) ?></h1>
    <p class="page-subtitle">All campus facilities with their unit, asset custodian and maintenance requests.</p>
  </div>
</div>

<div class="stat-cards">
  <?php foreach ($cards as $c): ?>
    <div class="stat-card stat-card-clickable" data-card="<?= esc($c['key'], 'attr') ?>" onclick="facPickCard('<?= esc($c['key'], 'attr') ?>')" role="button" tabindex="0">
      <span class="stat-icon <?= esc($c['tone'], 'attr') ?>"><i class="bi <?= esc($c['icon'], 'attr') ?>"></i></span>
      <h3><?= esc($c['label']) ?></h3>
      <div class="value"><?= esc((string) $c['value']) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="table-card">
  <div class="table-toolbar">
    <div class="toolbar-left">
      <?= view('facilities/_section_menu', ['title' => $title]) ?>
      <div class="toolbar-search">
        <input type="text" id="facSearch" class="search-box" placeholder="Search facilities..." oninput="facFilter()">
        <i class="bi bi-search search-icon"></i>
      </div>
    </div>
    <div class="toolbar-right">
      <div class="filter-menu-wrapper">
        <button type="button" class="filter-btn" onclick="document.getElementById('facFilterPopup').classList.toggle('visible')" aria-label="Open filters"><i class="bi bi-funnel"></i></button>
        <div class="filter-popup" id="facFilterPopup">
          <div class="filter-popup-title">Filter</div>
          <div class="filter-row">
            <label for="facBuilding">Building</label>
            <select id="facBuilding" onchange="facFilter()">
              <option value="">All Buildings</option>
              <?php foreach ($facilities as $f): ?><option value="<?= esc(strtolower($f['building']), 'attr') ?>"><?= esc($f['building']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="filter-row">
            <label for="facUnit">Unit</label>
            <select id="facUnit" onchange="facFilter()">
              <option value="">All Units</option>
              <option value="__none">Not assigned</option>
              <?php foreach ($departments as $d): ?><option value="<?= esc(strtolower($d['name']), 'attr') ?>"><?= esc($d['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="filter-row">
            <label for="facClass">Classification</label>
            <select id="facClass" onchange="facFilter()">
              <option value="">All Classifications</option><option value="regular">Regular</option><option value="job order">Job Order (JO)</option>
            </select>
          </div>
          <div class="filter-row">
            <label for="facSafety">Safety Status</label>
            <select id="facSafety" onchange="facFilter()">
              <option value="">All Statuses</option>
              <?php foreach ($safetyStates as $s): ?><option value="<?= esc(strtolower($s), 'attr') ?>"><?= esc($s) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="table-wrap">
    <table class="data-table" id="facTable" data-no-bulk>
      <thead>
        <tr><th>Building</th><th>Unit</th><th>Asset Custodian</th><th>Classification</th><th>Maintenance Request</th><th>Safety</th><th>Inspected</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$facilities): ?>
          <tr><td colspan="8">No facilities yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($facilities as $f): ?>
          <?php $open = (int) $f['open_requests']; $urgent = (int) $f['urgent_requests']; ?>
          <tr data-search="<?= esc(strtolower($f['building'] . ' ' . $f['unit'] . ' ' . $f['asset_custodian']), 'attr') ?>"
              data-building="<?= esc(strtolower($f['building']), 'attr') ?>"
              data-unit="<?= esc($f['unit'] ? strtolower($f['unit']) : '__none', 'attr') ?>"
              data-class="<?= esc(strtolower($f['classification']), 'attr') ?>"
              data-safety="<?= esc(strtolower($f['safety_status']), 'attr') ?>"
              data-joborder="<?= $f['classification'] === 'Job Order' ? '1' : '0' ?>"
              data-open="<?= $open > 0 ? '1' : '0' ?>" data-urgent="<?= $urgent > 0 ? '1' : '0' ?>">
            <td><?= esc($f['building']) ?></td>
            <td><?= $f['unit'] ? esc($f['unit']) : '<span class="fac-none">Not assigned</span>' ?></td>
            <td><?= $f['asset_custodian'] ? esc($f['asset_custodian']) : '<span class="fac-none">Not assigned</span>' ?></td>
            <td><span class="status-badge <?= $f['classification'] === 'Job Order' ? 'status-pending' : 'status-active' ?>"><?= esc($f['classification']) ?></span></td>
            <td><?= $open ? esc($open . ' open' . ($urgent ? ' (' . $urgent . ' urgent)' : '')) : '<span class="fac-none">None</span>' ?></td>
            <td><?= esc($f['safety_status']) ?></td>
            <td><?= $f['last_inspected_at'] ? esc(date('M j, Y', strtotime($f['last_inspected_at']))) : '<span class="fac-none">—</span>' ?></td>
            <td>
              <div class="action-buttons" onclick="event.stopPropagation()">
                <button type="button" class="icon-btn" title="View Details" aria-label="View details for <?= esc($f['building'], 'attr') ?>" onclick='facView(<?= json_encode(['building' => $f['building'], 'unit' => (string) $f['unit'], 'custodian' => (string) $f['asset_custodian'], 'classification' => $f['classification'], 'open' => $open, 'urgent' => $urgent, 'safety' => $f['safety_status'], 'inspected' => $f['last_inspected_at'] ? date('M j, Y', strtotime($f['last_inspected_at'])) : '', 'waste' => (float) $f['waste_kg_this_month'], 'hazardous' => (float) $f['hazardous_kg_this_month']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'><i class="bi bi-eye-fill"></i></button>
                <?php if ($canEdit): ?>
                <button type="button" class="icon-btn" title="Edit" aria-label="Edit <?= esc($f['building'], 'attr') ?>" onclick='facEdit(<?= json_encode(['building' => $f['building'], 'department_id' => (int) $f['department_id'], 'asset_custodian' => (string) $f['asset_custodian'], 'classification' => $f['classification']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'><i class="bi bi-pencil-fill"></i></button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="fac-modal" id="facView">
  <div class="modal-box">
    <h3 id="facViewTitle">Facility</h3>
    <div id="facViewBody"></div>
    <div class="modal-actions"><button type="button" onclick="document.getElementById('facView').style.display='none'">Close</button></div>
  </div>
</div>

<?php if ($canEdit): ?>
<div class="fac-modal" id="facModal">
  <div class="modal-box">
    <h3 id="facModalTitle">Edit facility</h3>
    <div class="fg"><label for="facDept">Unit</label>
      <select id="facDept"><option value="0">Not assigned</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="fg"><label for="facCustodian">Asset Custodian</label><input type="text" id="facCustodian" maxlength="120" placeholder="Name of the custodian"></div>
    <div class="fg"><label for="facClassEdit">Classification</label>
      <select id="facClassEdit"><option>Regular</option><option>Job Order</option></select></div>
    <div class="modal-actions">
      <button type="button" onclick="document.getElementById('facModal').style.display='none'">Cancel</button>
      <button type="button" class="btn-maroon" id="facSave" onclick="facSaveDetails()">Save Changes</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const esc = s => { const d = document.createElement('div'); d.textContent = String(s ?? ''); return d.innerHTML; };
let facCard = '';
function facView(f) {
  const row = (k, v) => `<div style="display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-bottom:1px dashed var(--line);font-size:13px;"><span style="color:var(--muted)">${k}</span><strong style="text-align:right">${esc(v)}</strong></div>`;
  document.getElementById('facViewTitle').textContent = f.building;
  document.getElementById('facViewBody').innerHTML =
    row('Unit', f.unit || 'Not assigned') + row('Asset Custodian', f.custodian || 'Not assigned') + row('Classification', f.classification) +
    row('Maintenance Request', f.open ? f.open + ' open' + (f.urgent ? ' (' + f.urgent + ' urgent)' : '') : 'None') +
    row('Safety', f.safety) + row('Last Inspected', f.inspected || '—') +
    row('Waste this month', f.waste + ' kg (hazardous ' + f.hazardous + ' kg)');
  document.getElementById('facView').style.display = 'flex';
}
function facFilter() {
  const v = id => (document.getElementById(id)?.value || '').toLowerCase().trim();
  const q = v('facSearch'), b = v('facBuilding'), u = v('facUnit'), c = v('facClass'), s = v('facSafety');
  fuStatCards({
    rows: document.querySelectorAll('#facTable tbody tr[data-search]'),
    inScope: r => (!q || r.dataset.search.includes(q)) && (!b || r.dataset.building === b) && (!u || r.dataset.unit === u)
      && (!c || r.dataset.class === c) && (!s || r.dataset.safety === s),
    tests: { total: null, joborder: r => r.dataset.joborder === '1', open: r => r.dataset.open === '1', urgent: r => r.dataset.urgent === '1' },
    selected: facCard,
    show: (r, visible) => { r.style.display = visible ? '' : 'none'; },
  });
}
function facPickCard(key) { facCard = fuPickCard(facCard, key, 'total'); facFilter(); }
document.addEventListener('click', e => {
  const w = document.querySelector('.filter-menu-wrapper');
  if (w && !w.contains(e.target)) document.getElementById('facFilterPopup').classList.remove('visible');
});
<?php if ($canEdit): ?>
let facEditing = null;
function facEdit(f) {
  facEditing = f.building;
  document.getElementById('facModalTitle').textContent = f.building;
  document.getElementById('facDept').value = String(f.department_id || 0);
  document.getElementById('facCustodian').value = f.asset_custodian || '';
  document.getElementById('facClassEdit').value = f.classification;
  document.getElementById('facModal').style.display = 'flex';
}
async function facSaveDetails() {
  const btn = document.getElementById('facSave'); btn.disabled = true;
  const body = new URLSearchParams({ building: facEditing, department_id: document.getElementById('facDept').value,
    asset_custodian: document.getElementById('facCustodian').value, classification: document.getElementById('facClassEdit').value });
  try {
    const res = await fetch('<?= site_url('facilities/details') ?>', { method: 'POST', body, headers: csrfHeaders() });
    const data = await res.json();
    if (data.ok) { location.reload(); return; }
    uiToast(data.message || 'Could not save.', true);
  } catch (e) { uiToast('Could not save. Check your connection and try again.', true); }
  btn.disabled = false;
}
<?php endif; ?>
</script>
<?= $this->endSection() ?>
