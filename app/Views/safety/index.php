<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$title = $title ?? 'Safety and Security';
$coverage_total = $coverage_total ?? 0;
$coverage_attention = $coverage_attention ?? 0;
$coverage_refill = $coverage_refill ?? 0;
$inspection_readiness = $inspection_readiness ?? 0;
$fe_registry_json = $fe_registry_json ?? '[]';
$aircon_registry_json = $aircon_registry_json ?? '[]';
$aircon_total = $aircon_total ?? 0;
$aircon_attention = $aircon_attention ?? 0;
$work_order_registry_json = $work_order_registry_json ?? '[]';
$work_order_total = $work_order_total ?? 0;
$departments = $departments ?? [];
?>

<link rel="stylesheet" href="<?= base_url('Assets/css/safety.css') . '?v=' . @filemtime(FCPATH.'Assets/css/safety.css') ?>">

<div class="sj-wrapper">
  <div class="page-header">
    <div>
      <h1><?= esc($title) ?></h1>
      <p class="page-subtitle">Campus fire extinguisher coverage and aircon condition monitoring at a glance.</p>
    </div>
    <button class="btn-add" id="addUnitBtn" onclick="openAddExtinguisherModal()">+ Add Fire Extinguisher</button>
  </div>

  <div class="stat-cards" id="overviewGrid">
    <div class="stat-card stat-card-clickable" onclick="showStatusList('coverage')" role="button" tabindex="0">
      <span class="stat-icon tone-maroon"><i class="bi bi-fire"></i></span>
      <h3>Fire Safety Coverage</h3>
      <div class="value"><?= (int) $coverage_total ?> units</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="showStatusList('readiness')" role="button" tabindex="0">
      <span class="stat-icon tone-green"><i class="bi bi-clipboard2-check"></i></span>
      <h3>Inspection Readiness</h3>
      <div class="value"><?= (int) $inspection_readiness ?>%</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="showStatusList('critical')" role="button" tabindex="0">
      <span class="stat-icon tone-red"><i class="bi bi-exclamation-triangle-fill"></i></span>
      <h3>Critical Alerts</h3>
      <div class="value" id="criticalAlertsValue">0 active</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="showStatusList('aircon')" role="button" tabindex="0">
      <span class="stat-icon tone-neutral"><i class="bi bi-snow2"></i></span>
      <h3>Aircon</h3>
      <div class="value"><?= (int) $aircon_total ?> units</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="showStatusList('aircon-attention')" role="button" tabindex="0">
      <span class="stat-icon tone-red"><i class="bi bi-fan"></i></span>
      <h3>Aircon Not Working</h3>
      <div class="value"><?= (int) $aircon_attention ?> units</div>
    </div>
    <div class="stat-card stat-card-clickable" onclick="scrollToMaintenance()" role="button" tabindex="0" style="display:none">
      <span class="stat-icon tone-gold"><i class="bi bi-clipboard2-check"></i></span>
      <h3>Work Orders</h3>
      <div class="value" id="workOrderCount"><?= (int) $work_order_total ?> open</div>
    </div>
  </div>

<?php /* Holds the section icon while no equipment list with a search bar is showing */ ?>
<div class="table-card" id="sectionHolder" style="margin-bottom:16px;">
  <div class="table-toolbar">
    <div class="toolbar-left">
      <?= view('safety/_section_menu', ['title' => $title ?? null]) ?>
    </div>
  </div>
</div>

  <!-- ── STATUS BOX LIST: shown when an overview card above is clicked ── -->
  <div class="maintenance-section" id="statusListSection" style="display:none">
    <div class="dp-header">
      <div class="dp-section-title" id="statusListTitle"><i class="bi bi-list-ul"></i> List</div>
      <button class="dp-close" onclick="closeStatusList()"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="fe-toolbar-row">
      <div class="toolbar-search">
        <input type="text" id="feSearchInput" class="search-box" placeholder="Search ID, department, date, installer…" oninput="renderStatusList()">
        <i class="bi bi-search search-icon"></i>
      </div>
      <div class="filter-menu-wrapper" id="feFilterWrapper" style="display:none">
        <button type="button" class="filter-btn" onclick="toggleFeFilterMenu()" aria-label="Open filters">
          <i class="bi bi-funnel"></i>
        </button>
        <div class="filter-popup" id="feFilterPopup">
          <div class="filter-popup-title">Filter</div>
          <div class="filter-row">
            <label for="feFilterBuilding">Department</label>
            <select id="feFilterBuilding" onchange="applyFeFilters()">
              <option value="">All Departments</option>
            </select>
          </div>
          <div class="filter-row">
            <label for="feFilterDept">Installed by</label>
            <!-- Options are filled in from the actual fire extinguisher
                 registry (populateFeDeptOptions) — only departments that
                 really appear on this map, not the full company-wide list. -->
            <select id="feFilterDept" onchange="applyFeFilters()">
              <option value="">All Installers</option>
            </select>
          </div>
          <div class="filter-row">
            <label for="feFilterStatus">Status</label>
            <select id="feFilterStatus" onchange="applyFeFilters()">
              <option value="">All Statuses</option>
              <option value="New">Good</option>
              <option value="Refillable">Refillable</option>
              <option value="Defective">Defective</option>
              <option value="Missing">Missing</option>
              <?= \App\Models\ModuleStatusModel::options('extinguisher') ?>
            </select>
          </div>
        </div>
      </div>
    </div>
    <div id="statusListGrid" class="dp-fe-grid"></div>
  </div>

  <!-- ── MAINTENANCE DUE: open work orders + overdue fire extinguishers ── -->
  <div class="maintenance-section" id="maintenanceSection">
    <div style="display:none">
      <div class="dp-section-title"><i class="bi bi-clipboard2-pulse"></i> Open Work Orders</div>
      <div id="workOrderGrid" class="dp-fe-grid"></div>
    </div>

    <div class="dp-section-title"><i class="bi bi-exclamation-triangle-fill"></i> Overdue Fire Extinguishers</div>
    <div id="overdueFeGrid"></div>
  </div>

  <!-- ── MAP & FLOOR PLANS: the icons and the optional map come before the equipment list ── -->
  <div class="map-bar">
    <div class="map-bar-label"><i class="bi bi-geo-alt"></i> Campus map and floor plans</div>
    <div class="map-tool-icons">
      <div class="view-switch" data-map="#mapSection" data-list="#feListCard" role="group" aria-label="Choose view"><button type="button" data-view="list" title="List view" aria-label="List view"><i class="bi bi-check2 vs-check"></i><i class="bi bi-list-ul"></i></button><button type="button" data-view="grid" title="Map view" aria-label="Map view"><i class="bi bi-check2 vs-check"></i><i class="bi bi-map"></i></button><a class="vs-link" href="<?= base_url('safety/floor-plans') ?>" title="Floors - open the floor plans" aria-label="Open the floor plans"><i class="bi bi-layers"></i></a></div>
      <button type="button" class="map-tool-btn active" id="mapToggleBtn" onclick="toggleCampusMap()" title="Show / hide the campus map" aria-label="Show or hide the campus map" style="display:none"><i class="bi bi-map"></i></button>
      <a class="map-tool-btn" style="display:none" href="<?= base_url('safety/floor-plans') ?>" title="Floors — open the floor plans" aria-label="Open the floor plans"><i class="bi bi-layers"></i></a>
    </div>
  </div>
  <!-- ── OPTIONAL MAP: opened with the Map icon above the equipment list ── -->
  <div id="mapSection" class="map-section">
  <!-- ── SUB-TABS: FIRE EXTINGUISHER / AIRCON CONDITION ───────────────── -->
  <div class="sub-tabs">
    <button class="sub-tab active" data-tab="fe" onclick="switchSafetyTab('fe')">
      <i class="bi bi-fire"></i> Fire Extinguisher
    </button>
  </div>

  <div id="subtab-map" class="sub-pane active">
    <div class="map-layout" id="mapLayout">
      <div class="map-container" id="mapContainer">
        <div class="map-search-row">
          <div class="map-search-box map-search-dropdown">
            <i class="bi bi-building"></i>
            <select id="mapBuildingSelect" onchange="onMapBuildingSelect(this.value)">
              <option value="">— Select a Building —</option>
            </select>
          </div>
        </div>
        <div class="map-legend-toggle-wrap">
          <div class="map-legend-row">
          <button type="button" class="map-legend-btn" id="mapLegendBtn" onclick="toggleMapLegend()" aria-label="Toggle legend">
            <i class="bi bi-funnel"></i> Legend
          </button>
          </div>
          <div class="map-legend-popup" id="mapLegendPopup">
            <div class="map-legend" id="legendFe">
              <span class="leg-title">Fire Extinguisher</span>
              <span class="leg-item leg-clickable" data-status="normal" onclick="filterMapByStatus('normal')" role="button" tabindex="0"><span class="leg-dot leg-dot-gray"></span> Normal</span>
              <span class="leg-item leg-clickable" data-status="warning" onclick="filterMapByStatus('warning')" role="button" tabindex="0"><span class="leg-dot leg-dot-red"></span> Warning</span>
              <span class="leg-item leg-clickable" data-status="new" onclick="filterMapByStatus('new')" role="button" tabindex="0"><span class="leg-dot leg-dot-green"></span> Good</span>
              <span class="leg-item leg-clickable" data-status="expires" onclick="filterMapByStatus('expires')" role="button" tabindex="0"><span class="leg-dot leg-dot-amber"></span> Expires Soon</span>
            </div>
            <div class="map-legend" id="legendAircon" style="display:none">
              <span class="leg-title">Aircon Condition</span>
              <span class="leg-item leg-clickable" data-status="normal" onclick="filterMapByStatus('normal')" role="button" tabindex="0"><span class="leg-dot leg-dot-gray"></span> Not Tracked</span>
              <span class="leg-item leg-clickable" data-status="warning" onclick="filterMapByStatus('warning')" role="button" tabindex="0"><span class="leg-dot leg-dot-red"></span> Not Working</span>
              <span class="leg-item leg-clickable" data-status="new" onclick="filterMapByStatus('new')" role="button" tabindex="0"><span class="leg-dot leg-dot-green"></span> Operational</span>
              <span class="leg-item leg-clickable" data-status="expires" onclick="filterMapByStatus('expires')" role="button" tabindex="0"><span class="leg-dot leg-dot-blue"></span> Needs Cleaning</span>
            </div>
          </div>
        </div>

        <div id="campusMapBox" class="campus-map-box">
          <svg id="campusImgSVG" xmlns="http://www.w3.org/2000/svg" style="width:100%;height:auto;max-height:640px;background:#ffffff;"></svg>
        </div>
        <svg id="campusSVG" viewBox="0 0 950 900" xmlns="http://www.w3.org/2000/svg" style="display:none">
          <rect id="z-main" class="campus-area" x="280" y="175" width="205" height="430" rx="3" fill="transparent" stroke="#2a2a2a" stroke-width="1.4" data-name="Main evacuation open space" onclick="selectMapBuilding(this)" />
          <line x1="382" y1="175" x2="382" y2="605" stroke="#2a2a2a" stroke-width="1" opacity=".6" />
          <line x1="280" y1="390" x2="485" y2="390" stroke="#2a2a2a" stroke-width="1" opacity=".6" />
          <text x="382" y="385" class="num" style="font-size:12px;">MAIN EVACUATION</text>
          <text x="382" y="398" class="num" style="font-size:12px;">OPEN SPACE</text>
          <g id="flows"></g>
          <g id="buildings"></g>
          <g id="extinguishers"></g>
          <g id="airconIcons" style="display:none"></g>
        </svg>
      </div>

      <div class="missing-alert" id="missingAlert" style="display:none">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <span id="missingAlertMsg"></span>
        <button onclick="document.getElementById('missingAlert').style.display='none'"><i class="bi bi-x-lg"></i></button>
      </div>

      <div class="drill-panel" id="drillPanel" style="display:none">
        <div class="dp-header">
          <div>
            <div class="dp-title" id="dpTitle">Admin Building</div>
            <div class="dp-sub" id="dpSub">Fire Extinguisher Status</div>
          </div>
          <button class="dp-close" onclick="closeDrill()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="dp-status-box" id="dpStatusBox">Status summary will appear here.</div>

        <div class="dp-section-title"><i class="bi bi-building"></i> Floor</div>
        <div class="floor-tabs" id="floorTabs"></div>
        <div class="floor-diagram" id="floorDiagram"></div>
        <div id="floorUnitDetail"></div>

        <div class="dp-section-title"><i class="bi bi-clock-history"></i> Expiry Alerts</div>
        <div id="dpAlerts" class="dp-alerts"></div>
      </div>
    </div>
  </div>
  </div>

  <!-- ── EQUIPMENT LISTS: fire extinguishers, smoke detectors, fire exits ──── -->
  <?php helper('facilities'); $registerTabs = $register_tabs ?? []; ?>
  <div class="guard-card" id="feListCard" style="padding:18px;margin-bottom:16px;">
    <div class="reg-head">
      <div class="dp-section-title" style="margin:0;"><i class="bi bi-list-ul"></i> Fire Safety Equipment List</div>
    </div>
    <div class="sub-tabs" id="regTabs">
      <?php foreach ($registerTabs as $i => $t): ?>
        <button type="button" class="sub-tab<?= $i === 0 ? ' active' : '' ?>" data-reg="<?= esc($t['key']) ?>" onclick="switchRegTab('<?= esc($t['key'], 'js') ?>')"><?= esc($t['label']) ?> <span class="text-muted">(<?= count($t['rows']) ?>)</span></button>
      <?php endforeach; ?>
    </div>
    <?php foreach ($registerTabs as $i => $t): ?>
      <div class="reg-pane" id="reg-pane-<?= esc($t['key']) ?>" style="<?= $i === 0 ? '' : 'display:none' ?>">
        <div class="table-wrap">
          <table class="sj-table">
            <thead><tr><?php foreach ($t['columns'] as $col): ?><th><?= esc($col) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
              <?php if (empty($t['rows'])): ?>
                <tr><td colspan="<?= count($t['columns']) ?>" class="empty-row">None recorded yet.</td></tr>
              <?php else: foreach ($t['rows'] as $row): ?>
                <tr><?php foreach ($row as $cell): ?><?= fac_cell($cell) ?><?php endforeach; ?></tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endforeach; ?>
  </div>


</div>

<!-- Add Fire Extinguisher modal — previously this could only be registered
     from the mobile app's scan flow; the web side was read-only. -->
<div class="modal" id="addExtinguisherModal">
  <div class="modal-box modal-box-wide">
    <h3>Add Fire Extinguisher</h3>
    <form id="addExtinguisherForm" method="post" action="<?= base_url('safety/addExtinguisher') ?>">
      <?= csrf_field() ?>
      <div class="form-grid2">
        <div class="fg fg-full">
          <label>Unit ID <span class="required-mark">*</span></label>
          <input type="text" name="unit_id" placeholder="e.g. FE-A1B2C3" required>
        </div>
        <div class="fg">
          <label>Building <span class="required-mark">*</span></label>
          <select name="location" id="aeBuilding" onchange="populateAeFloors()" required>
            <option value="">— Select a Building —</option>
          </select>
        </div>
        <div class="fg">
          <label>Floor</label>
          <select name="floor" id="aeFloor"></select>
        </div>
        <div class="fg">
          <label>Type</label>
          <select name="type">
            <option>CO2</option>
            <option>Dry Chemical</option>
            <option>Foam</option>
            <option>Water</option>
          </select>
        </div>
        <div class="fg">
          <label>Weight (kg)</label>
          <input type="number" step="0.1" min="0" name="weight_kg" value="6.0">
        </div>
        <div class="fg">
          <label>Year Acquired</label>
          <input type="number" name="year_acquired" min="1990" max="<?= date('Y') ?>" value="<?= date('Y') ?>">
        </div>
        <div class="fg">
          <label>Status</label>
          <select name="status">
            <option value="New">Good</option>
            <option>Refillable</option>
            <option>Defective</option>
            <option>Missing</option>
            <?= \App\Models\ModuleStatusModel::options('extinguisher') ?>
          </select>
        </div>
        <div class="fg">
          <label>Last Inspection</label>
          <input type="date" name="last_inspection">
        </div>
        <div class="fg">
          <label>Next Due</label>
          <input type="date" name="next_due">
        </div>
        <div class="fg">
          <label>Installed By</label>
          <select name="inspector" id="aeInstaller">
            <option value="">— Unassigned —</option>
          </select>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addExtinguisherModal').style.display='none'">Cancel</button>
        <button type="submit" class="btn-maroon">Add</button>
      </div>
    </form>
  </div>
</div>

<!-- Add Aircon Unit modal — same idea as Add Fire Extinguisher above, just
     for aircon_units; previously this could only be registered from the
     mobile app's scan flow. -->
<div class="modal" id="addAirconModal">
  <div class="modal-box modal-box-wide">
    <h3>Add Aircon Unit</h3>
    <form id="addAirconForm" method="post" action="<?= base_url('safety/addAirconUnit') ?>">
      <?= csrf_field() ?>
      <div class="form-grid2">
        <div class="fg fg-full">
          <label>Unit Name / Model <span class="required-mark">*</span></label>
          <input type="text" name="unit_name" placeholder="e.g. Daikin Split-Type 1.5HP" required>
        </div>
        <div class="fg">
          <label>Building <span class="required-mark">*</span></label>
          <select name="location" id="aaBuilding" onchange="populateAaFloors()" required>
            <option value="">— Select a Building —</option>
          </select>
        </div>
        <div class="fg">
          <label>Floor</label>
          <select name="floor" id="aaFloor"></select>
        </div>
        <div class="fg">
          <label>Condition</label>
          <select name="condition">
            <option>Operational</option>
            <option>Needs Cleaning</option>
            <option>Not Working</option>
          </select>
        </div>
        <div class="fg">
          <label>Assigned Tech</label>
          <select name="assigned_tech" id="aaTech">
            <option value="">— Unassigned —</option>
          </select>
        </div>
        <div class="fg">
          <label>Last Cleaning</label>
          <input type="date" name="last_cleaning">
        </div>
        <div class="fg">
          <label>Next Schedule</label>
          <input type="date" name="next_schedule">
        </div>
        <div class="fg">
          <label>Installed By</label>
          <select name="installed_by" id="aaInstaller">
            <option value="">— Unassigned —</option>
          </select>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addAirconModal').style.display='none'">Cancel</button>
        <button type="submit" class="btn-maroon">Add</button>
      </div>
    </form>
  </div>
</div>

<!-- Overdue extinguisher detail — opens from the Overdue Fire Extinguishers list -->
<div class="modal" id="overdueFeModal" onclick="if(event.target===this)closeOverdueFeModal()">
  <div class="modal-box ofe-modal">
    <div class="ofe-modal-head">
      <span class="ofe-modal-ico"><i class="bi bi-fire"></i></span>
      <div>
        <h3 id="ofeCode">Fire extinguisher</h3>
        <span class="ofe-modal-days" id="ofeDays"></span>
      </div>
      <button type="button" class="ofe-modal-x" onclick="closeOverdueFeModal()" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="ofe-modal-body">
      <div class="ofe-kv"><span>Status</span><strong id="ofeStatus"></strong></div>
      <div class="ofe-kv"><span>Building</span><strong id="ofeLoc"></strong></div>
      <div class="ofe-kv"><span>Floor</span><strong id="ofeFloor"></strong></div>
      <div class="ofe-kv"><span>Type</span><strong id="ofeType"></strong></div>
      <div class="ofe-kv"><span>Next due</span><strong id="ofeDue"></strong></div>
      <div class="ofe-kv"><span>Assigned guard</span><strong id="ofeGuard"></strong></div>
      <div class="ofe-kv"><span>Installed by</span><strong id="ofeInstaller"></strong></div>
    </div>
    <div class="modal-actions">
      <button type="button" onclick="closeOverdueFeModal()">Close</button>
      <button type="button" class="btn-maroon" id="ofeMapBtn"><i class="bi bi-map"></i> Show on campus map</button>
    </div>
  </div>
</div>

<!-- Set Installer modal — shared by fire extinguisher and aircon unit cards -->
<div class="modal" id="installerModal">
  <div class="modal-box">
    <h3>Set Installer</h3>
    <label>Installer</label>
    <select id="installerSelect">
      <option value="">— Unassigned —</option>
    </select>
    <div class="modal-actions">
      <button type="button" onclick="document.getElementById('installerModal').style.display='none'">Cancel</button>
      <button type="button" class="btn-maroon" onclick="saveInstaller()">Save</button>
    </div>
  </div>
</div>

<!-- Report modal removed; reporting now lives in Records, Archiving & Reports -->
<!-- Keyscan modal removed; Keylogs moved to Safety -> Keylogs page -->

<script src="<?= base_url('Assets/js/campus-map.js') ?>?v=<?= @filemtime(FCPATH . 'Assets/js/campus-map.js') ?>"></script>
<script src="<?= base_url('Assets/js/table-tools.js') ?>?v=<?= @filemtime(FCPATH . 'Assets/js/table-tools.js') ?>"></script>
<script>
function switchRegTab(key) {
  document.querySelectorAll('#regTabs .sub-tab').forEach(b => b.classList.toggle('active', b.dataset.reg === key));
  document.querySelectorAll('.reg-pane').forEach(p => p.style.display = p.id === 'reg-pane-' + key ? '' : 'none');
}
document.querySelectorAll('.reg-pane').forEach(attachTableTools);
  fuFollowSectionIcon('sectionHolder', '.reg-pane .tt-toolbar .toolbar-search');
  // feRegistry and airconRegistry come straight from the database
  // (fire_extinguishers / aircon_units) — see SafetyController::index().
  // Aircon units are registered from the mobile app; this just displays them.
  let feRegistry = <?= $fe_registry_json ?>;
  let airconRegistry = <?= $aircon_registry_json ?>;
  let workOrderRegistry = <?= $work_order_registry_json ?>;
  const personnelOptions = <?= $personnel_options_json ?>;
  // Same canonical building list (and per-building floor list) used by
  // FireExtinguisherModel's Building/Floor Coverage stats — not the full
  // map shape list (mapBuildings, further down), which also includes
  // non-building features (gates, the water pump, etc.) that shouldn't be
  // selectable as a fire extinguisher's location.
  const aeBuildings = <?= $buildings_json ?? '[]' ?>;
  const aeBuildingFloors = <?= $building_floors_json ?? '{}' ?>;
  const aeDefaultFloors = <?= $default_floors_json ?? '[]' ?>;

  // Keylogs and Guard data moved to separate Safety pages (sidebar)

  // ── Fire Extinguisher / Aircon Condition tabs ──────────────────────
  // ONE campus map is shared between both categories — switching tabs just
  // recolors the same buildings and changes what the drill panel shows,
  // instead of duplicating the whole map twice.
  let activeSafetyTab = 'fe';
  let currentBuildingName = null;
  let currentFloor = 'Ground Floor';

  // Buildings don't all have the same number of floors — this maps a
  // building name to its actual floor list. Any building not listed here
  // falls back to DEFAULT_FLOORS (unchanged from before this was per-building).
  const DEFAULT_FLOORS = ['Ground Floor', '2nd Floor', '3rd Floor'];
  const BUILDING_FLOORS = {
    "Registrar's Office": ['Ground Floor'],
    'Business and Finance Office': ['Ground Floor'],
    'College of Art & Sciences Building': ['Ground Floor', '2nd Floor', '3rd Floor', '4th Floor'],
    'College of Education Building': ['Ground Floor', '2nd Floor', '3rd Floor', '4th Floor'],
    'College of Nursing': ['Ground Floor', '2nd Floor', '3rd Floor', '4th Floor', '5th Floor', '6th Floor', '7th Floor'],
    'LG Sinco Computer Center Building': ['Ground Floor', '2nd Floor'],
    'College of Agriculture and SIE': ['Ground Floor', '2nd Floor', '3rd Floor'],
    'College of Law Building': ['Ground Floor', '1st Floor'],
    'University Library': ['Ground Floor', '2nd Floor', '3rd Floor'],
    'College of Business Economics and Accountancy': ['Ground Floor', '2nd Floor', '3rd Floor', '4th Floor'],
  };
  function floorsForBuilding(name) {
    return BUILDING_FLOORS[name] || DEFAULT_FLOORS;
  }

  function switchSafetyTab(tab) {
    activeSafetyTab = tab;
    document.querySelectorAll('.sub-tab[data-tab]').forEach(b => b.classList.toggle('active', b.getAttribute('data-tab') === tab));
    document.getElementById('legendFe').style.display = tab === 'fe' ? 'flex' : 'none';
    document.getElementById('legendAircon').style.display = tab === 'aircon' ? 'flex' : 'none';
    // The 🧯 / ❄️ markers only make sense for the tab they belong to.
    document.getElementById('extinguishers').style.display = tab === 'fe' ? '' : 'none';
    document.getElementById('airconIcons').style.display = tab === 'aircon' ? '' : 'none';

    // The page-header "+ Add …" button always adds to whichever category
    // is on screen, instead of always opening Add Fire Extinguisher.
    const addBtn = document.getElementById('addUnitBtn');
    if (tab === 'fe') {
      addBtn.textContent = '+ Add Fire Extinguisher';
      addBtn.onclick = openAddExtinguisherModal;
    } else {
      addBtn.textContent = '+ Add Aircon Unit';
      addBtn.onclick = openAddAirconModal;
    }

    mapStatusFilter = null;
    closeDrill();
    recolorMap();
  }

  // Legend items act as a toggle filter on the map — click a status to dim
  // every building that isn't that status; click the same one again to clear.
  let mapStatusFilter = null;

  function filterMapByStatus(status) {
    mapStatusFilter = (mapStatusFilter === status) ? null : status;

    document.querySelectorAll('.map-legend .leg-item').forEach(el => {
      el.classList.toggle('leg-active', el.getAttribute('data-status') === mapStatusFilter);
    });

    document.querySelectorAll('#campusSVG .campus-area').forEach(shape => {
      const name = shape.getAttribute('data-name');
      const status2 = computeAreaStatus(name, activeSafetyTab);
      shape.classList.toggle('campus-area-dimmed', !!mapStatusFilter && status2 !== mapStatusFilter);
    });
    drawImageMap();
  }

  // Single source of truth for a zone's status, per category. The map
  // coloring uses whichever tab is active; the Critical Alerts stat card
  // always reads the Fire Extinguisher status specifically, regardless of
  // which tab is open, so that headline number never silently changes.
  // The date columns already say how new a unit is, so a brand-new extinguisher is simply shown as Good.
  function feStatusLabel(s) { return s === 'New' ? 'Good' : s; }

  function computeAreaStatus(buildingName, tab) {
    if (!buildingName) return 'normal';

    if (tab === 'fe') {
      const units = feRegistry.filter(u => u.loc === buildingName);
      if (units.length === 0) return 'normal';
      const today = new Date();
      const daysLeft = u => Math.ceil((new Date(u.nextDue) - today) / 86400000);
      if (units.some(u => u.status === 'Missing' || u.status === 'Defective' || daysLeft(u) < 0)) return 'warning';
      if (units.some(u => u.status === 'Refillable' || daysLeft(u) < 30)) return 'expires';
      if (units.every(u => u.status === 'New')) return 'new';
      return 'normal';
    }

    const units = airconRegistry.filter(u => u.loc === buildingName);
    if (units.length === 0) return 'normal';
    if (units.some(u => u.condition === 'Not Working')) return 'warning';
    if (units.some(u => u.condition === 'Needs Cleaning')) return 'expires';
    if (units.every(u => u.condition === 'Operational')) return 'new';
    return 'normal';
  }

  function selectMapBuilding(el) {
    document.querySelectorAll('#campusSVG .campus-area').forEach(g => g.classList.remove('area-selected'));
    el.classList.add('area-selected');

    const name = el.getAttribute('data-name') || el.id || 'Campus area';
    currentBuildingName = name;
    const buildingSelect = document.getElementById('mapBuildingSelect');
    if (buildingSelect) buildingSelect.value = name;

    const units = getUnitsForCurrentBuilding();
    const floors = floorsForBuilding(name);
    currentFloor = floors.find(f => units.some(u => (u.floor || 'Ground Floor') === f)) || floors[0];

    document.getElementById('mapLayout').classList.add('drilled');
    document.getElementById('dpTitle').textContent = name;
    document.getElementById('dpSub').textContent = activeSafetyTab === 'fe' ? 'Fire Extinguisher Status' : 'Aircon Condition';

    const status = computeAreaStatus(name, activeSafetyTab);
    renderStatusBox(status);
    renderFloorTabs();
    renderFloorDiagram();
    renderExpiryAlerts();

    const missing = activeSafetyTab === 'fe' && units.some(u => u.status === 'Missing');
    const alertBanner = document.getElementById('missingAlert');
    if (missing) {
      document.getElementById('missingAlertMsg').textContent = `⚠ Missing fire extinguisher detected in ${name}. Admin notified.`;
      alertBanner.style.display = 'flex';
    } else {
      alertBanner.style.display = 'none';
    }

    document.getElementById('drillPanel').style.display = 'block';
  }

  function renderStatusBox(status) {
    const copy = activeSafetyTab === 'fe'
      ? {
          warning: ['Warning', 'Immediate attention needed for this area.'],
          expires: ['Expires Soon', 'This area has equipment nearing expiry.'],
          new: ['Normal', 'This area has recently installed equipment.'],
          normal: ['Normal', 'No special alert status for this area.'],
        }
      : {
          warning: ['Not Working', 'One or more aircon units in this building need repair.'],
          expires: ['Needs Cleaning', 'Aircon units here are due for cleaning.'],
          new: ['Operational', 'All aircon units in this building are working normally.'],
          normal: ['Not Tracked', 'No aircon unit recorded for this building yet.'],
        };
    const [label, sub] = copy[status];
    document.getElementById('dpStatusBox').innerHTML = `<strong>${label}</strong><div>${sub}</div>`;

    const drillPanelEl = document.getElementById('drillPanel');
    drillPanelEl.classList.remove('st-warning', 'st-new', 'st-expires', 'st-normal');
    drillPanelEl.classList.add(`st-${status}`);
  }

  function getUnitsForCurrentBuilding() {
    return activeSafetyTab === 'fe'
      ? feRegistry.filter(u => u.loc === currentBuildingName)
      : airconRegistry.filter(u => u.loc === currentBuildingName);
  }

  function renderFloorTabs() {
    const units = getUnitsForCurrentBuilding();
    document.getElementById('floorTabs').innerHTML = floorsForBuilding(currentBuildingName).map(f => {
      const count = units.filter(u => (u.floor || 'Ground Floor') === f).length;
      return `<button type="button" class="floor-tab ${f === currentFloor ? 'active' : ''}" onclick="selectFloor('${f}')">${f} <span class="floor-count">${count}</span></button>`;
    }).join('');
  }

  function selectFloor(floor) {
    currentFloor = floor;
    renderFloorTabs();
    renderFloorDiagram();
    document.getElementById('floorUnitDetail').innerHTML = '';
  }

  // Schematic floor diagram — not a real blueprint (none exists in the data),
  // just a simple floor outline with each unit as a hoverable, clickable icon.
  function renderFloorDiagram() {
    const units = getUnitsForCurrentBuilding().filter(u => (u.floor || 'Ground Floor') === currentFloor);
    const container = document.getElementById('floorDiagram');

    if (!units.length) {
      container.innerHTML = `<div class="floor-plan-empty">No ${activeSafetyTab === 'fe' ? 'fire extinguisher' : 'aircon unit'} recorded on this floor.</div>`;
      return;
    }

    const icon = activeSafetyTab === 'fe' ? 'bi-fire' : 'bi-snow2';
    container.innerHTML = `
      <div class="floor-plan">
        <div class="floor-plan-label">${esc(currentFloor)} Plan</div>
        <div class="floor-plan-icons">
          ${units.map((u, i) => {
            const idKey = activeSafetyTab === 'fe' ? u.id : u.unit;
            const sev = activeSafetyTab === 'fe'
              ? (u.status === 'Missing' || u.status === 'Defective' ? 'fp-critical' : u.status === 'Refillable' ? 'fp-warn' : 'fp-ok')
              : (u.condition === 'Not Working' ? 'fp-critical' : u.condition === 'Needs Cleaning' ? 'fp-warn' : 'fp-ok');
            return `<button type="button" class="floor-plan-icon ${sev}" title="${esc(idKey)}" onclick="selectFloorUnit(${i})">
              <i class="bi ${icon}"></i><span>${esc(idKey)}</span>
            </button>`;
          }).join('')}
        </div>
      </div>`;
  }

  function selectFloorUnit(i) {
    const units = getUnitsForCurrentBuilding().filter(u => (u.floor || 'Ground Floor') === currentFloor);
    const u = units[i];
    if (!u) return;

    document.querySelectorAll('.floor-plan-icon').forEach((el, idx) => el.classList.toggle('selected', idx === i));
    const target = document.getElementById('floorUnitDetail');

    if (activeSafetyTab === 'fe') {
      const today = new Date();
      const daysLeft = Math.ceil((new Date(u.nextDue) - today) / 86400000);
      target.innerHTML = `
        <div class="fe-card ${daysLeft < 0 ? 'fe-urgent' : daysLeft < 30 ? 'fe-warn' : 'fe-ok'}">
          <div class="fec-id">${esc(u.id)}</div>
          <div class="fec-status status-${u.status.toLowerCase().replace(' ', '')}">${esc(feStatusLabel(u.status))}</div>
          <div class="fec-row"><span>Type</span><strong>${esc(u.type)}</strong></div>
          <div class="fec-row"><span>Floor</span><strong>${esc(u.floor || 'Ground Floor')}</strong></div>
          <div class="fec-row"><span>Weight</span><strong>${u.kg} kg</strong></div>
          <div class="fec-row"><span>Installed</span><strong>${esc(u.year)}</strong></div>
          <div class="fec-row"><span>Installed by</span><strong>${esc(u.inspector)} <button type="button" class="fec-edit-btn" title="Change installed by" onclick="openInstallerModal('fe', ${u.dbId}, '${esc(u.inspector).replace(/'/g, "\\'")}')"><i class="bi bi-pencil-fill"></i></button></strong></div>
          <div class="fec-row"><span>Assigned Guard</span><strong>${esc(u.assigned)}</strong></div>
          <div class="fec-row"><span>Last Insp.</span><strong>${esc(u.lastInsp)}</strong></div>
          <div class="fec-row"><span>Next Due</span><strong class="${daysLeft < 0 ? 'text-danger' : daysLeft < 30 ? 'text-warn' : ''}">${esc(u.nextDue)} (${daysLeft < 0 ? 'OVERDUE' : daysLeft + 'd'})</strong></div>
        </div>`;
    } else {
      const done = u.checklist.filter(t => t.done).length;
      const total = u.checklist.length;
      target.innerHTML = `
        <div class="fe-card ${u.condition === 'Operational' ? 'fe-ok' : u.condition === 'Needs Cleaning' ? 'fe-warn' : 'fe-urgent'}">
          <div class="fec-id">${esc(u.unit)}</div>
          <div class="fec-status">${esc(u.condition)}</div>
          <div class="fec-row"><span>Floor</span><strong>${esc(u.floor || 'Ground Floor')}</strong></div>
          <div class="fec-row"><span>Last Cleaning</span><strong>${esc(u.lastClean) || '—'}</strong></div>
          <div class="fec-row"><span>Next Schedule</span><strong>${esc(u.nextDue) || '—'}</strong></div>
          <div class="fec-row"><span>Assigned Tech</span><strong>${esc(u.tech)}</strong></div>
          <div class="fec-row"><span>Installer</span><strong>${esc(u.installedBy)} <button type="button" class="fec-edit-btn" title="Change installer" onclick="openInstallerModal('aircon', ${u.id}, '${esc(u.installedBy).replace(/'/g, "\\'")}')"><i class="bi bi-pencil-fill"></i></button></strong></div>
          <div class="fec-row"><span>Checklist</span><strong>${done}/${total} done</strong></div>
        </div>`;
    }
  }

  function renderExpiryAlerts() {
    const units = getUnitsForCurrentBuilding();
    const target = document.getElementById('dpAlerts');
    let html = '';

    if (activeSafetyTab === 'fe') {
      const today = new Date();
      units.forEach(u => {
        const daysLeft = Math.ceil((new Date(u.nextDue) - today) / 86400000);
        if (daysLeft < 30) {
          html += `<div class="dp-alert-item ${daysLeft < 0 ? 'urgent' : 'warn'}"><i class="bi bi-exclamation-triangle-fill"></i> <strong>${esc(u.id)}</strong> (${esc(u.floor || 'Ground Floor')}) — Next inspection due in ${daysLeft < 0 ? Math.abs(daysLeft) + ' days overdue' : daysLeft + ' days'}.</div>`;
        }
      });
    } else {
      units.forEach(u => {
        if (u.condition !== 'Operational') {
          html += `<div class="dp-alert-item ${u.condition === 'Not Working' ? 'urgent' : 'warn'}"><i class="bi bi-exclamation-triangle-fill"></i> <strong>${esc(u.unit)}</strong> (${esc(u.floor || 'Ground Floor')}) — ${esc(u.condition)}.</div>`;
        }
      });
    }

    target.innerHTML = html || '<div class="no-alert">No active alerts for this area.</div>';
  }

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = String(s ?? '');
    return d.innerHTML;
  }

  // Set Installer modal — shared by fire extinguisher ('fe') and aircon
  // ('aircon') unit cards. Saving updates the record's installer/inspector
  // (matched by full name against Personnel) so it shows up on that
  // person's profile page too.
  let installerTarget = null;

  function openInstallerModal(kind, dbId, currentName) {
    installerTarget = { kind, dbId };
    const select = document.getElementById('installerSelect');
    select.innerHTML = '<option value="">— Unassigned —</option>'
      + personnelOptions.map(name => `<option value="${esc(name)}">${esc(name)}</option>`).join('');
    if (currentName && currentName !== '—') select.value = currentName;
    document.getElementById('installerModal').style.display = 'flex';
  }

  // Add Fire Extinguisher modal — previously only possible from the mobile
  // app's scan flow. Building/Floor selects use the same canonical list
  // the Building/Floor Coverage stats are built from, so a unit added here
  // can only ever land on a building this app actually tracks coverage for.
  function openAddExtinguisherModal() {
    const buildingSelect = document.getElementById('aeBuilding');
    buildingSelect.innerHTML = '<option value="">— Select a Building —</option>'
      + [...aeBuildings].sort((a, b) => a.localeCompare(b)).map(b => `<option value="${esc(b)}">${esc(b)}</option>`).join('');

    const installerSelect = document.getElementById('aeInstaller');
    installerSelect.innerHTML = '<option value="">— Unassigned —</option>'
      + personnelOptions.map(name => `<option value="${esc(name)}">${esc(name)}</option>`).join('');

    document.getElementById('addExtinguisherForm').reset();
    populateAeFloors();
    document.getElementById('addExtinguisherModal').style.display = 'flex';
  }

  function populateAeFloors() {
    const building = document.getElementById('aeBuilding').value;
    const floors = aeBuildingFloors[building] || aeDefaultFloors;
    document.getElementById('aeFloor').innerHTML = floors.map(f => `<option value="${esc(f)}">${esc(f)}</option>`).join('');
  }

  // Add Aircon Unit modal — same building/floor coverage list as Add Fire
  // Extinguisher above, just posting to aircon_units instead.
  function openAddAirconModal() {
    const buildingSelect = document.getElementById('aaBuilding');
    buildingSelect.innerHTML = '<option value="">— Select a Building —</option>'
      + [...aeBuildings].sort((a, b) => a.localeCompare(b)).map(b => `<option value="${esc(b)}">${esc(b)}</option>`).join('');

    const techSelect = document.getElementById('aaTech');
    techSelect.innerHTML = '<option value="">— Unassigned —</option>'
      + personnelOptions.map(name => `<option value="${esc(name)}">${esc(name)}</option>`).join('');

    const installerSelect = document.getElementById('aaInstaller');
    installerSelect.innerHTML = '<option value="">— Unassigned —</option>'
      + personnelOptions.map(name => `<option value="${esc(name)}">${esc(name)}</option>`).join('');

    document.getElementById('addAirconForm').reset();
    populateAaFloors();
    document.getElementById('addAirconModal').style.display = 'flex';
  }

  function populateAaFloors() {
    const building = document.getElementById('aaBuilding').value;
    const floors = aeBuildingFloors[building] || aeDefaultFloors;
    document.getElementById('aaFloor').innerHTML = floors.map(f => `<option value="${esc(f)}">${esc(f)}</option>`).join('');
  }

  function saveInstaller() {
    if (!installerTarget) return;
    const name = document.getElementById('installerSelect').value;
    const url = installerTarget.kind === 'fe'
      ? `<?= base_url('safety/setInstaller/') ?>${installerTarget.dbId}`
      : `<?= base_url('safety/setAirconInstaller/') ?>${installerTarget.dbId}`;

    const fd = new FormData();
    fd.append('installed_by', name);

    fetch(url, { method: 'POST', headers: csrfHeaders(), body: fd })
      .then(r => r.json())
      .then(res => {
        if (!res.success) throw new Error('Could not save installer.');
        const registry = installerTarget.kind === 'fe' ? feRegistry : airconRegistry;
        const idKey = installerTarget.kind === 'fe' ? 'dbId' : 'id';
        const field = installerTarget.kind === 'fe' ? 'inspector' : 'installedBy';
        const unit = registry.find(u => u[idKey] === installerTarget.dbId);
        if (unit) unit[field] = name || '—';

        document.getElementById('installerModal').style.display = 'none';
        const selectedIcons = [...document.querySelectorAll('.floor-plan-icon')];
        const selectedIdx = selectedIcons.findIndex(el => el.classList.contains('selected'));
        if (selectedIdx !== -1) selectFloorUnit(selectedIdx);
        showToast('Installer updated.');
      })
      .catch(() => showToast('Could not save installer. Please try again.', true));
  }

  const priorityUrgency = { Critical: 'fe-urgent', High: 'fe-warn', Medium: 'fe-ok' };

  function renderWorkOrders() {
    const grid = document.getElementById('workOrderGrid');
    if (!workOrderRegistry.length) {
      grid.innerHTML = `<div class="no-data" style="padding:1rem;">No open work orders.</div>`;
      return;
    }
    grid.innerHTML = workOrderRegistry.map(w => `
      <div class="fe-card ${priorityUrgency[w.priority] || 'fe-ok'}">
        <button type="button" class="fe-card-close" title="Close work order" onclick="closeWorkOrder(${w.dbId})"><i class="bi bi-x-lg"></i></button>
        <div class="fec-id">${esc(w.id)}</div>
        <div class="fec-status">${esc(w.priority)} priority</div>
        <div class="fec-row"><span>Issue</span><strong>${esc(w.issue)}</strong></div>
        <div class="fec-row"><span>Location</span><strong>${esc(w.loc)}</strong></div>
        <div class="fec-row"><span>Stage</span><strong>${esc(w.stage)}</strong></div>
        <div class="fec-row"><span>Reported by</span><strong>${esc(w.reported)}</strong></div>
        <div class="fec-row"><span>Assigned to</span><strong>${esc(w.assigned)}</strong></div>
        <div class="fec-row"><span>Logged</span><strong>${esc(w.logged)}</strong></div>
      </div>`).join('');
  }

  // Hides the work order from view (and updates the Work Orders stat box) —
  // this is display-only for now, not saved, so it reappears on refresh.
  function closeWorkOrder(dbId) {
    workOrderRegistry = workOrderRegistry.filter(w => w.dbId !== dbId);
    renderWorkOrders();
    document.getElementById('workOrderCount').textContent = `${workOrderRegistry.length} open`;
  }

  // Computed client-side from the same feRegistry already loaded for the
  // campus map — no separate query needed, this is just the subset that's
  // past its next_due date, flattened across all buildings.
  // Only previews the first few overdue units so this overview box doesn't
  // grow without bound — "View more" hands off to the full, filterable list
  // already built for the Inspection Readiness KPI card.
  const OVERDUE_FE_PREVIEW_LIMIT = 5;

  // One compact line per overdue unit, worst first, so the section stays short even with many
  // overdue extinguishers. Clicking a line opens the unit on the campus map (same as before).
  function renderOverdueFe() {
    const grid = document.getElementById('overdueFeGrid');
    const today = new Date();
    const overdue = feRegistry
      .filter(u => u.nextDue && new Date(u.nextDue) < today)
      .map(u => ({ u, days: Math.abs(Math.ceil((new Date(u.nextDue) - today) / 86400000)) }))
      .sort((x, y) => y.days - x.days);
    if (!overdue.length) {
      grid.innerHTML = `<div class="no-data" style="padding:1rem;">No overdue fire extinguishers.</div>`;
      return;
    }
    const oldest = overdue[0].days;
    const tier = d => d >= 90 ? 'ofe-high' : d >= 30 ? 'ofe-mid' : 'ofe-low';
    const rows = overdue.slice(0, OVERDUE_FE_PREVIEW_LIMIT).map(({ u, days }) => `
      <button type="button" class="ofe-row ${tier(days)}" title="View details of ${esc(u.id)}" onclick="openOverdueFeDetail('${esc(u.id).replace(/'/g, "\'")}')">
        <span class="ofe-code">${esc(u.id)}</span>
        <span class="ofe-loc">${esc(u.loc)}</span>
        <span class="ofe-status status-${u.status.toLowerCase().replace(' ','')}">${esc(feStatusLabel(u.status))}</span>
        <span class="ofe-days">${days} days overdue</span>
        <i class="bi bi-chevron-right ofe-go"></i>
      </button>`).join('');
    const more = overdue.length > OVERDUE_FE_PREVIEW_LIMIT
      ? `<button type="button" class="ofe-more" onclick="showStatusList('readiness')">View all ${overdue.length} overdue <i class="bi bi-arrow-right"></i></button>`
      : '';
    grid.innerHTML = `
      <div class="ofe-card">
        <div class="ofe-summary">
          <span><strong>${overdue.length}</strong> overdue</span>
          <span class="ofe-dot"></span>
          <span>Oldest: <strong>${oldest} days</strong></span>
        </div>
        <div class="ofe-list">${rows}</div>
        ${more}
      </div>`;
  }

  // Jump straight from an overdue-extinguisher card to its exact spot on the
  // campus map, with that unit's detail already open in the drill panel —
  // saves hunting for the right building/floor manually.
  function openOverdueFeDetail(id) {
    const u = feRegistry.find(x => x.id === id);
    if (!u) return;
    const days = u.nextDue ? Math.abs(Math.ceil((new Date(u.nextDue) - new Date()) / 86400000)) : null;
    const set = (k, v) => { document.getElementById(k).textContent = (v === undefined || v === null || v === '') ? '—' : v; };
    set('ofeCode', u.id);
    set('ofeDays', days !== null ? days + ' days overdue' : '');
    set('ofeStatus', feStatusLabel(u.status));
    set('ofeLoc', u.loc);
    set('ofeFloor', u.floor || 'Ground Floor');
    set('ofeType', u.type);
    set('ofeDue', u.nextDue);
    set('ofeGuard', u.assigned);
    set('ofeInstaller', u.inspector);
    document.getElementById('ofeMapBtn').onclick = function () { closeOverdueFeModal(); showOverdueFeOnMap(id); };
    document.getElementById('overdueFeModal').style.display = 'flex';
  }
  function closeOverdueFeModal() { document.getElementById('overdueFeModal').style.display = 'none'; }

  // The campus map is hidden until asked for, so switch it on first, then jump to the unit.
  function showOverdueFeOnMap(id) {
    const u = feRegistry.find(x => x.id === id);
    if (!u) return;

    if (activeSafetyTab !== 'fe') switchSafetyTab('fe');
    setCampusMap(true);

    zoomToBuilding(u.loc);

    // zoomToBuilding/selectMapBuilding auto-pick whichever floor has any
    // unit, which isn't necessarily this unit's floor — pin it explicitly.
    currentFloor = u.floor || 'Ground Floor';
    renderFloorTabs();
    renderFloorDiagram();

    const unitsOnFloor = getUnitsForCurrentBuilding().filter(x => (x.floor || 'Ground Floor') === currentFloor);
    const idx = unitsOnFloor.findIndex(x => x.id === id);
    if (idx > -1) selectFloorUnit(idx);

    document.getElementById('mapLayout').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function scrollToMaintenance() {
    document.getElementById('maintenanceSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  // Cards render collapsed by default (header only) — click the chevron to
  // expand the details. Keeps a long list of units scannable instead of
  // always showing every field for every card.
  function feUnitCardHtml(u) {
    const today = new Date();
    const daysLeft = u.nextDue ? Math.ceil((new Date(u.nextDue) - today) / 86400000) : null;
    const sev = daysLeft === null ? 'fe-ok' : daysLeft < 0 ? 'fe-urgent' : daysLeft < 30 ? 'fe-warn' : 'fe-ok';
    return `
      <div class="fe-card ${sev} fe-collapsed">
        <button type="button" class="fe-card-toggle" title="Expand/collapse" onclick="toggleFeCard(this)"><i class="bi bi-chevron-down"></i></button>
        <div class="fec-id">${esc(u.id)}</div>
        <div class="fec-status status-${u.status.toLowerCase().replace(' ', '')}">${esc(feStatusLabel(u.status))}</div>
        <div class="fec-body">
          <div class="fec-row"><span>Department</span><strong>${esc(u.loc)} (${esc(u.floor || 'Ground Floor')})</strong></div>
          <div class="fec-row"><span>Type</span><strong>${esc(u.type)}</strong></div>
          <div class="fec-row"><span>Installed by</span><strong>${esc(u.inspector)}</strong></div>
          <div class="fec-row"><span>Next Due</span><strong class="${daysLeft !== null && daysLeft < 0 ? 'text-danger' : daysLeft !== null && daysLeft < 30 ? 'text-warn' : ''}">${esc(u.nextDue) || '—'}${daysLeft !== null ? ` (${daysLeft < 0 ? 'OVERDUE' : daysLeft + 'd'})` : ''}</strong></div>
        </div>
      </div>`;
  }

  // Accordion behavior: expanding a card collapses whichever other card in
  // the same grid was open, so at most one is expanded at a time.
  function toggleFeCard(btn) {
    const card = btn.closest('.fe-card');
    const willExpand = card.classList.contains('fe-collapsed');

    if (willExpand) {
      const container = card.closest('.dp-fe-grid') || card.parentElement;
      container.querySelectorAll('.fe-card').forEach(other => {
        if (other !== card) setFeCardCollapsed(other, true);
      });
    }

    setFeCardCollapsed(card, !willExpand);
  }

  function setFeCardCollapsed(card, collapsed) {
    card.classList.toggle('fe-collapsed', collapsed);
    const icon = card.querySelector('.fe-card-toggle i');
    if (icon) {
      icon.classList.toggle('bi-chevron-down', collapsed);
      icon.classList.toggle('bi-chevron-up', !collapsed);
    }
  }

  function airconUnitCardHtml(u) {
    const done = u.checklist.filter(t => t.done).length;
    const total = u.checklist.length;
    const sev = u.condition === 'Operational' ? 'fe-ok' : u.condition === 'Needs Cleaning' ? 'fe-warn' : 'fe-urgent';
    return `
      <div class="fe-card ${sev} fe-collapsed">
        <button type="button" class="fe-card-toggle" title="Expand/collapse" onclick="toggleFeCard(this)"><i class="bi bi-chevron-down"></i></button>
        <div class="fec-id">${esc(u.unit)}</div>
        <div class="fec-status">${esc(u.condition)}</div>
        <div class="fec-body">
          <div class="fec-row"><span>Location</span><strong>${esc(u.loc)} (${esc(u.floor || 'Ground Floor')})</strong></div>
          <div class="fec-row"><span>Assigned Tech</span><strong>${esc(u.tech)}</strong></div>
          <div class="fec-row"><span>Checklist</span><strong>${done}/${total} done</strong></div>
        </div>
      </div>`;
  }

  // Overview cards open a flat list of matching units below them — reuses
  // the same fe-card look as the floor drill-down and the maintenance grids.
  let currentStatusKind = null;

  function baseUnitsForKind(kind) {
    const today = new Date();
    if (kind === 'coverage') return { title: 'All Fire Extinguishers', units: feRegistry, cardFn: feUnitCardHtml, isFe: true };
    if (kind === 'readiness') return { title: 'Overdue Fire Extinguishers', units: feRegistry.filter(u => u.nextDue && new Date(u.nextDue) < today), cardFn: feUnitCardHtml, isFe: true };
    if (kind === 'critical') return { title: 'Critical Fire Extinguishers', units: feRegistry.filter(u => u.status === 'Missing' || u.status === 'Defective' || (u.nextDue && new Date(u.nextDue) < today)), cardFn: feUnitCardHtml, isFe: true };
    if (kind === 'aircon-attention') return { title: 'Aircon Units Not Working', units: airconRegistry.filter(u => u.condition === 'Not Working'), cardFn: airconUnitCardHtml, isFe: false, byFloor: true };
    return { title: 'All Aircon Units', units: airconRegistry, cardFn: airconUnitCardHtml, isFe: false, byFloor: true };
  }

  // Clicking the same KPI card that's already open closes it — clicking a
  // different one switches the panel to that card's list instead.
  function showStatusList(kind) {
    const panel = document.getElementById('statusListSection');
    if (panel.style.display === 'block' && currentStatusKind === kind) {
      closeStatusList();
      return;
    }

    currentStatusKind = kind;
    const { isFe } = baseUnitsForKind(kind);

    document.getElementById('feSearchInput').value = '';
    document.getElementById('feFilterWrapper').style.display = isFe ? '' : 'none';
    document.getElementById('feFilterPopup').classList.remove('visible');
    if (isFe) {
      document.getElementById('feFilterBuilding').value = '';
      document.getElementById('feFilterDept').value = '';
      document.getElementById('feFilterStatus').value = '';
      populateFeBuildingOptions();
      populateFeDeptOptions();
    }

    renderStatusList();

    panel.style.display = 'block';
  }

  function closeStatusList() {
    document.getElementById('statusListSection').style.display = 'none';
  }

  // Re-renders the currently open status list, applying the search box plus
  // (for fire extinguishers) the Building/Department/Status filters on top
  // of whichever KPI card was clicked.
  function renderStatusList() {
    const { title, units, cardFn, isFe, byFloor } = baseUnitsForKind(currentStatusKind);

    let filtered = units;
    if (isFe) {
      const building = document.getElementById('feFilterBuilding').value;
      const installedBy = document.getElementById('feFilterDept').value;
      const status = document.getElementById('feFilterStatus').value;
      filtered = units.filter(u =>
        (!building || u.loc === building)
        && (!installedBy || u.inspector === installedBy)
        && (!status || u.status === status)
      );
    }

    const search = (document.getElementById('feSearchInput')?.value || '').trim().toLowerCase();
    if (search) {
      filtered = filtered.filter(u => unitSearchBlob(u).includes(search));
    }

    document.getElementById('statusListTitle').innerHTML = `<i class="bi bi-list-ul"></i> ${title}`;

    const grid = document.getElementById('statusListGrid');
    // Floor-grouped lists break into several short per-floor rows, and the
    // auto-fit column sizing used for a single flat row would stretch each
    // row's cards to a different width depending on how many are in it —
    // fixed-width columns here keep every card the same size regardless.
    grid.classList.toggle('by-floor-grid', !!byFloor);

    if (!filtered.length) {
      grid.innerHTML = '<div class="no-data" style="padding:1rem;">No matching units.</div>';
      return;
    }

    grid.innerHTML = byFloor
      ? groupedByFloorHtml(filtered, cardFn)
      : filtered.map(cardFn).join('');

    // A search that narrows to exactly one unit opens its card straight
    // away — no extra click on the chevron to see the details you just
    // searched for. Several matches stay collapsed so the list doesn't jump.
    if (search && filtered.length === 1) {
      const card = grid.querySelector('.fe-card');
      if (card) setFeCardCollapsed(card, false);
    }
  }

  // Everything a unit card shows (ID, department/location, floor, type,
  // status/condition, installer/tech, and dates in ISO plus written-out
  // forms like "oct 11, 2026" / "october 2026") lowercased into one string,
  // so the search box can match any of it — not just ID and location.
  function unitSearchBlob(u) {
    const dateForms = d => {
      if (!d) return '';
      const dt = new Date(d);
      if (isNaN(dt)) return String(d);
      return [
        String(d),
        dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
        dt.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }),
        dt.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }),
      ].join(' ');
    };
    return [
      u.id, u.unit, u.loc, u.floor, u.type, feStatusLabel(u.status), u.condition,
      u.inspector, u.tech, u.assigned, u.installedBy,
      dateForms(u.nextDue), dateForms(u.lastInsp), dateForms(u.lastClean),
    ].filter(v => v !== undefined && v !== null).join(' ').toLowerCase();
  }

  // Groups units into per-floor sections with a divider header, so a long
  // aircon list reads floor-by-floor instead of as one flat wall of cards.
  function groupedByFloorHtml(units, cardFn) {
    const floors = [...new Set(units.map(u => u.floor || 'Ground Floor'))];
    floors.sort((a, b) => {
      if (a === 'Ground Floor') return -1;
      if (b === 'Ground Floor') return 1;
      const na = parseInt(a, 10), nb = parseInt(b, 10);
      if (!isNaN(na) && !isNaN(nb)) return na - nb;
      return a.localeCompare(b);
    });
    return floors.map(floor => `
      <div class="dp-fe-floor-divider">${esc(floor)}</div>
      ${units.filter(u => (u.floor || 'Ground Floor') === floor).map(cardFn).join('')}
    `).join('');
  }

  function applyFeFilters() {
    renderStatusList();
  }

  function populateFeBuildingOptions() {
    const select = document.getElementById('feFilterBuilding');
    const buildings = [...new Set(feRegistry.map(u => u.loc))].sort();
    select.innerHTML = '<option value="">All Departments</option>'
      + buildings.map(b => `<option value="${esc(b)}">${esc(b)}</option>`).join('');
  }

  // Only "Installed by" (installer) names actually recorded on a fire
  // extinguisher on the map — not the full Maintenance roster, which would
  // include people who haven't actually installed anything yet.
  function populateFeDeptOptions() {
    const select = document.getElementById('feFilterDept');
    const installers = [...new Set(feRegistry.map(u => u.inspector).filter(name => name && name !== '—'))].sort();
    select.innerHTML = '<option value="">All Installers</option>'
      + installers.map(name => `<option value="${esc(name)}">${esc(name)}</option>`).join('');
  }

  function toggleFeFilterMenu() {
    document.getElementById('feFilterPopup').classList.toggle('visible');
  }

  document.addEventListener('click', e => {
    const wrapper = document.getElementById('feFilterWrapper');
    const popup = document.getElementById('feFilterPopup');
    if (wrapper && !wrapper.contains(e.target)) {
      popup.classList.remove('visible');
    }
  });

  renderWorkOrders();
  renderOverdueFe();

  // Arriving from the Dashboard's "Maintenance Due" box — jump straight to
  // this section instead of making the user hunt for it.
  if (new URLSearchParams(window.location.search).get('filter') === 'duework') {
    scrollToMaintenance();
  }

  // Redrawn from the corrected hand-traced campus map (fu_evacuation_map.html)
  // so buildings no longer overlap and match the real layout.
  const rectBuildings = [
    { n: 1, name: 'Main Entrance Gate', x: 836, y: 784, w: 46, h: 24 },
    { n: 2, name: 'University Cafeteria, Bookstore, Sewing', x: 320, y: 782, w: 148, h: 66 },
    { n: 3, name: 'College of Law Building', x: 320, y: 612, w: 155, h: 112 },
    { n: 4, name: 'College of Agriculture and SIE', x: 224, y: 578, w: 54, h: 255 },
    { n: 5, name: 'Museo de Vicente', x: 78, y: 580, w: 135, h: 62 },
    { n: 8, name: 'University Library', x: 95, y: 466, w: 126, h: 50 },
    { n: 9, name: 'Electric Pump House', x: 212, y: 432, w: 38, h: 32 },
    { n: 10, name: 'Executive House', x: 130, y: 346, w: 100, h: 48 },
    { n: 12, name: 'Guest House', x: 165, y: 110, w: 55, h: 90 },
    { n: 13, name: 'HRM Kitchen', x: 222, y: 60, w: 55, h: 48 },
    { n: 14, name: 'College of Education Building', x: 280, y: 114, w: 178, h: 46 },
    // Not in the original reference sketch — placed in the one open gap left
    // between College of Education Building and Animation Lab / ROTC Office,
    // above the main evacuation zone. Move it if this isn't where it actually is.
    { n: 15, name: 'Parade Ground', x: 458, y: 60, w: 57, h: 115 },
    { n: 17, name: 'LG Sinco Computer Center Building', x: 556, y: 222, w: 145, h: 100 },
    { n: 18, name: 'Sofia Soller Sinco Hall', x: 505, y: 328, w: 198, h: 118 },
    { n: 19, name: 'College of Art & Sciences Building', x: 527, y: 472, w: 48, h: 142 },
    { n: 20, name: 'Art & Science Laboratories / Audio Visual Rooms', x: 577, y: 472, w: 248, h: 143 },
    { n: 21, name: 'College of Business Economics and Accountancy', x: 712, y: 300, w: 192, h: 55 },
    { n: 22, name: 'College of Nursing', x: 830, y: 362, w: 52, h: 254 },
    { n: 23, name: 'Administration Building', x: 782, y: 625, w: 100, h: 48 },
    { n: 24, name: 'Rizal Monument / Social Garden', x: 588, y: 648, w: 132, h: 92 },
    { n: 25, name: 'Registrar\'s Office', x: 702, y: 760, w: 130, h: 22 },
    { n: 26, name: 'Business and Finance Office', x: 702, y: 784, w: 130, h: 24 },
    { n: 27, name: 'Old College of Industrial Engineering and Technology', x: 480, y: 795, w: 210, h: 34 },
  ];

  // Irregular / angled outlines that don't fit a plain rectangle.
  const polyBuildings = [
    { n: 6, name: 'Bunk House', points: '42,650 110,650 85,715 42,710' },
    { n: 7, name: 'Service / Exit Gate', points: '78,560 145,521 208,521 208,548 90,572' },
    { n: 16, name: 'Animation Lab / ROTC Office', points: '515,150 700,150 700,218 590,218 515,180' },
  ];

  const circleBuildings = [
    { n: 11, name: 'Water Pump', cx: 173, cy: 289, r: 9 },
    { n: 28, name: 'Overhead Water Supply Tank', cx: 850, cy: 745, r: 7 },
    { n: 29, name: 'Flag Pole', cx: 542, cy: 720, r: 6 },
  ];

  function polyBounds(points) {
    const pts = points.split(' ').map(p => p.split(',').map(Number));
    const xs = pts.map(p => p[0]), ys = pts.map(p => p[1]);
    const minX = Math.min(...xs), minY = Math.min(...ys);
    return { x: minX, y: minY, w: Math.max(...xs) - minX, h: Math.max(...ys) - minY };
  }

  // Every building gets a uniform {name, x, y, w, h} bounding box regardless
  // of its actual shape, so status coloring, labels, badges, and the fire
  // extinguisher icons all work the same way for rects, polygons, and circles.
  const mapBuildings = [
    ...rectBuildings.map(b => ({ ...b, shape: 'rect' })),
    ...polyBuildings.map(b => ({ ...b, shape: 'poly', ...polyBounds(b.points) })),
    ...circleBuildings.map(b => ({ ...b, shape: 'circle', x: b.cx - b.r, y: b.cy - b.r, w: b.r * 2, h: b.r * 2 })),
  ];

  const flowPaths = [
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

  const campusBuildingsGroup = document.getElementById('buildings');
  const campusExtGroup = document.getElementById('extinguishers');
  const campusAirconGroup = document.getElementById('airconIcons');
  mapBuildings.forEach(b => {
    const ns = 'http://www.w3.org/2000/svg';
    let shape;
    if (b.shape === 'circle') {
      shape = document.createElementNS(ns, 'circle');
      shape.setAttribute('cx', b.cx);
      shape.setAttribute('cy', b.cy);
      shape.setAttribute('r', b.r);
    } else if (b.shape === 'poly') {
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
    shape.setAttribute('class', 'bldg campus-area');
    if (b.id) shape.setAttribute('id', b.id);
    shape.setAttribute('data-name', b.name);
    shape.setAttribute('aria-label', b.name);
    shape.setAttribute('tabindex', '0');
    shape.setAttribute('onclick', 'selectMapBuilding(this)');
    shape.setAttribute('fill', '#ffffff');
    const title = document.createElementNS(ns, 'title');
    title.textContent = b.name;
    shape.appendChild(title);
    shape.setAttribute('stroke', '#2a2a2a');
    shape.setAttribute('stroke-width', '1.4');
    shape.setAttribute('cursor', 'pointer');
    campusBuildingsGroup.appendChild(shape);

    // Building name label — sized down for smaller buildings so the text
    // (and its background box) stays within the building instead of
    // spilling into whichever building sits next to it.
    const labelGroup = document.createElementNS(ns, 'g');
    const fontSize = b.w > 90 ? 8 : b.w > 60 ? 7 : b.w > 35 ? 6 : 5.5;
    const maxChars = b.w > 90 ? 26 : b.w > 70 ? 20 : b.w > 45 ? 14 : b.w > 25 ? 10 : 7;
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
    const lineHeight = fontSize + 2;
    const boxWidth = Math.min(Math.max(b.w - 4, 16), 100);
    const boxHeight = Math.max(visibleLines.length * lineHeight + 4, fontSize + 6);
    const boxX = b.x + (b.w - boxWidth) / 2;
    const boxY = b.y + b.h / 2 - boxHeight / 2;

    const labelBg = document.createElementNS(ns, 'rect');
    labelBg.setAttribute('x', boxX);
    labelBg.setAttribute('y', boxY);
    labelBg.setAttribute('width', boxWidth);
    labelBg.setAttribute('height', boxHeight);
    labelBg.setAttribute('rx', 3);
    labelBg.setAttribute('fill', 'rgba(255,255,255,0.9)');
    labelBg.setAttribute('stroke', 'rgba(0,0,0,0.08)');
    labelGroup.appendChild(labelBg);

    const label = document.createElementNS(ns, 'text');
    label.setAttribute('class', 'campus-bldg-label');
    label.setAttribute('style', `font-size:${fontSize}px`);
    label.setAttribute('x', b.x + b.w / 2);
    label.setAttribute('pointer-events', 'none');
    const firstLineY = boxY + lineHeight - 1;
    visibleLines.forEach((line, idx) => {
      const tspan = document.createElementNS(ns, 'tspan');
      tspan.setAttribute('x', b.x + b.w / 2);
      tspan.setAttribute('y', firstLineY + idx * lineHeight);
      tspan.textContent = line;
      label.appendChild(tspan);
    });
    labelGroup.appendChild(label);
    campusBuildingsGroup.appendChild(labelGroup);

    // Marks exactly where a fire extinguisher is on the campus map — visible
    // at a glance without having to click into the building first, and
    // hoverable for a quick type/installed-year summary without opening the
    // full drill panel. Driven by the real fire_extinguishers rows (not the
    // hardcoded hasExt flag, which doesn't match the actual records for
    // every building).
    const buildingExtinguishers = feRegistry.filter(u => u.loc === b.name);
    if (buildingExtinguishers.length > 0) {
      const ext = document.createElementNS(ns, 'text');
      ext.setAttribute('class', 'ext-icon');
      ext.setAttribute('x', b.x + 6);
      ext.setAttribute('y', b.y + b.h - 6);
      // Use the actual element reference (not a string-built selector) so
      // building names with quotes/apostrophes (e.g. "Registrar's office")
      // can't break the click handler.
      ext.addEventListener('click', () => selectMapBuilding(shape));
      ext.textContent = '🧯';
      const extTitle = document.createElementNS(ns, 'title');
      extTitle.textContent = buildingExtinguishers
        .map(u => `${u.id}: ${u.type} — Installed ${u.year}`)
        .join('\n');
      ext.appendChild(extTitle);
      campusExtGroup.appendChild(ext);
    }

    // Same idea, for the Aircon Condition tab — marks which buildings have
    // a registered aircon unit, hoverable for unit name/condition.
    const buildingAircons = airconRegistry.filter(u => u.loc === b.name);
    if (buildingAircons.length > 0) {
      const ac = document.createElementNS(ns, 'text');
      ac.setAttribute('class', 'ext-icon');
      ac.setAttribute('x', b.x + 6);
      ac.setAttribute('y', b.y + b.h - 6);
      ac.addEventListener('click', () => selectMapBuilding(shape));
      ac.textContent = '❄️';
      const acTitle = document.createElementNS(ns, 'title');
      acTitle.textContent = buildingAircons
        .map(u => `${u.unit}: ${u.condition}`)
        .join('\n');
      ac.appendChild(acTitle);
      campusAirconGroup.appendChild(ac);
    }
  });

  // Recolors every building on the map for the active tab, re-adds the
  // status badges (which differ per tab), and refreshes the Critical Alerts
  // stat card — that card always reflects Fire Extinguisher status
  // specifically, regardless of which tab is open.
  const statusIconsByTab = {
    fe:     { warning: '⚠️', new: '🆕', expires: '⏳', normal: '⚪' },
    aircon: { warning: '❌', new: '✅', expires: '🧊', normal: '⚪' },
  };

  // The campus map picture (same one Janitorial Check uses), coloured from the same building statuses as before.
  function setCampusMap(show) {
    document.getElementById('mapSection').style.display = show ? '' : 'none';
    document.getElementById('mapToggleBtn').classList.toggle('active', show);
  }
  function toggleCampusMap() {
    setCampusMap(document.getElementById('mapSection').style.display === 'none');
  }

  function drawImageMap() {
    if (typeof renderMapImage !== 'function' || !document.getElementById('campusImgSVG')) return;
    const names = new Set(MAP_BUILDINGS.map(b => b.name));
    const state = {};
    mapBuildings.forEach(b => {
      if (!names.has(b.name)) return;
      const status = computeAreaStatus(b.name, activeSafetyTab);
      if (mapStatusFilter && status !== mapStatusFilter) return;
      if (status === 'warning') state[b.name] = { red: [], yellow: null, done: false };
      else if (status === 'expires') state[b.name] = { red: null, yellow: [], done: false };
      else if (status === 'new') state[b.name] = { red: null, yellow: null, done: true };
    });
    renderMapImage('campusImgSVG', {
      imageUrl: '<?= base_url('images/MAP.jpg') ?>',
      stateByName: state,
      hideFloorText: true,
      legend: activeSafetyTab === 'aircon' ? 'aircon' : undefined,
      onSelect: name => { if (mapBuildings.some(b => b.name === name)) zoomToBuilding(name); },
    });
  }

  function recolorMap() {
    drawImageMap();
    document.querySelectorAll('#campusSVG .status-icon-badge').forEach(b => b.remove());
    const ns = 'http://www.w3.org/2000/svg';
    const icons = statusIconsByTab[activeSafetyTab];

    document.querySelectorAll('#campusSVG .campus-area').forEach(shape => {
      const name = shape.getAttribute('data-name');
      shape.classList.remove('area-normal', 'area-warning', 'area-new', 'area-expires');
      const status = computeAreaStatus(name, activeSafetyTab);
      shape.classList.add(`area-${status}`);
    });

    mapBuildings.forEach(b => {
      const status = computeAreaStatus(b.name, activeSafetyTab);
      if (!icons[status]) return;
      const badge = document.createElementNS(ns, 'text');
      badge.setAttribute('class', `status-icon-badge status-icon-${status}`);
      badge.setAttribute('x', b.x + b.w - 3);
      badge.setAttribute('y', b.y + 13);
      badge.setAttribute('text-anchor', 'end');
      badge.setAttribute('pointer-events', 'none');
      badge.textContent = icons[status];
      campusBuildingsGroup.appendChild(badge);
    });

    const criticalAreas = mapBuildings.filter(b => computeAreaStatus(b.name, 'fe') === 'warning');
    document.getElementById('criticalAlertsValue').textContent = `${criticalAreas.length} active`;
  }

  recolorMap();

  const campusFlowsGroup = document.getElementById('flows');
  flowPaths.forEach(d => {
    const ns = 'http://www.w3.org/2000/svg';
    const p = document.createElementNS(ns, 'path');
    p.setAttribute('class', 'flow');
    p.setAttribute('d', d);
    p.setAttribute('fill', 'none');
    p.setAttribute('stroke', '#aaa');
    p.setAttribute('stroke-width', '1');
    p.setAttribute('stroke-dasharray', '3 3');
    campusFlowsGroup.appendChild(p);
  });

  function closeDrill() {
    document.getElementById('mapLayout').classList.remove('drilled');
    document.getElementById('drillPanel').style.display = 'none';
    document.querySelectorAll('.campus-area').forEach(g => g.classList.remove('area-selected'));
    document.getElementById('missingAlert').style.display = 'none';
    resetMapZoom();
  }

  // ── Dropdown-to-zoom: picking a building from the dropdown pans/zooms the
  // SVG to it and opens the same full-detail drill panel a click on the
  // shape would (zoomToBuilding() -> selectMapBuilding() below). ──
  const CAMPUS_VIEWBOX = '0 0 950 900';

  // Populate the dropdown once, alphabetically, from the same building data
  // the map shapes themselves use.
  (function populateMapBuildingSelect() {
    const select = document.getElementById('mapBuildingSelect');
    const sorted = [...mapBuildings].sort((a, b) => a.name.localeCompare(b.name));
    for (const b of sorted) {
      const opt = document.createElement('option');
      opt.value = b.name;
      opt.textContent = b.name;
      select.appendChild(opt);
    }
  })();

  function onMapBuildingSelect(name) {
    if (!name) {
      closeDrill();
      return;
    }
    zoomToBuilding(name);
  }

  function zoomToBuilding(name) {
    const b = mapBuildings.find(x => x.name === name);
    if (!b) return;

    const pad = 50;
    const vx = Math.max(0, b.x - pad);
    const vy = Math.max(0, b.y - pad);
    const vw = b.w + pad * 2;
    const vh = b.h + pad * 2;
    document.getElementById('campusSVG').setAttribute('viewBox', `${vx} ${vy} ${vw} ${vh}`);
    document.getElementById('mapContainer').classList.add('map-zoomed');
    setCampusMap(true);
    if (typeof zoomMapTo === 'function') zoomMapTo('campusImgSVG', name);

    const shape = Array.from(document.querySelectorAll('#campusSVG .campus-area'))
      .find(el => el.getAttribute('data-name') === name);
    if (shape) selectMapBuilding(shape);
  }

  function resetMapZoom() {
    document.getElementById('campusSVG').setAttribute('viewBox', CAMPUS_VIEWBOX);
    if (typeof zoomMapTo === 'function') zoomMapTo('campusImgSVG', '');
    document.getElementById('mapContainer').classList.remove('map-zoomed');
    document.getElementById('mapBuildingSelect').value = '';
  }


  // Keylogs and Guard dashboard scripts removed; functionality moved to dedicated pages
  // Report generation removed; reporting now lives in Records, Archiving & Reports

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.map-legend-toggle-wrap')) {
      document.getElementById('mapLegendPopup').classList.remove('visible');
      document.getElementById('mapLegendBtn').classList.remove('active');
    }
  });

  function toggleMapLegend() {
    document.getElementById('mapLegendPopup').classList.toggle('visible');
    document.getElementById('mapLegendBtn').classList.toggle('active');
  }

  function showToast(msg, isError = false) { uiToast(msg, isError); }
</script>
<?= $this->endSection() ?>