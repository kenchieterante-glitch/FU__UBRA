<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
  $areas_json = $areas_json ?? '{}';
  $staff_json = $staff_json ?? '[]';
  $checklists_json = $checklists_json ?? '{}';
  $inventory_json = $inventory_json ?? '[]';
  $refill_log_json = $refill_log_json ?? '[]';
  $zone_total = $zone_total ?? 0;
  $zone_cleaned = $zone_cleaned ?? 0;
?>

<div class="page-header">
  <div>
    <h1>Janitorial Monitoring</h1>
    <p class="page-subtitle">Campus janitorial readiness, active shifts, and consumable stock overview.</p>
  </div>
</div>

<div class="stat-cards" id="janitorialSummary"></div>

<div class="sj-wrapper">
  <!-- ── SUB-TABS FOR JANITORIAL ─────────────────────────────────────────── -->
  <div class="sub-tabs">
    <button class="sub-tab active" onclick="switchJanTab('janmap')">
      <i class="bi bi-map-fill"></i> Campus Map
    </button>
    <button class="sub-tab" onclick="switchJanTab('shifts')">
      <i class="bi bi-people-fill"></i> Active Shifts
    </button>
    <button class="sub-tab" onclick="switchJanTab('inventory')">
      <i class="bi bi-box-seam-fill"></i> Consumable Inventory
    </button>
  </div>

  <!-- ── JANITORIAL MAP ───────────────────────────────────────── -->
  <div id="janitorial-janmap" class="sub-pane active">
    <div class="map-bar">
      <div class="map-bar-label"><i class="bi bi-geo-alt"></i> Campus map</div>
      <div class="map-tool-icons">
        <div class="view-switch" data-default="grid" data-map="#janMapSection" data-list="#janZoneListCard" role="group" aria-label="Choose view"><button type="button" data-view="list" title="List view" aria-label="List view"><i class="bi bi-check2 vs-check"></i><i class="bi bi-list-ul"></i></button><button type="button" data-view="grid" title="Map view" aria-label="Map view"><i class="bi bi-check2 vs-check"></i><i class="bi bi-map"></i></button></div>
        <button type="button" class="map-tool-btn active" id="janToggleBtn" onclick="toggleJanMap()" title="Show / hide the campus map" aria-label="Show or hide the campus map" style="display:none"><i class="bi bi-map"></i></button>
      </div>
    </div>
    <div id="janMapSection">
    <div class="map-layout" id="janMapLayout">
      <div class="map-container" id="janMapContainer">
        <div class="map-search-row">
          <div class="map-search-box map-search-dropdown">
            <i class="bi bi-building"></i>
            <select id="janMapBuildingSelect" onchange="onJanMapBuildingSelect(this.value)">
              <option value="">— Select a Building —</option>
            </select>
          </div>
        </div>
        <div class="map-legend-toggle-wrap">
          <div class="map-legend-row">
          <button type="button" class="map-legend-btn" id="janMapLegendBtn" onclick="toggleJanMapLegend()" aria-label="Toggle legend">
            <i class="bi bi-funnel"></i> Legend
          </button>
          </div>
          <div class="map-legend-popup" id="janMapLegendPopup">
            <div class="map-legend">
              <span class="leg-title">Zone Status</span>
              <span class="leg-item leg-clickable" data-status="clean" onclick="filterMapByStatus('clean')" role="button" tabindex="0"><span class="leg-dot leg-dot-green"></span> Clean</span>
              <span class="leg-item leg-clickable" data-status="pending" onclick="filterMapByStatus('pending')" role="button" tabindex="0"><span class="leg-dot leg-dot-amber"></span> Pending</span>
              <span class="leg-item leg-clickable" data-status="needs" onclick="filterMapByStatus('needs')" role="button" tabindex="0"><span class="leg-dot leg-dot-red"></span> Needs to Clean</span>
              <span class="leg-item leg-clickable" data-status="untracked" onclick="filterMapByStatus('untracked')" role="button" tabindex="0"><span class="leg-dot leg-dot-gray"></span> Not a Janitorial Zone</span>
            </div>
          </div>
        </div>

        <svg id="janImgSVG" xmlns="http://www.w3.org/2000/svg" style="width:100%;height:auto;max-height:640px;background:#ffffff;"></svg>
        <svg id="janSVG" viewBox="0 0 950 900" xmlns="http://www.w3.org/2000/svg" style="display:none">
          <rect id="z-main" class="campus-area jan-area" x="280" y="175" width="205" height="430" rx="4" fill="transparent" stroke="#2a2a2a" stroke-width="1.4" data-name="Main evacuation open space" data-cat="Assembly zone — no building number" onclick="selectJanMapBuilding(this)"/>
          <line x1="382" y1="175" x2="382" y2="605" stroke="#2a2a2a" stroke-width="1" opacity=".6" />
          <line x1="280" y1="390" x2="485" y2="390" stroke="#2a2a2a" stroke-width="1" opacity=".6" />
          <text x="382" y="385" class="num" style="font-size:12px;">MAIN EVACUATION</text>
          <text x="382" y="398" class="num" style="font-size:12px;">OPEN SPACE</text>
          <g id="flows"></g>
          <g id="buildings"></g>
          <g id="extinguishers"></g>
        </svg>
      </div>

      <!-- Janitorial Drill Panel -->
      <div class="drill-panel jan-drill" id="janDrillPanel" style="display:none">
        <div class="dp-header">
          <div>
            <div class="dp-title" id="janDpTitle">Select an area</div>
            <div class="dp-sub">Janitorial Checklist & Assignment</div>
          </div>
          <button class="dp-close" onclick="closeJanDrill()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="janDpContent"></div>
      </div>
    </div>
    </div>

    <!-- ── TABULATED LIST: under the map, stays visible when the map is closed ── -->
    <div class="guard-card" id="janZoneListCard" style="padding:18px;margin-top:16px;">
      <div class="dp-section-title"><i class="bi bi-list-ul"></i> Janitorial Zone List</div>
      <div class="table-wrap" id="janZoneListWrap">
        <table class="sj-table" id="janZoneTable">
          <thead><tr><th>Zone</th><th>Assigned Staff</th><th>Shift</th><th>Tasks Done</th><th>Status</th></tr></thead>
          <tbody id="janZoneTableBody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ── ACTIVE SHIFTS ───────────────────────────────────────── -->
  <div id="janitorial-shifts" class="sub-pane">
    <div class="pane-header">
      <h2 class="pane-title"><i class="bi bi-people-fill"></i> Active Shift Assignments</h2>
      <div class="pane-header-actions">
        <!-- Janitors check off tasks from their phones (the FU-UBRA mobile
             app's /api/janitorial/* endpoints) straight into the same
             janitorial_assignments/janitorial_tasks rows this page reads —
             this just re-fetches them without a full page reload. Also
             polled automatically; see refreshJanitorialData() below. -->
        <button type="button" class="btn-refresh-record" id="janShiftsRefreshBtn" onclick="refreshJanitorialData(false)" title="Refresh from the mobile app">
          <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
        <button class="btn-add-record" onclick="openAddShiftModal()"><i class="bi bi-plus-lg"></i> Assign Staff</button>
      </div>
    </div>
    <div class="shift-filter-row" id="shiftFilterRow">
      <button class="shift-filter-chip" data-kind="" onclick="filterShiftsByStat('')">All</button>
      <button class="shift-filter-chip" data-kind="done" onclick="filterShiftsByStat('done')">Completed</button>
      <button class="shift-filter-chip" data-kind="pending" onclick="filterShiftsByStat('pending')">Pending</button>
      <select id="shiftFloorFilter" class="shift-floor-filter" onchange="filterShiftsByFloor(this.value)">
        <option value="">All floors</option>
      </select>
    </div>
    <div class="shift-cards" id="shiftCards"></div>
  </div>

  <!-- ── CONSUMABLE INVENTORY ─────────────────────────────────── -->
  <div id="janitorial-inventory" class="sub-pane">
    <div class="pane-header">
      <h2 class="pane-title"><i class="bi bi-box-seam-fill"></i> Consumable Inventory & Refill Log</h2>
      <div class="pane-header-actions">
        <!-- Janitors report remaining stock from the mobile app straight
             into consumable_inventory — see the note on the Active Shifts
             Refresh button above; same mechanism, same endpoint. -->
        <button type="button" class="btn-refresh-record" id="janInventoryRefreshBtn" onclick="refreshJanitorialData(false)" title="Refresh from the mobile app">
          <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
        <button class="btn-add-record" onclick="openAddInventoryModal()"><i class="bi bi-plus-lg"></i> Add Item</button>
      </div>
    </div>
    <div class="shift-filter-row" id="inventoryFilterRow">
      <button class="shift-filter-chip" data-kind="" onclick="filterInventoryByStat('')">All</button>
      <button class="shift-filter-chip" data-kind="low" onclick="filterInventoryByStat('low')">Low Stock</button>
      <button class="shift-filter-chip" data-kind="out" onclick="filterInventoryByStat('out')">Out of Stock</button>
      <div class="icon-select-wrap">
        <i class="bi bi-building"></i>
        <select id="inventoryBuildingFilter" class="shift-floor-filter icon-select" onchange="filterInventoryByBuilding(this.value)">
          <option value="">All buildings</option>
        </select>
      </div>
    </div>
    <div class="table-wrap">
      <table class="sj-table">
        <thead>
          <tr><th>Item</th><th>Category</th><th>Unit</th><th>Location</th><th>Current Stock</th><th>Last Refill</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody id="inventoryBody"></tbody>
      </table>
    </div>

    <div class="pane-header" style="margin-top:28px;">
      <h2 class="pane-title"><i class="bi bi-clock-history"></i> Refill Log</h2>
    </div>
    <div class="table-wrap">
      <table class="sj-table" data-no-bulk data-no-page>
        <thead>
          <tr><th>Item</th><th>Quantity Added</th><th>Date &amp; Time</th><th>Performed By</th></tr>
        </thead>
        <tbody id="refillLogBody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── MODALS ───────────────────────────────────────────────────────── -->
<!-- Shared Create/Edit popup — asEditId is empty for a brand-new assignment
     (POSTs to assignStaff) or holds an assignment id when editing an
     existing one (POSTs to updateAssignment/<id> instead). Same pattern as
     Tools/Vehicles' shared view+edit modals elsewhere in the app. -->
<div id="assignStaffModal" class="sj-modal-overlay" style="display:none">
  <div class="sj-modal">
    <div class="sj-modal-header">
      <h3 id="asModalTitle"><i class="bi bi-person-plus-fill"></i> Assign Staff</h3>
    </div>
    <div class="sj-modal-body">
      <input type="hidden" id="asEditId" value="">
      <div class="form-grid2">
        <div class="fg"><label>Staff Name</label><input type="text" id="asStaffName" placeholder="e.g. Dela Cruz, J."></div>
        <div class="fg"><label>Zone</label>
          <select id="asZone">
            <option value="">— Select zone —</option>
            <option>Admin Building</option>
            <option>Library</option>
            <option>Science Building</option>
            <option>Gymnasium</option>
            <option>Canteen</option>
            <option>Engineering</option>
            <option>CCS Building</option>
            <option>Clinic</option>
          </select>
        </div>
        <div class="fg"><label>Floor <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
          <select id="asFloor">
            <option value="">— Unspecified —</option>
            <option>Ground Floor</option>
            <option>1st Floor</option>
            <option>2nd Floor</option>
            <option>3rd Floor</option>
            <option>4th Floor</option>
          </select>
        </div>
        <div class="fg"><label>Priority</label>
          <select id="asPriority">
            <option value="Routine">Routine</option>
            <option value="Urgent">Urgent — clean ASAP</option>
          </select>
        </div>
        <div class="fg"><label>Shift Start</label><input type="time" id="asShiftStart"></div>
        <div class="fg"><label>Shift End</label><input type="time" id="asShiftEnd"></div>
      </div>
      <div class="fg" id="asTasksField" style="margin-top:.6rem">
        <label>Checklist Tasks <span style="font-weight:400;color:var(--muted)">(one per line)</span></label>
        <textarea id="asTasks" rows="4" placeholder="Sweep corridors&#10;Mop hallway&#10;Empty trash bins"></textarea>
      </div>
    </div>
    <div class="sj-modal-footer">
      <button class="btn-cancel" onclick="closeInventoryModal('assignStaffModal')">Cancel</button>
      <button class="btn-maroon-sm" id="asSaveBtn" onclick="saveAssignStaff()"><i class="bi bi-floppy-fill"></i> Assign</button>
    </div>
  </div>
</div>

<div id="addInventoryModal" class="sj-modal-overlay" style="display:none">
  <div class="sj-modal">
    <div class="sj-modal-header">
      <h3><i class="bi bi-box-seam-fill"></i> Add Inventory Item</h3>
    </div>
    <div class="sj-modal-body">
      <div class="form-grid2">
        <div class="fg"><label>Item Name</label><input type="text" id="invName" placeholder="e.g. Broom"></div>
        <div class="fg"><label>Category</label>
          <select id="invCat"><option>Cleaning Detergent</option><option>Tools</option><option>Disposable</option><option>Equipment</option></select>
        </div>
        <div class="fg"><label>Unit</label><input type="text" id="invUnit" placeholder="Liters / Pieces / Rolls"></div>
        <div class="fg"><label>Building <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
          <select id="invBuilding">
            <option value="">— Unspecified —</option>
            <option>Admin Building</option>
            <option>Library</option>
            <option>Science Building</option>
            <option>Gymnasium</option>
            <option>Canteen</option>
            <option>Engineering</option>
            <option>CCS Building</option>
            <option>Clinic</option>
          </select>
        </div>
        <div class="fg"><label>Floor <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
          <select id="invFloor">
            <option value="">— Unspecified —</option>
            <option>Ground Floor</option>
            <option>1st Floor</option>
            <option>2nd Floor</option>
            <option>3rd Floor</option>
            <option>4th Floor</option>
          </select>
        </div>
        <div class="fg"><label>Specific Place <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
          <input type="text" id="invPlace" placeholder="e.g. Janitor's closet, Storage Room 2"></div>
        <div class="fg"><label>Current Stock</label><input type="number" id="invStock" placeholder="e.g. 20"></div>
        <div class="fg"><label>Reorder Threshold</label><input type="number" id="invReorder" placeholder="e.g. 5"></div>
      </div>
    </div>
    <div class="sj-modal-footer">
      <button class="btn-cancel" onclick="closeInventoryModal('addInventoryModal')">Cancel</button>
      <button class="btn-maroon-sm" onclick="saveInventoryItem()">Add Item</button>
    </div>
  </div>
</div>

<!-- Refill history popup — opened by clicking an item's Last Refill date;
     shows that item's own entries from refill_log instead of the mixed,
     all-items log table below the inventory list. -->
<div id="itemRefillHistoryModal" class="sj-modal-overlay" style="display:none">
  <div class="sj-modal">
    <div class="sj-modal-header">
      <h3 id="rhModalTitle"><i class="bi bi-clock-history"></i> Refill History</h3>
    </div>
    <div class="sj-modal-body">
      <div class="table-wrap">
        <table class="sj-table">
          <thead>
            <tr><th>Quantity Added</th><th>Date &amp; Time</th><th>Performed By</th></tr>
          </thead>
          <tbody id="rhModalBody"></tbody>
        </table>
      </div>
    </div>
    <div class="sj-modal-footer">
      <button class="btn-cancel" onclick="closeInventoryModal('itemRefillHistoryModal')">Close</button>
    </div>
  </div>
</div>

<!-- Restock modal — same look as Equipment Management's Restock modal, for consistency -->
<div class="modal" id="restockModal">
  <div class="modal-box">
    <div class="refill-header">
      <h3>Restock</h3>
    </div>
    <p class="refill-subtitle">Refill "<span id="restockItemName"></span>"</p>
    <div class="refill-stepper">
      <button type="button" onclick="stepRestockQty(-1)" aria-label="Decrease quantity">&minus;</button>
      <input type="number" id="restockQtyInput" value="1" min="1">
      <button type="button" onclick="stepRestockQty(1)" aria-label="Increase quantity">+</button>
    </div>
    <div class="modal-actions">
      <button type="button" onclick="document.getElementById('restockModal').style.display='none'">Cancel</button>
      <button type="button" class="btn-approve" onclick="confirmRestock()">Confirm Refill</button>
    </div>
  </div>
</div>

<script src="<?= base_url('Assets/js/campus-map.js') ?>?v=<?= @filemtime(FCPATH . 'Assets/js/campus-map.js') ?>"></script>
<script>
window.FU_SELF_REFRESH = true; // this page refreshes its own data (layout live-refresh skips it)

function esc(s) {
  const d = document.createElement('div');
  d.textContent = String(s ?? '');
  return d.innerHTML;
}

// All zone, staff, checklist, and inventory data below comes straight from the
// database (janitorial_assignments, janitorial_tasks, consumable_inventory) —
// see JanitorialController::index(). No hardcoded demo values.
// let, not const, on the ones refreshJanitorialData() below replaces
// wholesale on each refresh/poll — AREAS is the exception since the zone
// list itself essentially never changes, only what's assigned within it.
let AREAS = <?= $areas_json ?>;
const janAreaStatuses = {};
let janStaff = <?= $staff_json ?>;
let janAreaChecklists = <?= $checklists_json ?>;
let inventoryItems = <?= $inventory_json ?>;
let refillLogEntries = <?= $refill_log_json ?>;
// Zone counts (not per-shift) — a zone with two staff assigned counts as
// "cleaned" once at least one of them finishes all of their own tasks. See
// JanitorialController::index() for the aggregation.
let zoneTotal = <?= (int) $zone_total ?>;
let zoneCleaned = <?= (int) $zone_cleaned ?>;

// ── Sync with the mobile app ────────────────────────────────────────
// Janitors check off tasks and report consumable stock from their phones
// via the FU-UBRA mobile app's own /api/janitorial/* endpoints — those
// write straight into the same janitorial_assignments/janitorial_tasks/
// consumable_inventory rows this page reads. So there's nothing to
// literally "import" — the fix is just re-fetching what's already in the
// database, since a plain page load only reads it once. Polled
// automatically, plus the Refresh buttons on both tabs for an instant check.
let janitorialRefreshInFlight = false;

function refreshJanitorialData(isPoll) {
  if (janitorialRefreshInFlight) return;
  janitorialRefreshInFlight = true;

  const btns = [document.getElementById('janShiftsRefreshBtn'), document.getElementById('janInventoryRefreshBtn')];
  if (!isPoll) btns.forEach(b => b && b.classList.add('spinning'));

  fetch('<?= base_url('janitorial/refresh') ?>')
    .then(r => r.json())
    .then(data => {
      AREAS = data.areas || AREAS;
      janStaff = data.staff || [];
      janAreaChecklists = data.checklists || {};
      inventoryItems = data.inventory || [];
      refillLogEntries = data.refill_log || [];
      zoneTotal = data.zone_total || 0;
      zoneCleaned = data.zone_cleaned || 0;

      renderShiftCards();
      renderInventory();
      renderRefillLog();
      renderJanitorialSummary();
      drawJanImageMap();
renderJanZoneList();

      if (!isPoll) showToast('Synced with the mobile app.');
    })
    .catch(() => {
      if (!isPoll) showToast('Could not refresh — check your connection.', true);
    })
    .finally(() => {
      janitorialRefreshInFlight = false;
      if (!isPoll) btns.forEach(b => b && b.classList.remove('spinning'));
    });
}

// Auto-poll every 20s while this page stays open, same idea as GPS
// Tracker's live-tracking poll — a silent background refresh, not a
// full page reload, so it never disturbs whatever you're doing (typing
// in a modal, mid-scroll, etc).
setInterval(() => refreshJanitorialData(true), 20000);

function getJanStatusValue(areaKey) {
  const explicit = janAreaStatuses[areaKey];
  if (explicit === 'clean' || explicit === 'pending' || explicit === 'needs') {
    return explicit;
  }

  if (areaKey && janAreaChecklists[areaKey]) {
    const data = janAreaChecklists[areaKey];
    // A zone with several staff (e.g. CCS Building) reads "Clean" as soon as
    // any one of them finishes all of their own tasks — matches the
    // Janitorial Completion stat, which counts zones the same way.
    if (data.anyStaffDone) return 'clean';
    const done = data.tasks.filter(t => t.done).length;
    const total = data.tasks.length;
    if (total === 0) return 'untracked';
    const pct = Math.round((done / total) * 100);
    if (pct === 100) return 'clean';
    if (pct >= 50) return 'pending';
    return 'needs';
}

  // Most buildings on this map aren't assigned janitorial zones at all
  // (only the 8 real ones are) — those must read as neutral/untracked,
  // not amber "pending", or every unassigned building looks unfinished.
  return 'untracked';
}

function getJanStatusDisplay(areaKey) {
  const value = getJanStatusValue(areaKey);
  if (value === 'clean') return { label: 'Clean', value: 'clean' };
  if (value === 'pending') return { label: 'Pending', value: 'pending' };
  if (value === 'untracked') return { label: 'Not a Janitorial Zone', value: 'untracked' };
  return { label: 'Needs to Clean', value: 'needs' };
}

// Full reload after a save (data is server-rendered JSON), but come back to the
// same tab and show the success toast there — a plain reload dropped the user
// on the default Campus Map tab.
function reloadOnTab(tab, message) {
  try { sessionStorage.setItem('janAfterReload', JSON.stringify({ tab, message })); } catch (e) {}
  window.location.reload();
}

// Tabulated list of every janitorial zone, from the same checklist data the map is coloured from.
function renderJanZoneList() {
  const body = document.getElementById('janZoneTableBody');
  if (!body) return;
  const label = { clean: ['Clean', 'tt-badge zb-done'], pending: ['Pending', 'tt-badge zb-needs'], needs: ['Needs to Clean', 'tt-badge zb-overdue'], untracked: ['No tasks', 'tt-badge zb-needs'] };
  const rows = Object.keys(janAreaChecklists).map(key => {
    const d = janAreaChecklists[key];
    const done = (d.tasks || []).filter(t => t.done).length, total = (d.tasks || []).length;
    const st = label[getJanStatusValue(key)] || label.untracked;
    return '<tr><td><strong>' + esc(AREAS[key]?.name || key) + '</strong></td><td>' + esc(d.staff || '—') + '</td><td>' + esc(d.shift || '—') + '</td><td>' + done + ' / ' + total + '</td><td><span class="' + st[1] + '">' + st[0] + '</span></td></tr>';
  });
  setRowsHtml(body, rows.length ? rows.join('') : '<tr><td colspan="5" class="empty-row">No janitorial zones yet.</td></tr>');
}

// The campus map is open by default; Close hides it and the Map icon brings it back.
function toggleJanMap() {
  const sec = document.getElementById('janMapSection');
  const show = sec.style.display === 'none';
  sec.style.display = show ? '' : 'none';
  document.getElementById('janToggleBtn').classList.toggle('active', show);
}

function switchJanTab(id) {
  document.querySelectorAll('.sub-tab').forEach(t => t.classList.toggle('active', t.getAttribute('onclick').includes("'"+id+"'")));
  document.querySelectorAll('.sub-pane').forEach(p => p.classList.toggle('active', p.id === 'janitorial-'+id));
  if (id==='shifts') renderShiftCards();
  if (id==='inventory') { renderInventory(); renderRefillLog(); }
}

// Which floor tab is currently showing per area — reset to the first
// floor (Ground Floor, when present) every time a different area is
// drilled into.
let currentJanArea = null;
let currentJanFloor = null;

function janDrillDown(area) {
  document.querySelectorAll('.jan-area').forEach(g => g.classList.remove('area-selected'));
  const el = document.querySelector(`.jan-area[data-area-key="${area}"]`);
  if (el) el.classList.add('area-selected');

  document.getElementById('janMapLayout').classList.add('drilled');

  const data = janAreaChecklists[area];
  if (!data) return;

  currentJanArea = area;
  currentJanFloor = Object.keys(data.byFloor || {})[0] || null;

  renderJanDrillPanel(area);
}

// Re-renders the whole drill panel (assigned-staff summary card, floor
// tabs, and the checklist for currentJanFloor) — called on first drill-in
// and again whenever a floor tab is clicked.
function renderJanDrillPanel(area) {
  const data = janAreaChecklists[area];
  if (!data) return;

  const name = AREAS[area]?.name || area;
  const status = getJanStatusDisplay(area);
  document.getElementById('janDpTitle').textContent = name;

  const floors = Object.keys(data.byFloor || {});
  const floorData = currentJanFloor && data.byFloor ? data.byFloor[currentJanFloor] : null;
  // A zone with only one floor (or no floor breakdown at all) skips the
  // tabs entirely and just shows the zone's merged checklist — no point
  // showing a single-item tab row.
  const tasks = floorData ? floorData.tasks : data.tasks;
  const cleanerLabel = floorData ? floorData.staff : data.staff;
  const shiftLabel = floorData ? floorData.shift : data.shift;

  let html = `
  <div class="jan-assigned-card">
    <div class="jac-av st-${status.value}">${data.staff.charAt(0)}</div>
    <div>
      <div class="jac-name">${data.staff}</div>
      <div class="jac-meta">Cleaner: <strong>${data.staff}</strong></div>
      <div class="jac-meta">Status: <strong>${status.label}</strong></div>
      <div class="jac-meta">Shift: ${data.shift} &nbsp;|&nbsp; Zone: ${name}</div>
      <div class="jac-meta"><i class="bi bi-calendar3"></i> ${new Date().toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'})} &nbsp;|&nbsp; <i class="bi bi-clock"></i> ${new Date().toLocaleTimeString('en-PH',{hour:'2-digit',minute:'2-digit'})}</div>
    </div>
  </div>`;

  if (floors.length > 1) {
    // Same .floor-tabs/.floor-tab/.floor-count classes the Safety map's
    // building drill-down already uses (safety.css) — this page shares
    // that stylesheet, so the floor tabs look identical in both places.
    html += `<div class="floor-tabs">` + floors.map(f => {
      const fTasks = data.byFloor[f].tasks;
      const fDone = fTasks.filter(t => t.done).length;
      return `<button type="button" class="floor-tab ${f === currentJanFloor ? 'active' : ''}" onclick="selectJanFloor('${f}')">${esc(f)} <span class="floor-count">${fDone}/${fTasks.length}</span></button>`;
    }).join('') + `</div>`;
  }

  if (floorData) {
    html += `<div class="jan-floor-meta">Cleaner: <strong>${esc(cleanerLabel)}</strong> &nbsp;|&nbsp; Shift: ${esc(shiftLabel)}</div>`;
  }

  html += `<div class="jan-checklist">`;

  tasks.forEach((t,i) => {
    html += `
    <label class="jcl-item ${t.done?'done':''}" title="Marked ${t.done ? 'done' : 'pending'} by the assigned staff via the mobile app — read-only here">
      <input type="checkbox" ${t.done?'checked':''} disabled>
      <span class="jcl-text">${t.t}</span>
      ${t.done ? `<span class="jcl-time"><i class="bi bi-check-circle-fill"></i> ${t.time}</span>` : '<span class="jcl-time pending">Pending</span>'}
    </label>`;
  });

  if (!tasks.length) {
    html += `<div class="no-data">No checklist tasks recorded${floorData ? ' for this floor' : ''} yet.</div>`;
  }

  html += `</div>`;
  document.getElementById('janDpContent').innerHTML = html;
  const drillPanel = document.getElementById('janDrillPanel');
  drillPanel.classList.remove('st-clean', 'st-pending', 'st-needs');
  drillPanel.classList.add(`st-${status.value}`);
  drillPanel.style.display = 'block';
}

function selectJanFloor(floor) {
  currentJanFloor = floor;
  renderJanDrillPanel(currentJanArea);
}

function selectJanMapBuilding(el) {
  document.querySelectorAll('#janSVG .jan-area').forEach(g => g.classList.remove('area-selected'));
  el.classList.add('area-selected');
  document.getElementById('janMapLayout').classList.add('drilled');

  const buildingSelect = document.getElementById('janMapBuildingSelect');
  const elName = el.getAttribute('data-name') || el.id;
  if (buildingSelect && elName) buildingSelect.value = elName;

  const areaKey = el.getAttribute('data-area-key');
  if (areaKey && janAreaChecklists[areaKey]) {
    janDrillDown(areaKey);
    return;
  }

  const name = el.getAttribute('data-name') || el.id || 'Campus area';
  const shortName = name.charAt(0);
  const status = getJanStatusDisplay(el.getAttribute('data-area-key'));

  document.getElementById('janDpTitle').textContent = name;

  const html = `
  <div class="jan-assigned-card">
    <div class="jac-av st-${status.value}">${shortName}</div>
    <div>
      <div class="jac-meta">Cleaner: <strong>No assigned cleaner</strong></div>
      <div class="jac-meta">Status: <strong>${status.label}</strong></div>
      <div class="jac-meta"><i class="bi bi-calendar3"></i> ${new Date().toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'})} &nbsp;|&nbsp; <i class="bi bi-clock"></i> ${new Date().toLocaleTimeString('en-PH',{hour:'2-digit',minute:'2-digit'})}</div>
    </div>
  </div>
  <div class="jan-checklist">
    <p class="placeholder">This map highlights the selected campus building and shows its evacuation zone.</p>
  </div>`;

  document.getElementById('janDpContent').innerHTML = html;
  const drillPanel = document.getElementById('janDrillPanel');
  drillPanel.classList.remove('st-clean', 'st-pending', 'st-needs');
  drillPanel.classList.add(`st-${status.value}`);
  drillPanel.style.display = 'block';
}

// Coordinates copied straight from Safety's corrected/hand-traced campus
// map (fu_evacuation_map.html) so both pages show the exact same building
// layout — Janitorial's own cat/hasExt/areaKey metadata is kept per building.
const janMapBuildingsRaw = [
  {n:1, name:'Main Entrance Gate', cat:'NA', x:836, y:784, w:46, h:24, hasExt:false},
  {n:2, name:'University Cafeteria, Bookstore, Sewing', cat:'Blue', x:320, y:782, w:148, h:66, hasExt:true, areaKey:'canteen'},
  {n:3, name:'College of Law Building', cat:'Blue', x:320, y:612, w:155, h:112, hasExt:true},
  {n:4, name:'College of Agriculture and SIE', cat:'Blue', x:224, y:578, w:54, h:255, hasExt:true},
  {n:5, name:'Museo de Vicente', cat:'Green', x:78, y:580, w:135, h:62, hasExt:true},
  {n:6, name:'Bunk House', cat:'Green', points:'42,650 110,650 85,715 42,710', hasExt:false},
  {n:7, name:'Service / Exit Gate', cat:'NA', points:'78,560 145,521 208,521 208,548 90,572', hasExt:true},
  {n:8, name:'University Library', cat:'Green', x:95, y:466, w:126, h:50, hasExt:true, areaKey:'library'},
  {n:9, name:'Electric Pump House', cat:'Green', x:212, y:432, w:38, h:32, hasExt:false},
  {n:10, name:'Executive House', cat:'Violet', x:130, y:346, w:100, h:48, hasExt:true},
  {n:11, name:'Water Pump', cat:'NA', cx:173, cy:289, r:9, hasExt:false},
  {n:12, name:'Guest House', cat:'Violet', x:165, y:110, w:55, h:90, hasExt:true},
  {n:13, name:'HRM Kitchen', cat:'Violet', x:222, y:60, w:55, h:48, hasExt:true},
  {n:14, name:'College of Education Building', cat:'Violet', x:280, y:114, w:178, h:46, hasExt:true},
  {n:15, name:'Parade Ground', cat:'NA', x:458, y:60, w:57, h:115, hasExt:false},
  {n:16, name:'Animation Lab / ROTC Office', cat:'Pink', points:'515,150 700,150 700,218 590,218 515,180', hasExt:false},
  {n:17, name:'LG Sinco Computer Center Building', cat:'Pink', x:556, y:222, w:145, h:100, hasExt:true, areaKey:'ccs'},
  {n:18, name:'Sofia Soller Sinco Hall', cat:'Pink', x:505, y:328, w:198, h:118, hasExt:true, areaKey:'gym'},
  {n:19, name:'College of Art & Sciences Building', cat:'Yellow', x:527, y:472, w:48, h:142, hasExt:true},
  {n:20, name:'Art & Science Laboratories / Audio Visual Rooms', cat:'Yellow', x:577, y:472, w:248, h:143, hasExt:true, areaKey:'science'},
  {n:21, name:'College of Business Economics and Accountancy', cat:'Pink', x:712, y:300, w:192, h:55, hasExt:true},
  {n:22, name:'College of Nursing', cat:'Yellow', x:830, y:362, w:52, h:254, hasExt:true},
  {n:23, name:'Administration Building', cat:'Yellow', x:782, y:625, w:100, h:48, hasExt:true, areaKey:'admin'},
  {n:24, name:'Rizal Monument / Social Garden', cat:'NA', x:588, y:648, w:132, h:92, hasExt:false},
  {n:25, name:'Registrar\'s Office', cat:'Orange', x:702, y:760, w:130, h:22, hasExt:true},
  {n:26, name:'Business and Finance Office', cat:'Orange', x:702, y:784, w:130, h:24, hasExt:false},
  {n:30, name:'Clinic', cat:'Orange', x:838, y:758, w:96, h:50, hasExt:true, areaKey:'clinic'},
  {n:27, name:'Old College of Industrial Engineering and Technology', cat:'Orange', x:480, y:795, w:210, h:34, hasExt:true, areaKey:'engr'},
  {n:28, name:'Overhead Water Supply Tank', cat:'NA', cx:850, cy:745, r:7, hasExt:false},
  {n:29, name:'Flag Pole', cat:'NA', cx:542, cy:720, r:6, hasExt:false},
];

function janPolyBounds(points) {
  const pts = points.split(' ').map(p => p.split(',').map(Number));
  const xs = pts.map(p => p[0]), ys = pts.map(p => p[1]);
  const minX = Math.min(...xs), minY = Math.min(...ys);
  return { x: minX, y: minY, w: Math.max(...xs) - minX, h: Math.max(...ys) - minY };
}

// Every entry ends up with a uniform {x,y,w,h} bounding box (plus its raw
// points/cx/cy/r when relevant) regardless of shape, so label placement and
// status badges work the same way for rects, polygons, and circles.
const janMapBuildings = janMapBuildingsRaw.map(b => {
  if (b.points) return { ...b, poly: true, circle: false, ...janPolyBounds(b.points) };
  if (b.r !== undefined) return { ...b, poly: false, circle: true, x: b.cx - b.r, y: b.cy - b.r, w: b.r * 2, h: b.r * 2 };
  return { ...b, poly: false, circle: false };
});

const janFlowPaths = [
  "M255,90 C240,120 230,150 225,175",
  "M370,100 C350,125 330,150 305,178",
  "M455,120 C495,150 515,175 530,205",
  "M700,180 C670,195 640,215 610,235",
  "M556,265 C540,285 520,295 500,300",
  "M700,290 C725,310 730,330 730,350",
  "M600,330 C570,350 540,360 505,365",
  "M600,410 C570,420 540,430 505,430",
  "M782,420 C755,440 730,455 710,475",
  "M527,520 C505,530 490,535 486,540",
  "M782,635 C750,645 715,650 690,650",
  "M285,300 C265,330 245,360 240,390",
  "M130,300 C165,330 195,355 225,405",
  "M221,466 C250,490 270,510 280,525",
  "M95,466 C135,485 165,505 205,530",
  "M78,548 C120,565 155,580 205,600",
  "M130,588 C165,600 205,615 255,645",
  "M250,700 C265,730 275,760 288,782",
  "M480,650 C495,675 495,700 490,720",
  "M782,660 C730,680 660,700 600,725",
  "M600,660 C580,690 560,715 520,745"
];

const janBuildingsGroup = document.getElementById('buildings');
const janExtGroup = document.getElementById('extinguishers');
janMapBuildings.forEach(b => {
  const ns = 'http://www.w3.org/2000/svg';
  let shape;
  if (b.circle) {
    shape = document.createElementNS(ns, 'circle');
    shape.setAttribute('cx', b.x + b.w / 2);
    shape.setAttribute('cy', b.y + b.h / 2);
    shape.setAttribute('r', b.w / 2);
  } else if (b.poly) {
    shape = document.createElementNS(ns, 'polygon');
    shape.setAttribute('points', b.points);
  } else {
    shape = document.createElementNS(ns, 'rect');
    shape.setAttribute('x', b.x);
    shape.setAttribute('y', b.y);
    shape.setAttribute('width', b.w);
    shape.setAttribute('height', b.h);
    shape.setAttribute('rx', 3);
  }
  const status = getJanStatusValue(b.areaKey);
  shape.setAttribute('class', `bldg jan-area ${status}`);
  shape.setAttribute('data-name', b.name);
  shape.setAttribute('data-cat', b.cat);
  shape.setAttribute('data-status', status);
  if (b.areaKey) shape.setAttribute('data-area-key', b.areaKey);
  shape.setAttribute('aria-label', b.name);
  shape.setAttribute('tabindex', '0');
  shape.setAttribute('onclick', 'selectJanMapBuilding(this)');
  const title = document.createElementNS(ns, 'title');
  title.textContent = b.name;
  shape.appendChild(title);
  shape.setAttribute('fill', '#ffffff');
  shape.setAttribute('stroke', '#2a2a2a');
  shape.setAttribute('stroke-width', '1.4');
  shape.setAttribute('cursor', 'pointer');
  janBuildingsGroup.appendChild(shape);

  const labelGroup = document.createElementNS(ns, 'g');
  const maxChars = b.w > 90 ? 24 : b.w > 70 ? 18 : b.w > 45 ? 12 : 8;
  const words = b.name.split(' ');
  const lines = [];
  let currentLine = '';
  words.forEach(word => {
    const candidate = currentLine ? `${currentLine} ${word}` : word;
    if (candidate.length <= maxChars) {
      currentLine = candidate;
    } else {
      if (currentLine) lines.push(currentLine);
      currentLine = word;
    }
  });
  if (currentLine) lines.push(currentLine);
  const visibleLines = lines.slice(0, 2);
  if (lines.length > visibleLines.length) {
    visibleLines[visibleLines.length - 1] += '…';
  }
  const boxWidth = Math.min(Math.max(b.w - 8, 24), 90);
  const boxHeight = Math.max(visibleLines.length * 10 + 6, 16);
  const boxX = b.x + (b.w - boxWidth) / 2;
  const boxY = b.y + b.h / 2 - (visibleLines.length * 5) - 4;

  const labelBg = document.createElementNS(ns, 'rect');
  labelBg.setAttribute('x', boxX);
  labelBg.setAttribute('y', boxY);
  labelBg.setAttribute('width', boxWidth);
  labelBg.setAttribute('height', boxHeight);
  labelBg.setAttribute('rx', 4);
  labelBg.setAttribute('fill', 'rgba(255,255,255,0.9)');
  labelBg.setAttribute('stroke', 'rgba(0,0,0,0.08)');
  labelGroup.appendChild(labelBg);

  const label = document.createElementNS(ns, 'text');
  label.setAttribute('class', 'jan-map-label');
  label.setAttribute('x', b.x + b.w / 2);
  label.setAttribute('y', b.y + b.h / 2 - (visibleLines.length > 1 ? 4 : 0));
  label.setAttribute('pointer-events', 'none');
  visibleLines.forEach((line, idx) => {
    const tspan = document.createElementNS(ns, 'tspan');
    tspan.setAttribute('x', b.x + b.w / 2);
    tspan.setAttribute('y', b.y + b.h / 2 + (idx * 10) - (visibleLines.length > 1 ? 4 : 0));
    tspan.textContent = line;
    label.appendChild(tspan);
  });
  labelGroup.appendChild(label);
  janBuildingsGroup.appendChild(labelGroup);

  const janStatusIcons = { clean: '✅', pending: '🕒', needs: '🧹' };
  if (janStatusIcons[status]) {
    const janBadge = document.createElementNS(ns, 'text');
    janBadge.setAttribute('class', `status-icon-badge status-icon-${status}`);
    janBadge.setAttribute('x', b.x + b.w - 3);
    janBadge.setAttribute('y', b.y + 13);
    janBadge.setAttribute('text-anchor', 'end');
    janBadge.setAttribute('pointer-events', 'none');
    janBadge.textContent = janStatusIcons[status];
    janBuildingsGroup.appendChild(janBadge);
  }

  if (b.hasExt) {
    const ext = document.createElementNS(ns, 'rect');
    ext.setAttribute('class', 'ext');
    ext.setAttribute('x', b.x + 4);
    ext.setAttribute('y', b.y + 4);
    ext.setAttribute('width', 8);
    ext.setAttribute('height', 8);
    janExtGroup.appendChild(ext);
  }
});

const janFlowsGroup = document.getElementById('flows');
janFlowPaths.forEach(d => {
  const ns = 'http://www.w3.org/2000/svg';
  const p = document.createElementNS(ns, 'path');
  p.setAttribute('class', 'flow');
  p.setAttribute('d', d);
  p.setAttribute('fill', 'none');
  p.setAttribute('stroke', '#aaa');
  p.setAttribute('stroke-width', '1');
  p.setAttribute('stroke-dasharray', '3 3');
  janFlowsGroup.appendChild(p);
});

function closeJanDrill() {
  document.getElementById('janMapLayout').classList.remove('drilled');
  document.getElementById('janDrillPanel').style.display = 'none';
  document.querySelectorAll('.jan-area').forEach(g => g.classList.remove('area-selected'));
  resetJanMapZoom();
}

// ── Dropdown-to-zoom: picking a building from the dropdown pans/zooms the
// SVG to it and opens the same full-detail drill panel a click on the
// shape would (zoomToJanBuilding() -> selectJanMapBuilding() below). ──
const JAN_CAMPUS_VIEWBOX = '0 0 950 900';

// Populate the dropdown once, alphabetically, from the same building data
// the map shapes themselves use.
(function populateJanMapBuildingSelect() {
  const select = document.getElementById('janMapBuildingSelect');
  const sorted = [...janMapBuildings].sort((a, b) => a.name.localeCompare(b.name));
  for (const b of sorted) {
    const opt = document.createElement('option');
    opt.value = b.name;
    opt.textContent = b.name;
    select.appendChild(opt);
  }
})();

function onJanMapBuildingSelect(name) {
  if (!name) {
    closeJanDrill();
    return;
  }
  zoomToJanBuilding(name);
}

function zoomToJanBuilding(name) {
  const b = janMapBuildings.find(x => x.name === name);
  if (!b) return;

  const pad = 50;
  const vx = Math.max(0, b.x - pad);
  const vy = Math.max(0, b.y - pad);
  const vw = b.w + pad * 2;
  const vh = b.h + pad * 2;
  document.getElementById('janSVG').setAttribute('viewBox', `${vx} ${vy} ${vw} ${vh}`);
  document.getElementById('janMapContainer').classList.add('map-zoomed');
  if (typeof zoomMapTo === 'function') zoomMapTo('janImgSVG', name);

  const shape = Array.from(document.querySelectorAll('#janSVG .jan-area'))
    .find(el => el.getAttribute('data-name') === name);
  if (shape) selectJanMapBuilding(shape);
}

// The campus map picture, coloured from the same cleaning statuses as the drawn shapes it replaces.
function drawJanImageMap() {
  if (typeof renderMapImage !== 'function' || !document.getElementById('janImgSVG')) return;
  const state = {};
  janMapBuildings.forEach(b => {
    if (!b.areaKey) return;
    const status = getJanStatusValue(b.areaKey);
    if (mapStatusFilter && status !== mapStatusFilter) return;
    if (status === 'clean') state[b.name] = { red: null, yellow: null, done: true };
    else if (status === 'needs') state[b.name] = { red: [], yellow: null, done: false };
    else if (status === 'pending') state[b.name] = { red: null, yellow: [], done: false };
  });
  renderMapImage('janImgSVG', {
    imageUrl: '<?= base_url('images/MAP.jpg') ?>',
    stateByName: state,
    hideFloorText: true,
    legend: 'cleaning',
    onSelect: name => { if (janMapBuildings.some(b => b.name === name)) zoomToJanBuilding(name); },
  });
}

function resetJanMapZoom() {
  document.getElementById('janSVG').setAttribute('viewBox', JAN_CAMPUS_VIEWBOX);
  if (typeof zoomMapTo === 'function') zoomMapTo('janImgSVG', '');
  document.getElementById('janMapContainer').classList.remove('map-zoomed');
  document.getElementById('janMapBuildingSelect').value = '';
}

// Legend items act as a toggle filter on the map itself — click a status to
// dim every building that isn't that status; click it again to clear.
let mapStatusFilter = null;

function filterMapByStatus(status) {
  mapStatusFilter = (mapStatusFilter === status) ? null : status;

  document.querySelectorAll('.map-legend .leg-item').forEach(el => {
    el.classList.toggle('leg-active', el.getAttribute('data-status') === mapStatusFilter);
  });

  document.querySelectorAll('#janSVG .jan-area').forEach(el => {
    const match = !mapStatusFilter || el.getAttribute('data-status') === mapStatusFilter;
    el.classList.toggle('jan-area-dimmed', !match);
  });
  drawJanImageMap();
renderJanZoneList();
}

function clearMapFilter() {
  mapStatusFilter = null;
  drawJanImageMap();
renderJanZoneList();
  document.querySelectorAll('.map-legend .leg-item').forEach(el => el.classList.remove('leg-active'));
  document.querySelectorAll('#janSVG .jan-area').forEach(el => el.classList.remove('jan-area-dimmed'));
}

drawJanImageMap();
renderJanZoneList();

let shiftsFilter = null;
let shiftsFloorFilter = null;

// Called from the Dashboard's "Cleaning Completion" box and the filter chips
// on the Active Shifts tab — 'done' shows only fully-completed shifts,
// 'pending' shows only shifts still in progress, '' shows everything.
function filterShiftsByStat(kind) {
  shiftsFilter = kind || null;
  switchJanTab('shifts');
  document.querySelectorAll('#shiftFilterRow .shift-filter-chip').forEach(chip => {
    chip.classList.toggle('active', chip.getAttribute('data-kind') === (shiftsFilter || ''));
  });
}

// Populates/refreshes the floor dropdown from whatever floors are actually
// present in janStaff right now, so it never drifts from real assignments
// (and keeps the previously selected value if it's still valid).
function refreshShiftFloorOptions() {
  const select = document.getElementById('shiftFloorFilter');
  if (!select) return;
  const floors = Array.from(new Set(janStaff.map(s => s.floor).filter(Boolean))).sort();
  const current = select.value;
  select.innerHTML = '<option value="">All floors</option>' +
    floors.map(f => `<option value="${f}">${f}</option>`).join('');
  select.value = floors.includes(current) ? current : '';
  shiftsFloorFilter = select.value || null;
}

function filterShiftsByFloor(floor) {
  shiftsFloorFilter = floor || null;
  renderShiftCards();
  renderJanitorialSummary();
}

function renderShiftCards() {
  refreshShiftFloorOptions();
  let list = shiftsFilter === 'pending' ? janStaff.filter(s => s.done !== s.tasks)
           : shiftsFilter === 'done'    ? janStaff.filter(s => s.tasks > 0 && s.done === s.tasks)
           : janStaff;
  if (shiftsFloorFilter) list = list.filter(s => s.floor === shiftsFloorFilter);
  if (!list.length) {
    const msg = shiftsFilter === 'pending' ? 'All shifts are fully completed.'
              : shiftsFilter === 'done'    ? 'No shifts are fully completed yet.'
              : 'No shift assignments recorded yet.';
    document.getElementById('shiftCards').innerHTML = `<div class="no-data">${msg}</div>`;
    return;
  }
  document.getElementById('shiftCards').innerHTML = list.map(s => {
    const pct = Math.round((s.done/s.tasks)*100);
    const col = pct===100?'#16a34a':pct>=50?'#c8963e':'#9ca3af';
    const urgentBadge = s.priority === 'Urgent' ? '<span class="sc-urgent-badge"><i class="bi bi-exclamation-triangle-fill"></i> ASAP</span>' : '';
    return `
    <div class="shift-card">
      <div class="sc-top">
        <div class="sc-av">${s.photo}</div>
        <div class="sc-info">
          <div class="sc-name">${esc(s.name)} ${urgentBadge}</div>
          <div class="sc-zone"><i class="bi bi-geo-alt-fill"></i> ${esc(s.zone)}${s.floor ? ' · ' + esc(s.floor) : ''}</div>
          <div class="sc-shift"><i class="bi bi-clock"></i> ${s.shift}</div>
        </div>
        <span class="sc-pct-badge" style="background:${col}">${pct}%</span>
      </div>
      <div class="sc-bar-bg"><div class="sc-bar-fill" style="width:${pct}%;background:${col}"></div></div>
      <div class="sc-task-count">${s.done} of ${s.tasks} tasks done</div>
      <div class="sc-actions">
        <button class="tbl-btn" onclick="switchJanTab('janmap');janDrillDown('${s.area}')">View Checklist</button>
        <div class="action-buttons">
          <button class="icon-btn" title="Edit" onclick="openEditShiftModal(${s.id})"><i class="bi bi-pencil-fill"></i></button>
          <button class="icon-btn delete" title="Remove" onclick="deleteShiftAssignment(${s.id})"><i class="bi bi-trash3-fill"></i></button>
        </div>
      </div>
    </div>`;
  }).join('');
}

// 'low' and 'out' are mutually exclusive: an item at 0 stock is Out of
// Stock, not Low Stock, even though 0 also satisfies "<= reorder threshold".
function inventoryStatus(item) {
  if (item.stock === 0) return 'out';
  if (item.stock <= item.reorder) return 'low';
  return 'ok';
}

let inventoryFilter = null;
let inventoryBuildingFilter = null;

// Called from the summary cards (and the filter chips above the table) —
// jump to Consumable Inventory and show only items in that stock status.
function filterInventoryByStat(kind) {
  inventoryFilter = kind || null;
  switchJanTab('inventory');
  document.querySelectorAll('#inventoryFilterRow .shift-filter-chip').forEach(chip => {
    chip.classList.toggle('active', chip.getAttribute('data-kind') === (inventoryFilter || ''));
  });
}

function filterInventoryByBuilding(building) {
  inventoryBuildingFilter = building || null;
  renderInventory();
  renderJanitorialSummary();
}

// The 20-second live refresh used to rebuild these tables every time, which made the tick boxes flicker and
// wiped the selection. Now the rows are only redrawn when they actually changed, and never while some are ticked.
function setRowsHtml(el, html) {
  if (!el) return;
  if (el.dataset.lastHtml === html) return;
  if (el.querySelector('.bulk-check:checked')) return;
  el.dataset.lastHtml = html;
  el.innerHTML = html;
}

// Lists the buildings the supplies are actually in, keeping the current choice.
function refreshInventoryBuildingOptions() {
  const select = document.getElementById('inventoryBuildingFilter');
  if (!select) return;
  const buildings = Array.from(new Set(inventoryItems.map(i => i.building).filter(Boolean))).sort();
  if (select.dataset.list === buildings.join('|')) return; // unchanged: don't close an open dropdown
  select.dataset.list = buildings.join('|');
  const current = select.value;
  select.innerHTML = '<option value="">All buildings</option>' + buildings.map(b => `<option value="${esc(b)}">${esc(b)}</option>`).join('');
  select.value = buildings.includes(current) ? current : '';
  inventoryBuildingFilter = select.value || null;
}

function renderInventory() {
  refreshInventoryBuildingOptions();
  const indexed = inventoryItems.map((item, i) => ({ item, i }));
  let list = inventoryFilter ? indexed.filter(({ item }) => inventoryStatus(item) === inventoryFilter) : indexed;
  if (inventoryBuildingFilter) list = list.filter(({ item }) => item.building === inventoryBuildingFilter);

  if (!list.length) {
    setRowsHtml(document.getElementById('inventoryBody'), `<tr><td colspan="8"><div class="no-data">No items match this filter.</div></td></tr>`);
    return;
  }

  setRowsHtml(document.getElementById('inventoryBody'), list.map(({ item, i }) => {
    const status = inventoryStatus(item);
    const col = status === 'out' ? 'text-danger' : status === 'low' ? 'text-warn' : '';
    const st  = status === 'out' ? '<span class="inv-badge inv-out">Out of Stock</span>'
              : status === 'low' ? '<span class="inv-badge inv-low">Low Stock ⚠</span>'
              : '<span class="inv-badge inv-ok">Good</span>';
    const loc = item.building
      ? `${esc(item.building)}${item.floor ? ', ' + esc(item.floor) : ''}${item.place ? `<br><span class="text-muted" style="font-size:.75rem">${esc(item.place)}</span>` : ''}`
      : '<span class="text-muted">—</span>';

    return `<tr class="inv-row-clickable" onclick="showRefillHistory(${item.id}, '${esc(item.name).replace(/'/g, "\\'")}')" title="View refill history">
      <td><strong>${item.name}</strong></td>
      <td>${item.cat}</td>
      <td>${item.unit}</td>
      <td>${loc}</td>
      <td class="${col}"><strong>${item.stock}</strong></td>
      <td>${item.lastRefill || '—'}</td>
      <td>${st}</td>
      <td>
        <div class="action-buttons">
          <button type="button" class="icon-btn" onclick="event.stopPropagation();refillItem(${i})" title="Refill" aria-label="Refill ${item.name}"><i class="bi bi-upload"></i></button>
        </div>
      </td>
    </tr>`;
  }).join(''));
}

function renderRefillLog() {
  const body = document.getElementById('refillLogBody');
  if (!refillLogEntries.length) {
    body.innerHTML = `<tr><td colspan="4"><div class="no-data">No refills recorded yet.</div></td></tr>`;
    return;
  }

  body.innerHTML = refillLogEntries.map(entry => {
    const dt = new Date(entry.at.replace(' ', 'T'));
    const dateStr = isNaN(dt) ? entry.at : dt.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
    return `<tr>
      <td><strong>${entry.item}</strong></td>
      <td>+${entry.qty} ${entry.unit}</td>
      <td>${dateStr}</td>
      <td>${entry.by}</td>
    </tr>`;
  }).join('');
}

// The cards follow the floor filter (zones and shifts) and the building filter (supplies).
function renderJanitorialSummary() {
  const floorShifts = shiftsFloorFilter ? janStaff.filter(s => s.floor === shiftsFloorFilter) : janStaff;
  const items = inventoryBuildingFilter ? inventoryItems.filter(item => item.building === inventoryBuildingFilter) : inventoryItems;
  let totalZones = Object.keys(AREAS).length;
  let cleanedLabel = zoneCleaned + '/' + zoneTotal;
  if (shiftsFloorFilter) {
    // A zone counts as cleaned once at least one of its shifts has finished every task.
    const zones = {};
    floorShifts.forEach(s => { zones[s.area] = zones[s.area] || (s.tasks > 0 && s.done === s.tasks); });
    totalZones = Object.keys(zones).length;
    cleanedLabel = Object.values(zones).filter(Boolean).length + '/' + totalZones;
  }
  const activeShifts = floorShifts.length;
  const lowStock = items.filter(item => inventoryStatus(item) === 'low').length;
  const outOfStock = items.filter(item => inventoryStatus(item) === 'out').length;

  document.getElementById('janitorialSummary').innerHTML = `
    <div class="stat-card stat-card-clickable" onclick="clearMapFilter();switchJanTab('janmap')" role="button" tabindex="0">
      <span class="stat-icon tone-maroon"><i class="bi bi-map-fill"></i></span>
      <h3>Janitorial Zones</h3>
      <div class="value">${totalZones}</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="filterShiftsByStat('')" role="button" tabindex="0">
      <span class="stat-icon tone-neutral"><i class="bi bi-brush"></i></span>
      <h3>Active Shifts</h3>
      <div class="value">${activeShifts}</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="filterShiftsByStat('done')" role="button" tabindex="0">
      <span class="stat-icon tone-green"><i class="bi bi-check-circle-fill"></i></span>
      <h3>Janitorial Completion</h3>
      <div class="value">${cleanedLabel}</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="filterInventoryByStat('low')" role="button" tabindex="0">
      <span class="stat-icon tone-gold"><i class="bi bi-box-seam-fill"></i></span>
      <h3>Low Stock Items</h3>
      <div class="value">${lowStock}</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="filterInventoryByStat('out')" role="button" tabindex="0">
      <span class="stat-icon tone-red"><i class="bi bi-exclamation-triangle-fill"></i></span>
      <h3>Out of Stock</h3>
      <div class="value">${outOfStock}</div>
    </div>
  `;

  document.querySelectorAll('#janitorialSummary .stat-card-clickable').forEach(card => {
    card.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        card.click();
      }
    });
  });
}

// Clicking an item's "Last Refill" date — shows that item's own entries
// from refillLogEntries instead of the mixed, all-items log table below.
function showRefillHistory(itemId, itemName) {
  document.getElementById('rhModalTitle').innerHTML = `<i class="bi bi-clock-history"></i> Refill History — ${esc(itemName)}`;
  const entries = refillLogEntries.filter(e => e.itemId === itemId);

  if (!entries.length) {
    document.getElementById('rhModalBody').innerHTML = `<tr><td colspan="3"><div class="no-data">No refills recorded yet for this item.</div></td></tr>`;
  } else {
    document.getElementById('rhModalBody').innerHTML = entries.map(entry => {
      const dt = new Date(entry.at.replace(' ', 'T'));
      const dateStr = isNaN(dt) ? entry.at : dt.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
      return `<tr>
        <td>+${entry.qty} ${entry.unit}</td>
        <td>${dateStr}</td>
        <td>${esc(entry.by)}</td>
      </tr>`;
    }).join('');
  }

  document.getElementById('itemRefillHistoryModal').style.display = 'flex';
}

let restockItemIndex = null;

function refillItem(i) {
  restockItemIndex = i;
  const item = inventoryItems[i];
  document.getElementById('restockItemName').textContent = item.name;
  document.getElementById('restockQtyInput').value = 1;
  document.getElementById('restockModal').style.display = 'flex';
}

function stepRestockQty(delta) {
  const input = document.getElementById('restockQtyInput');
  const next = (parseInt(input.value, 10) || 0) + delta;
  input.value = Math.max(1, next);
}

function confirmRestock() {
  if (restockItemIndex === null) return;
  const item = inventoryItems[restockItemIndex];
  const qty = document.getElementById('restockQtyInput').value;
  if (!qty || isNaN(qty) || Number(qty) <= 0) return;

  const fd = new FormData();
  fd.append('quantity', qty);
  fetch(`<?= base_url('janitorial/refillInventory/') ?>${item.id}`, { method: 'POST', headers: csrfHeaders(), body: fd })
    .then(r => {
      if (!r.ok) throw new Error('Refill failed');
      document.getElementById('restockModal').style.display = 'none';
      reloadOnTab('inventory', `"${item.name}" refilled successfully — added ${qty} ${item.unit || ''}.`);
    })
    .catch(() => showToast('Could not refill this item. Please try again.', true));
}

function saveInventoryItem() {
  const name = document.getElementById('invName').value.trim();
  if (!name) { showToast('Item name required.', true); return; }

  const fd = new FormData();
  fd.append('item_name', name);
  fd.append('category', document.getElementById('invCat').value);
  fd.append('unit', document.getElementById('invUnit').value);
  fd.append('building', document.getElementById('invBuilding').value);
  fd.append('floor', document.getElementById('invFloor').value);
  fd.append('location_note', document.getElementById('invPlace').value.trim());
  fd.append('current_stock', document.getElementById('invStock').value || 0);
  fd.append('reorder_threshold', document.getElementById('invReorder').value || 0);

  fetch('<?= base_url('janitorial/addInventoryItem') ?>', { method: 'POST', headers: csrfHeaders(), body: fd })
    .then(r => {
      if (!r.ok) throw new Error('Add failed');
      reloadOnTab('inventory', `"${name}" added to inventory.`);
    })
    .catch(() => showToast('Could not add this item. Please try again.', true));
}

function openAddShiftModal() {
  document.getElementById('asEditId').value = '';
  document.getElementById('asModalTitle').innerHTML = '<i class="bi bi-person-plus-fill"></i> Assign Staff';
  document.getElementById('asSaveBtn').innerHTML = '<i class="bi bi-floppy-fill"></i> Assign';
  document.getElementById('asTasksField').style.display = '';
  document.getElementById('asStaffName').value = '';
  document.getElementById('asZone').value = '';
  document.getElementById('asFloor').value = '';
  document.getElementById('asPriority').value = 'Routine';
  document.getElementById('asShiftStart').value = '';
  document.getElementById('asShiftEnd').value = '';
  document.getElementById('asTasks').value = '';
  document.getElementById('assignStaffModal').style.display = 'flex';
}

// Opens the same popup pre-filled for an existing shift — checklist tasks
// aren't editable here (that field only applies to a brand-new assignment),
// so it's hidden while editing.
function openEditShiftModal(id) {
  const s = janStaff.find(x => x.id === id);
  if (!s) return;

  document.getElementById('asEditId').value = id;
  document.getElementById('asModalTitle').innerHTML = '<i class="bi bi-pencil-fill"></i> Edit Shift Assignment';
  document.getElementById('asSaveBtn').innerHTML = 'Save Changes';
  document.getElementById('asTasksField').style.display = 'none';
  document.getElementById('asStaffName').value = s.name;
  document.getElementById('asZone').value = s.zone;
  document.getElementById('asFloor').value = s.floor || 'Ground Floor';
  document.getElementById('asPriority').value = s.priority || 'Routine';
  document.getElementById('asShiftStart').value = s.shiftStart || '';
  document.getElementById('asShiftEnd').value = s.shiftEnd || '';
  document.getElementById('assignStaffModal').style.display = 'flex';
}

function saveAssignStaff() {
  const editId    = document.getElementById('asEditId').value;
  const staffName = document.getElementById('asStaffName').value.trim();
  const zone      = document.getElementById('asZone').value;
  const floor     = document.getElementById('asFloor').value;
  const priority  = document.getElementById('asPriority').value;
  const start     = document.getElementById('asShiftStart').value;
  const end       = document.getElementById('asShiftEnd').value;

  if (!staffName) { showToast('Staff name is required.', true); return; }
  if (!zone)       { showToast('Please select a zone.', true); return; }
  if (!start || !end) { showToast('Shift start and end time are required.', true); return; }

  const fd = new FormData();
  fd.append('staff_name', staffName);
  fd.append('assigned_zone', zone);
  fd.append('floor', floor);
  fd.append('priority', priority);
  fd.append('shift_start', start);
  fd.append('shift_end', end);
  if (!editId) fd.append('tasks', document.getElementById('asTasks').value);

  const url = editId
    ? `<?= base_url('janitorial/updateAssignment/') ?>${editId}`
    : '<?= base_url('janitorial/assignStaff') ?>';

  fetch(url, { method: 'POST', headers: csrfHeaders(), body: fd })
    .then(r => {
      if (!r.ok) throw new Error('Save failed');
      document.getElementById('assignStaffModal').style.display = 'none';
      const verb = editId ? 'updated for' : 'assigned to';
      const urgentNote = priority === 'Urgent' ? ' — URGENT' : '';
      reloadOnTab('shifts', `${staffName} ${verb} ${zone} (${floor})${urgentNote}.`);
    })
    .catch(() => showToast(editId ? 'Could not save changes. Please try again.' : 'Could not assign staff. Please try again.', true));
}

async function deleteShiftAssignment(id) {
  const s = janStaff.find(x => x.id === id);
  const staffName = s ? s.name : 'This';
  const zone = s ? s.zone : 'this zone';

  if (!(await uiConfirm(`Remove ${staffName}'s shift assignment at ${zone}? This also deletes its checklist.`, { title: 'Remove assignment?' }))) return;

  fetch(`<?= base_url('janitorial/deleteAssignment/') ?>${id}`, { method: 'POST', headers: csrfHeaders() })
    .then(r => {
      if (!r.ok) throw new Error('Delete failed');
      reloadOnTab('shifts', `${staffName}'s assignment at ${zone} removed.`);
    })
    .catch(() => showToast('Could not remove this assignment. Please try again.', true));
}

function openAddInventoryModal() {
  document.getElementById('invName').value = '';
  document.getElementById('invUnit').value = '';
  document.getElementById('invBuilding').value = '';
  document.getElementById('invFloor').value = '';
  document.getElementById('invPlace').value = '';
  document.getElementById('invStock').value = '';
  document.getElementById('invReorder').value = '';
  document.getElementById('addInventoryModal').style.display = 'flex';
}

// Named distinctly from layouts/main.php's own closeModal(id) (which
// toggles an 'open' class) — this modal is shown/hidden via inline
// style.display instead, and since the layout's script loads after this
// page's, a same-named function here would get silently overwritten.
function closeInventoryModal(id) { document.getElementById(id).style.display = 'none'; }
document.querySelectorAll('.sj-modal-overlay').forEach(o => {
  o.addEventListener('click', e => { if (e.target === o) o.style.display = 'none'; });
});

document.addEventListener('click', (e) => {
  if (!e.target.closest('.map-legend-toggle-wrap')) {
    document.getElementById('janMapLegendPopup').classList.remove('visible');
    document.getElementById('janMapLegendBtn').classList.remove('active');
  }
});

function toggleJanMapLegend() {
  document.getElementById('janMapLegendPopup').classList.toggle('visible');
  document.getElementById('janMapLegendBtn').classList.toggle('active');
}

function showToast(msg, isError = false) { uiToast(msg, isError); }

renderJanitorialSummary();
renderShiftCards();

renderInventory();
renderRefillLog();
document.querySelector('#shiftFilterRow .shift-filter-chip[data-kind=""]')?.classList.add('active');
document.querySelector('#inventoryFilterRow .shift-filter-chip[data-kind=""]')?.classList.add('active');

// Returning from reloadOnTab(): restore the tab and show the toast.
// Deferred to DOMContentLoaded: uiToast() lives in the layout's script block,
// which is parsed after this page script, so it doesn't exist yet at this point.
document.addEventListener('DOMContentLoaded', () => {
  try {
    const after = JSON.parse(sessionStorage.getItem('janAfterReload') || 'null');
    if (after) {
      sessionStorage.removeItem('janAfterReload');
      switchJanTab(after.tab);
      showToast(after.message);
    }
  } catch (e) { console.error(e); }
});

// Arriving from the Dashboard's "Cleaning Completion" box.
if (new URLSearchParams(window.location.search).get('filter') === 'pending') {
  filterShiftsByStat('pending');
}
</script>
<?= $this->endSection() ?>