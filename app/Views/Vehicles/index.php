<?php
/**
 * @var string $title
 * @var array<int, array<string, mixed>> $vehicles
 * @var int $total_vehicles
 * @var int $available_vehicles
 * @var int $inuse_vehicles
 * @var int $maintenance_due
 * @var array<int, array<string, mixed>> $personnel
 * @var array<int, array<string, mixed>> $departments
 * @var array<int, array<string, mixed>> $fuel_predictions
 * @var string $vehicle_details_json
 */
$fuel_predictions = $fuel_predictions ?? [];
$vehicle_details_json = $vehicle_details_json ?? '{}';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="page-header">
  <div>
    <h1><?= esc($title) ?></h1>
    <p class="page-subtitle">Manage all university vehicles, drivers, and maintenance status.</p>
  </div>
  <button class="btn-add" onclick="document.getElementById('addModal').style.display='flex'">+ Add Vehicle</button>
</div>

<div class="stat-cards">
  <div class="stat-card stat-card-clickable" data-card="total" onclick="filterVehiclesByStat('')" role="button" tabindex="0">
    <span class="stat-icon tone-maroon"><i class="bi bi-truck"></i></span>
    <h3>Total Vehicles</h3>
    <div class="value" id="statTotalVehicles"><?= (int) $total_vehicles ?></div>
  </div>
  <div class="stat-card stat-card-clickable" data-card="available" onclick="filterVehiclesByStat('available')" role="button" tabindex="0">
    <span class="stat-icon tone-green"><i class="bi bi-check-circle-fill"></i></span>
    <h3>Available</h3>
    <div class="value" id="statAvailableVehicles"><?= (int) $available_vehicles ?></div>
  </div>
  <div class="stat-card stat-card-clickable" data-card="inuse" onclick="filterVehiclesByStat('inuse')" role="button" tabindex="0">
    <span class="stat-icon tone-neutral"><i class="bi bi-signpost-2"></i></span>
    <h3>In Use</h3>
    <div class="value" id="statInUseVehicles"><?= (int) $inuse_vehicles ?></div>
  </div>
  <div class="stat-card stat-card-clickable" data-card="maintenance" onclick="filterVehiclesByStat('maintenance')" role="button" tabindex="0">
    <span class="stat-icon tone-red"><i class="bi bi-wrench-adjustable"></i></span>
    <h3>Needs Maintenance</h3>
    <div class="value" id="statMaintenanceVehicles"><?= count(array_filter($vehicles, fn($v) => $v['inspection_status'] == 'Expired' || $v['availability'] == 'Maintenance')) ?></div>
  </div>
</div>

<div class="table-card">
  <div class="table-toolbar">
    <div class="toolbar-left">
      <?= view('Vehicles/_section_menu', ['title' => $title ?? null]) ?>
      <div class="toolbar-search">
        <input type="text" id="vehiclesSearch" class="search-box" placeholder="Search vehicles…" title="Search by vehicle, plate, driver, or department" oninput="filterVehiclesTable()">
        <i class="bi bi-search search-icon"></i>
      </div>
    </div>
    <div class="toolbar-right">
      <div class="filter-menu-wrapper">
        <button type="button" class="filter-btn" onclick="toggleVehicleFilterMenu()" aria-label="Open filters">
          <i class="bi bi-funnel"></i>
        </button>
        <div class="filter-popup" id="vehicleFilterPopup">
          <div class="filter-popup-title">Filter</div>
          <div class="filter-row">
            <label for="vehiclesType">Type</label>
            <select id="vehiclesType" onchange="filterVehiclesTable()">
              <option value="">All Types</option>
              <?php foreach (array_unique(array_column($vehicles, 'type')) as $type): ?>
                <?php if (!empty($type)): ?>
                  <option value="<?= esc($type) ?>"><?= esc($type) ?></option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="filter-row">
            <label for="vehiclesAvailability">Availability</label>
            <select id="vehiclesAvailability" onchange="filterVehiclesTable()">
              <option value="">All Statuses</option>
              <option value="Available">Available</option>
              <option value="In Use">In Use</option>
              <option value="Maintenance">Maintenance</option>
              <option value="Reserved">Reserved</option>
              <option value="Inactive">Inactive</option>
              <?= \App\Models\ModuleStatusModel::options('vehicle') ?>
            </select>
          </div>
          <div class="filter-row">
            <label id="vehiclesSortLabel">Sort By</label>
            <div class="dd-select" id="vehiclesSortDD" data-onchange="applyVehiclesSort">
              <button type="button" class="dd-select-trigger" onclick="toggleDDSelect('vehiclesSortDD')" aria-haspopup="listbox" aria-expanded="false">
                <span class="dd-select-value">Default</span>
                <i class="bi bi-chevron-down"></i>
              </button>
              <div class="dd-select-menu" role="listbox">
                <div class="dd-select-option selected" data-value="" role="option">Default</div>
                <div class="dd-select-option" data-value="0-asc" role="option">Vehicle (A&ndash;Z)</div>
                <div class="dd-select-option" data-value="0-desc" role="option">Vehicle (Z&ndash;A)</div>
                <div class="dd-select-option" data-value="3-asc" role="option">Driver (A&ndash;Z)</div>
                <div class="dd-select-option" data-value="3-desc" role="option">Driver (Z&ndash;A)</div>
                <div class="dd-select-option" data-value="5-asc" role="option">GPS Status (A&ndash;Z)</div>
                <div class="dd-select-option" data-value="5-desc" role="option">GPS Status (Z&ndash;A)</div>
                <div class="dd-select-option" data-value="8-asc" role="option">Availability (A&ndash;Z)</div>
                <div class="dd-select-option" data-value="8-desc" role="option">Availability (Z&ndash;A)</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="vehicles-table-scroll">
  <table id="vehiclesTable" class="data-table">
  <thead>
    <tr>
      <th>Vehicle Detail</th>
      <th>Plate Number</th>
      <th>Type</th>
      <th>Driver</th>
      <th>Department</th>
      <th>GPS Status</th>
      <th>Inspection</th>
      <th>Predicted Fuel Need</th>
      <th>Availability</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody id="vehiclesTableBody">
    <?= $this->include('Vehicles/_rows') ?>
  </tbody>
</table>
</div>
</div>

<!-- LOG FUEL MODAL -->
<div class="modal" id="fuelLogModal">
  <div class="modal-box">
    <h3>Log Fuel</h3>
    <p class="page-subtitle">Recording a refuel for "<span id="fuelLogVehicleName"></span>"</p>
    <form id="fuelLogForm" method="post">
      <?= csrf_field() ?>
      <label>Odometer Reading (km) <span class="required-mark">*</span></label>
      <input type="number" step="0.1" min="0" name="odometer_km" required>
      <label>Liters Filled <span class="required-mark">*</span></label>
      <input type="number" step="0.01" min="0.01" name="liters_filled" required>
      <label>Date</label>
      <input type="date" name="logged_at" value="<?= date('Y-m-d') ?>">
      <label>Notes</label>
      <input type="text" name="notes" placeholder="Optional">
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('fuelLogModal').style.display='none'">Cancel</button>
        <button type="submit" class="btn-maroon">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- VEHICLE DETAIL / EDIT MODAL — one shared popup, one shared size. The
     pencil icon swaps #vdBody (view) for #vdEditForm (edit) in place rather
     than closing this popup and opening a separate, differently-sized one. -->
<div class="modal" id="vehicleDetailModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="vdTitle">Vehicle Detail</h3>
      <div class="modal-header-actions">
        <button type="button" class="modal-close-btn" id="vdEditBtn" onclick="toggleVehicleEditMode(true)" aria-label="Edit"><i class="bi bi-pencil-fill"></i></button>
        <button type="button" class="modal-close-btn" onclick="closeVehicleDetail()" aria-label="Close"><i class="bi bi-x-lg"></i></button>
      </div>
    </div>
    <div class="modal-body" id="vdBody"></div>
    <form class="modal-body" id="vdEditForm" method="post" style="display:none;">
      <?= csrf_field() ?>
      <!-- Same two-column .detail-grid the view mode uses (Driver/Department
           side by side, etc.) so editing fills the same wide box instead of
           a plain single-column stacked form. -->
      <div class="detail-grid">
        <div class="edit-field">
          <label>Vehicle Name / Model <span class="required-mark">*</span></label>
          <input type="text" name="vehicle_name" id="vdEditName" required>
        </div>
        <div class="edit-field">
          <label>Plate Number <span class="required-mark">*</span></label>
          <input type="text" name="plate_no" id="vdEditPlate" required>
        </div>
        <div class="edit-field">
          <label>Type</label>
          <input type="text" name="type" id="vdEditType" list="vehicleTypeList" autocomplete="off">
        </div>
        <div class="edit-field">
          <label>Driver</label>
          <select name="driver_id" id="vdEditDriver">
            <option value="">— Unassigned —</option>
            <?php foreach ($personnel as $p): ?>
              <option value="<?= $p['id'] ?>"><?= esc($p['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="edit-field">
          <label>Department</label>
          <select name="department_id" id="vdEditDept">
            <option value="">— Unassigned —</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="edit-field">
          <label>GPS Device ID</label>
          <input type="text" name="gps_device_id" id="vdEditGpsDevice" oninput="syncGpsStatusField('vdEditGpsDevice', 'vdEditGps', 'vdGpsHint')" maxlength="50" pattern="\s*[A-Za-z0-9_\-]*\s*" title="Letters, numbers, dashes and underscores only" placeholder="Blank if no tracker">
        </div>
        <div class="edit-field">
          <label>GPS Status</label>
          <select name="gps_status" id="vdEditGps">
            <option>Online</option>
            <option>Offline</option>
          </select>
          <small id="vdGpsHint" style="display:none; opacity:.7;">Set automatically by the tracker.</small>
        </div>
        <div class="edit-field">
          <label>Inspection Status</label>
          <select name="inspection_status" id="vdEditInspection">
            <option>Completed</option>
            <option>Due Soon</option>
            <option>Expired</option>
          <?= \App\Models\ModuleStatusModel::options('inspection') ?>
          </select>
        </div>
        <div class="edit-field">
          <label>Availability</label>
          <select name="availability" id="vdEditAvailability">
            <option>Available</option>
            <option>In Use</option>
            <option>Maintenance</option>
            <option>Reserved</option>
            <option>Inactive</option>
          <?= \App\Models\ModuleStatusModel::options('vehicle') ?>
          </select>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" onclick="toggleVehicleEditMode(false)">Cancel</button>
        <button type="submit" class="btn-maroon">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
window.FU_SELF_REFRESH = true; // this page refreshes its own data (layout live-refresh skips it)

function esc(s) {
  const d = document.createElement('div');
  d.textContent = String(s ?? '');
  return d.innerHTML;
}

let vehicleDetails = <?= $vehicle_details_json ?? '{}' ?>;

let currentDetailVehicleId = null;

// Notes people have posted on a vehicle, newest first.
function renderVehicleNotes(notes) {
  if (!notes || !notes.length) return '<div class="vd-note-empty">No notes yet.</div>';
  return notes.map(n => `<div class="vd-note"><div class="vd-note-text">${esc(n.note)}</div><div class="vd-note-meta">${esc(n.by)} &middot; ${esc(n.at)}</div></div>`).join('');
}

async function postVehicleNote(id) {
  const box = document.getElementById('vdNoteText');
  const btn = document.getElementById('vdNoteBtn');
  const text = box.value.trim();
  if (!text) { uiToast('Write a note first.', true); return; }
  btn.disabled = true;
  try {
    const fd = new FormData();
    fd.append('note', text);
    const res = await fetch(`<?= base_url('vehicles/notes/') ?>${id}`, { method: 'POST', headers: csrfHeaders(), body: fd });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || !data.ok) { uiToast(data.error || 'The note could not be saved.', true); return; }
    const v = vehicleDetails[id];
    v.notes = [data.note].concat(v.notes || []);
    box.value = '';
    document.getElementById('vdNoteList').innerHTML = renderVehicleNotes(v.notes);
    uiToast('Note posted.');
  } finally {
    btn.disabled = false;
  }
}

function openVehicleDetail(id) {
  const v = vehicleDetails[id];
  if (!v) return;

  currentDetailVehicleId = id;
  document.getElementById('vdTitle').textContent = `${v.name} (${v.plate})`;

  // Always reopen in view mode, even if a previous vehicle was left mid-edit.
  document.getElementById('vdEditForm').style.display = 'none';
  document.getElementById('vdBody').style.display = 'block';
  document.getElementById('vdEditBtn').style.display = '';

  const pred = v.prediction && v.prediction.hasData
    ? `<div class="detail-row"><span>Predicted need</span><strong>${esc(v.prediction.predictedLiters30d)} L / 30 days</strong></div>
       <div class="detail-row"><span>Avg. consumption</span><strong>${esc(v.prediction.avgLPer100km)} L per 100km</strong></div>`
    : `<div class="detail-row"><span>Predicted need</span><strong>${(v.prediction && v.prediction.logsCount >= 1) ? 'Log 1 more fill-up to enable predictions' : 'No fuel logs yet'}</strong></div>`;

  const fuelRows = v.fuelLogs.length
    ? v.fuelLogs.map(f => `<tr><td>${esc(f.date)}</td><td>${esc(f.odo)} km</td><td>${esc(f.liters)} L</td><td>${esc(f.by || '—')}</td></tr>`).join('')
    : `<tr><td colspan="4">No fuel logs recorded yet.</td></tr>`;

  const tripRows = v.trips.length
    ? v.trips.map(t => `<tr><td>${esc(t.date)}</td><td>${esc(t.destination)}</td><td>${esc(t.driver)}</td><td>${esc(t.status)}</td></tr>`).join('')
    : `<tr><td colspan="4">No trip history recorded yet.</td></tr>`;

  document.getElementById('vdBody').innerHTML = `
    <div class="detail-section">
      <div class="detail-section-title">Vehicle Details</div>
      <div class="detail-grid">
        <div class="detail-row"><span>Driver</span><strong>${esc(v.driver)}</strong></div>
        <div class="detail-row"><span>Department</span><strong>${esc(v.department)}</strong></div>
        <div class="detail-row"><span>Type</span><strong>${esc(v.type)}</strong></div>
        <div class="detail-row"><span>Tire Pressure</span><strong>${esc(v.tirePressure)}</strong></div>
        <div class="detail-row"><span>GPS Device ID</span><strong>${esc(v.gpsDeviceId || 'Not assigned')}</strong></div>
        <div class="detail-row"><span>GPS Status</span><strong>${esc(v.gpsStatus)}</strong></div>
        <div class="detail-row"><span>Inspection</span><strong>${esc(v.inspection)}</strong></div>
        <div class="detail-row"><span>Availability</span><strong>${esc(v.availability)}</strong></div>
      </div>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Fuel</div>
      ${pred}
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Fuel Log History</div>
      <div class="history-table-wrap">
        <table class="history-table">
          <thead><tr><th>Date</th><th>Odometer</th><th>Filled</th><th>Logged By</th></tr></thead>
          <tbody>${fuelRows}</tbody>
        </table>
      </div>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Notes</div>
      <div class="vd-note-form">
        <textarea id="vdNoteText" rows="2" maxlength="1000" placeholder="Write a note about this vehicle…"></textarea>
        <button type="button" class="btn-add" id="vdNoteBtn" onclick="postVehicleNote(${id})">Post note</button>
      </div>
      <div id="vdNoteList">${renderVehicleNotes(v.notes)}</div>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Trip History</div>
      <div class="history-table-wrap">
        <table class="history-table">
          <thead><tr><th>Date</th><th>Destination</th><th>Driver</th><th>Status</th></tr></thead>
          <tbody>${tripRows}</tbody>
        </table>
      </div>
    </div>`;

  document.getElementById('vehicleDetailModal').style.display = 'flex';
  // The popup already scrolls internally (.modal-body) if it needs to —
  // without this, the page behind it stays scrollable too, showing a
  // second, confusing scrollbar at the edge of the browser window.
  document.body.style.overflow = 'hidden';
}

function closeVehicleDetail() {
  document.getElementById('vehicleDetailModal').style.display = 'none';
  document.body.style.overflow = '';
}

// A vehicle with a tracker gets its GPS status from the GPS server, so the
// dropdown is locked. Removing the ID unlocks it, starting at Offline.
function syncGpsStatusField(inputId, selectId, hintId) {
  const select = document.getElementById(selectId);
  const tracked = document.getElementById(inputId).value.trim() !== '';
  if (select.disabled && !tracked) select.value = 'Offline';
  select.disabled = tracked;
  document.getElementById(hintId).style.display = tracked ? 'block' : 'none';
}

// Swaps the view (#vdBody) and edit (#vdEditForm) content in place inside
// the same popup — same modal element, same size — instead of closing this
// one and opening a separate, differently-sized Edit modal.
function toggleVehicleEditMode(editing) {
  if (currentDetailVehicleId === null) return;
  const v = vehicleDetails[currentDetailVehicleId];
  if (!v) return;

  const body = document.getElementById('vdBody');
  const form = document.getElementById('vdEditForm');
  const editBtn = document.getElementById('vdEditBtn');

  if (editing) {
    form.action = '<?= base_url('vehicles/edit/') ?>' + currentDetailVehicleId;
    document.getElementById('vdEditName').value = v.name;
    document.getElementById('vdEditPlate').value = v.plate;
    document.getElementById('vdEditType').value = v.type;
    document.getElementById('vdEditDriver').value = v.driverId ?? '';
    document.getElementById('vdEditDept').value = v.departmentId ?? '';
    document.getElementById('vdEditGpsDevice').value = v.gpsDeviceId ?? '';
    document.getElementById('vdEditGps').value = v.gpsStatus;
    syncGpsStatusField('vdEditGpsDevice', 'vdEditGps', 'vdGpsHint');
    document.getElementById('vdEditInspection').value = v.inspection;
    document.getElementById('vdEditAvailability').value = v.availability;

    document.getElementById('vdTitle').textContent = `Edit ${v.name} (${v.plate})`;
    body.style.display = 'none';
    form.style.display = 'block';
    editBtn.style.display = 'none';
  } else {
    document.getElementById('vdTitle').textContent = `${v.name} (${v.plate})`;
    form.style.display = 'none';
    body.style.display = 'block';
    editBtn.style.display = '';
  }
}

function openFuelLogModal(vehicleId, vehicleName) {
  document.getElementById('fuelLogVehicleName').textContent = vehicleName;
  document.getElementById('fuelLogForm').action = `<?= base_url('vehicles/logFuel/') ?>${vehicleId}`;
  document.getElementById('fuelLogModal').style.display = 'flex';
}

let vehiclesCard = ''; // the summary card clicked, if any

function filterVehiclesTable() {
  const search = document.getElementById('vehiclesSearch').value.toLowerCase();
  const type = document.getElementById('vehiclesType').value.toLowerCase().trim();
  const availability = document.getElementById('vehiclesAvailability').value.toLowerCase();
  const cell = (row, i) => (row.children[i]?.textContent ?? '').trim().toLowerCase();

  fuStatCards({
    rows: document.querySelectorAll('#vehiclesTable tbody tr.vehicle-row'),
    inScope: row => row.textContent.toLowerCase().includes(search)
      && (!type || cell(row, 2) === type)
      && (!availability || cell(row, 8) === availability),
    tests: {
      total: null,
      available: row => cell(row, 8) === 'available',
      inuse: row => cell(row, 8) === 'in use',
      maintenance: row => cell(row, 6) === 'expired' || cell(row, 8) === 'maintenance',
    },
    selected: vehiclesCard,
    show: (row, visible) => { row.style.display = visible ? '' : 'none'; },
  });
}

let vehiclesOriginalOrder = null;

function applyVehiclesSort(value) {
  const tbody = document.querySelector('#vehiclesTable tbody');
  if (!tbody) return;

  if (!vehiclesOriginalOrder) {
    vehiclesOriginalOrder = Array.from(tbody.querySelectorAll('tr'));
  }

  // Called with no argument by refreshVehicles() to re-apply whatever sort
  // is currently active — read it back from the dropdown's own state.
  if (value === undefined) {
    value = document.querySelector('#vehiclesSortDD .dd-select-option.selected')?.dataset.value ?? '';
  }
  if (!value) {
    vehiclesOriginalOrder.forEach(row => tbody.appendChild(row));
    return;
  }

  const [colIndexStr, direction] = value.split('-');
  const colIndex = parseInt(colIndexStr, 10);
  const ascending = direction === 'asc';

  const rows = Array.from(tbody.querySelectorAll('tr')).filter(r => r.children.length > 1);
  rows.sort((a, b) => {
    const aText = a.children[colIndex]?.innerText.trim() ?? '';
    const bText = b.children[colIndex]?.innerText.trim() ?? '';
    const cmp = aText.localeCompare(bText, undefined, { sensitivity: 'base' });
    return ascending ? cmp : -cmp;
  });

  rows.forEach(row => tbody.appendChild(row));
}

function toggleVehicleFilterMenu() {
  const popup = document.getElementById('vehicleFilterPopup');
  popup.classList.toggle('visible');
}

document.addEventListener('click', e => {
  const wrapper = document.querySelector('.filter-menu-wrapper');
  const popup = document.getElementById('vehicleFilterPopup');
  if (!wrapper.contains(e.target)) {
    popup.classList.remove('visible');
  }
});

// Clicking a summary card narrows the table to that card; the search box and filters stay applied.
function filterVehiclesByStat(kind) {
  vehiclesCard = fuPickCard(vehiclesCard, kind || 'total', 'total');
  filterVehiclesTable();
}

document.querySelectorAll('.stat-card-clickable').forEach(card => {
  card.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      card.click();
    }
  });
});

// Arriving from the Dashboard's stat boxes (e.g. vehicles?filter=inuse).
const vehiclesUrlFilter = new URLSearchParams(window.location.search).get('filter');
if (vehiclesUrlFilter) filterVehiclesByStat(vehiclesUrlFilter);

// Arriving from the GPS Tracker's Vehicle Profile popup's edit pencil
// (e.g. vehicles?edit=6) — jump straight into that vehicle's detail popup,
// already switched to edit mode.
const vehiclesUrlEdit = new URLSearchParams(window.location.search).get('edit');
if (vehiclesUrlEdit) {
  openVehicleDetail(Number(vehiclesUrlEdit));
  toggleVehicleEditMode(true);
}

// Polls the same data index() renders with, as JSON with the table rows
// pre-rendered as HTML (VehicleController::refreshData() — see
// Vehicles/_rows.php for why rows come back as HTML, not raw data). Leaves
// the detail/edit/fuel-log popups alone if one is open — only the table
// and stat cards update live.
async function refreshVehicles() {
  if (document.querySelector('.ra-menu.open')) return; // an actions menu is open: don't redraw the row under it
  if (document.getElementById('vehicleDetailModal')?.style.display === 'flex') return;
  if (document.getElementById('fuelLogModal')?.style.display === 'flex') return;
  if (document.querySelector('#vehiclesTableBody .bulk-check:checked') || document.querySelector('table.bulk-mode')) return; // rows are ticked: don't redraw the table under the user

  try {
    const res = await fetch('<?= base_url('vehicles/refresh') ?>', { headers: csrfHeaders() });
    if (!res.ok) return;
    const data = await res.json();

    const vehicleRowsChanged = data.rows_html !== window.__lastVehicleRowsHtml;
    if (vehicleRowsChanged) {
      window.__lastVehicleRowsHtml = data.rows_html;
      document.getElementById('vehiclesTableBody').innerHTML = data.rows_html;
      // The old cached row order now points at detached nodes — clear it so
      // the next sort/"Default" recaptures fresh ones from the new rows.
      vehiclesOriginalOrder = null;
    }
    vehicleDetails = data.vehicle_details_json ? JSON.parse(data.vehicle_details_json) : vehicleDetails;

    // Re-apply whatever search/type/availability filter and sort the user
    // currently has set — fresh rows would otherwise show unfiltered.
    filterVehiclesTable(); // also recounts the summary cards
    if (vehicleRowsChanged) applyVehiclesSort();
  } catch (e) {
    // Silent — a missed refresh just tries again next interval.
  }
}
setInterval(refreshVehicles, 20000);
</script>

<!-- ADD MODAL -->
<div class="modal" id="addModal">
  <div class="modal-box">
    <h3>Add Vehicle</h3>
    <form action="<?= base_url('vehicles/add') ?>" method="post">
      <?= csrf_field() ?>
      <p class="required-note">Fields marked <span class="required-mark">*</span> are required.</p>
      <label>Vehicle Name / Model <span class="required-mark">*</span></label>
      <input type="text" name="vehicle_name" placeholder="e.g. Toyota Hiace" required>
      <label>Plate Number <span class="required-mark">*</span></label>
      <input type="text" name="plate_no" placeholder="e.g. ABC-1234" required>
      <label>Type</label>
      <input type="text" name="type" placeholder="e.g. Van" list="vehicleTypeList" autocomplete="off">
      <?php /* Types already used by registered vehicles, offered as suggestions while typing */ ?>
      <datalist id="vehicleTypeList">
        <?php foreach (array_values(array_unique(array_filter(array_map(static fn($v) => trim((string) ($v['type'] ?? '')), $vehicles ?? [])))) as $typeName): ?>
          <option value="<?= esc($typeName, 'attr') ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <label>Driver</label>
      <select name="driver_id">
        <option value="">— Unassigned —</option>
        <?php foreach ($personnel as $p): ?>
          <option value="<?= $p['id'] ?>"><?= esc($p['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <label>Department</label>
      <select name="department_id">
        <option value="">— Unassigned —</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <label>GPS Device ID</label>
      <input type="text" name="gps_device_id" id="addGpsDevice" oninput="syncGpsStatusField('addGpsDevice', 'addGpsStatus', 'addGpsHint')" maxlength="50" pattern="\s*[A-Za-z0-9_\-]*\s*" title="Letters, numbers, dashes and underscores only" placeholder="Tracker ID in Traccar (optional)">
      <label>GPS Status</label>
      <select name="gps_status" id="addGpsStatus">
        <option>Online</option>
        <option selected>Offline</option>
      </select>
      <small id="addGpsHint" style="display:none; opacity:.7;">Set automatically by the tracker.</small>
      <label>Inspection Status</label>
      <select name="inspection_status">
        <option>Completed</option>
        <option selected>Due Soon</option>
        <option>Expired</option>
      <?= \App\Models\ModuleStatusModel::options('inspection') ?>
      </select>
      <label>Availability</label>
      <select name="availability">
        <option selected>Available</option>
        <option>In Use</option>
        <option>Maintenance</option>
        <option>Reserved</option>
        <option>Inactive</option>
      <?= \App\Models\ModuleStatusModel::options('vehicle') ?>
      </select>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addModal').style.display='none'">Cancel</button>
        <button type="submit" class="btn-maroon">Save</button>
      </div>
    </form>
  </div>
</div>

<?= $this->endSection() ?>
