<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$toolList = $tools ?? [];
$personnelList = $personnel ?? [];
$title = $title ?? 'Tools Equipment Management';
$showCategoryTabs = in_array($title, ['Power Tools', 'Consumable', 'Sports Equipment'], true);
$isConsumablePage = ($title === 'Consumable');
helper('facilities');
?>

<div class="page-header">
  <div>
    <h1><?= esc(tool_cat_label($title)) ?></h1>
    <p class="page-subtitle"><?= $showCategoryTabs ? 'Tools and equipment in the ' . esc(tool_cat_label($title)) . ' category.' : 'Manage all university operational assets, tools, equipment, and assigned resources.' ?></p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <button type="button" class="btn-add" style="background:#fff;color:#7b0f1a;border:1px solid #7b0f1a;" onclick="openToolQrModal()"><i class="bi bi-qr-code"></i> Print QR Codes</button>
    <button class="btn-add" onclick="document.getElementById('addModal').style.display='flex'">+ Add New Tool</button>
  </div>
</div>

<?php if (!$showCategoryTabs): ?>
<div class="stat-cards" id="toolsStatCards">
  <div class="stat-card stat-card-clickable" data-card="total" onclick="filterToolsByStat('')" role="button" tabindex="0">
    <span class="stat-icon tone-maroon"><i class="bi bi-tools"></i></span>
    <h3>Total Equipment</h3>
    <div class="value" id="statTotalTools"><?= esc((string) ((int) ($total_tools ?? 0))) ?></div>
  </div>
  <div class="stat-card stat-card-clickable" data-card="available" onclick="filterToolsByStat('available')" role="button" tabindex="0">
    <span class="stat-icon tone-green"><i class="bi bi-check-circle-fill"></i></span>
    <h3>Available Tools</h3>
    <div class="value" id="statAvailableTools"><?= esc((string) ((int) ($available_tools ?? 0))) ?></div>
  </div>
  <div class="stat-card stat-card-clickable" data-card="borrowed" onclick="filterToolsByStat('borrowed')" role="button" tabindex="0">
    <span class="stat-icon tone-neutral"><i class="bi bi-hand-index-thumb-fill"></i></span>
    <h3>Borrowed Equipment</h3>
    <div class="value" id="statBorrowedTools"><?= esc((string) ((int) ($borrowed_tools ?? 0))) ?></div>
  </div>
  <div class="stat-card stat-card-clickable" data-card="maintenance" onclick="filterToolsByStat('maintenance')" role="button" tabindex="0">
    <span class="stat-icon tone-gold"><i class="bi bi-wrench-adjustable"></i></span>
    <h3>Needs Maintenance</h3>
    <div class="value" id="statMaintenanceTools"><?= esc((string) ((int) ($maintenance_tools ?? 0))) ?></div>
  </div>
  <div class="stat-card stat-card-clickable" data-card="disposal" onclick="filterToolsByStat('disposal')" role="button" tabindex="0">
    <span class="stat-icon tone-red"><i class="bi bi-trash3-fill"></i></span>
    <h3>Disposal</h3>
    <div class="value" id="statDisposalTools"><?= esc((string) ((int) ($disposal_tools ?? 0))) ?></div>
  </div>
  <div class="stat-card stat-card-clickable" data-card="consumable" onclick="filterToolsByStat('consumable')" role="button" tabindex="0">
    <span class="stat-icon tone-blue"><i class="bi bi-box2"></i></span>
    <h3>Supplies &amp; Materials</h3>
    <div class="value" id="statConsumableTools"><?= esc((string) ((int) ($consumable_tools ?? 0))) ?></div>
  </div>
</div>
<?php endif; ?>

<div class="table-card">
  <div class="table-toolbar">
    <div class="toolbar-left">
      <?= view('Tools/_section_menu', ['title' => $title ?? null]) ?>
      <div class="toolbar-search">
        <input type="text" id="toolsSearch" class="search-box" placeholder="Search tools…" title="Search by tool name, code, category, or location" oninput="filterToolsTable()">
        <i class="bi bi-search search-icon"></i>
      </div>
    </div>
    <div class="toolbar-right">
      <div class="filter-menu-wrapper">
        <button type="button" class="filter-btn" onclick="toggleToolsFilterMenu()" aria-label="Open filters">
          <i class="bi bi-funnel"></i>
        </button>
        <div class="filter-popup" id="toolsFilterPopup">
          <div class="filter-popup-title">Filter</div>
          <div class="filter-row">
            <label for="toolsCategory">Category</label>
            <select id="toolsCategory" onchange="filterToolsTable()">
              <option value="">All Categories</option>
              <option value="Power Tools">Power Tools</option>
              <option value="Consumable">Supplies &amp; Materials</option>
              <option value="Sports Equipment">Sports Equipment</option>
              <option value="IT Equipment">IT Equipment</option>
              <option value="Media Studio">Media Studio</option>
              <option value="Janitorial">Janitorial</option>
              <option value="Tools">Tools</option>
            </select>
          </div>
          <div class="filter-row">
            <label for="toolsAvailability">Availability</label>
            <select id="toolsAvailability" onchange="filterToolsTable()">
              <option value="">All Availability</option>
              <option value="Available">Available</option>
              <option value="Borrowed">Borrowed</option>
              <option value="Consumed">Consumed</option>
              <option value="Maintenance">Maintenance</option>
              <option value="Disposal">Disposal</option>
            </select>
          </div>
          <div class="filter-row">
            <label for="toolsCondition">Management Condition</label>
            <select id="toolsCondition" onchange="filterToolsTable()">
              <option value="">All Conditions</option>
              <option value="Excellent">Excellent</option>
              <option value="Good">Good</option>
              <option value="Fair">Fair</option>
              <option value="Poor">Poor</option>
              <?= \App\Models\ModuleStatusModel::options('condition') ?>
            </select>
          </div>
          <div class="filter-row">
            <label id="toolsSortLabel">Sort By</label>
            <div class="dd-select" id="toolsSortDD" data-onchange="applyToolsSort">
              <button type="button" class="dd-select-trigger" onclick="toggleDDSelect('toolsSortDD')" aria-haspopup="listbox" aria-expanded="false">
                <span class="dd-select-value">Default</span>
                <i class="bi bi-chevron-down"></i>
              </button>
              <div class="dd-select-menu" role="listbox">
                <div class="dd-select-option selected" data-value="" role="option">Default</div>
                <div class="dd-select-option" data-value="0-asc" role="option">Tool Name (A&ndash;Z)</div>
                <div class="dd-select-option" data-value="0-desc" role="option">Tool Name (Z&ndash;A)</div>
                <div class="dd-select-option" data-value="2-asc" role="option">Category (A&ndash;Z)</div>
                <div class="dd-select-option" data-value="2-desc" role="option">Category (Z&ndash;A)</div>
                <div class="dd-select-option" data-value="5-asc" role="option">Condition (A&ndash;Z)</div>
                <div class="dd-select-option" data-value="5-desc" role="option">Condition (Z&ndash;A)</div>
                <div class="dd-select-option" data-value="<?= $isConsumablePage ? 10 : 9 ?>-asc" role="option">Status (A&ndash;Z)</div>
                <div class="dd-select-option" data-value="<?= $isConsumablePage ? 10 : 9 ?>-desc" role="option">Status (Z&ndash;A)</div>
                <?php if ($isConsumablePage): ?>
                  <div class="dd-select-option" data-value="7-asc" role="option">Stock (Low&ndash;High)</div>
                  <div class="dd-select-option" data-value="7-desc" role="option">Stock (High&ndash;Low)</div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tools-table-scroll">
  <table id="toolsTable" class="data-table">
  <thead>
    <tr>
      <th>Tools</th>
      <th>Code</th>
      <th>Category</th>
      <th>Location</th>
      <th>Custodian</th>
      <th>Condition</th>
      <th>Borrower</th>
      <th>Date Borrowed</th>
      <th>Date Returned</th>
      <?php if ($isConsumablePage): ?><th>Stock</th><?php endif; ?>
      <th>Status</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody id="toolsTableBody">
    <?= $this->include('Tools/_rows') ?>
  </tbody>
</table>
  </div>
</div>

<?php if ($isConsumablePage): ?>
<div class="table-card" style="margin-top:20px;">
  <div class="table-toolbar"><div class="toolbar-left"><h3 style="margin:0;"><i class="bi bi-clock-history"></i> Refill Log</h3></div></div>
  <div class="tools-table-scroll">
  <table class="data-table">
    <thead>
      <tr><th>Item</th><th>Quantity Added</th><th>Date &amp; Time</th><th>Performed By</th></tr>
    </thead>
    <tbody id="toolsRefillLogBody"></tbody>
  </table>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($toolList)): ?>
  <?php foreach ($toolList as $t): ?>
    <div class="modal" id="editModal<?= $t['id'] ?>">
      <div class="modal-box modal-box-wide">
        <h3>Edit Tool</h3>
        <form action="<?= base_url('tools/edit/'.$t['id']) ?>" method="post">
          <?= csrf_field() ?>
          <div class="form-grid2">
            <div class="fg">
              <label>Tool Name <span class="required-mark">*</span></label>
              <input type="text" name="asset_name" value="<?= esc($t['asset_name']) ?>" required>
            </div>
            <div class="fg">
              <label>Tool Code</label>
              <input type="text" name="asset_code" value="<?= esc($t['asset_code']) ?>">
            </div>
            <div class="fg">
              <label>Category</label>
              <select name="category">
                <option value="">— Select Category —</option>
                <?php foreach (['Power Tools', 'Consumable', 'Sports Equipment', 'IT Equipment', 'Media Studio', 'Janitorial', 'Tools'] as $cat): ?>
                  <option value="<?= esc($cat) ?>" <?= $t['category'] === $cat ? 'selected' : '' ?>><?= esc(tool_cat_label($cat)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if ($t['category'] === 'Consumable'): ?>
              <div class="fg">
                <label>Unit / Type of Stock</label>
                <?php $curUnit = (string) ($t['unit'] ?? 'pcs'); $unitOpts = ['pcs'=>'Pieces (pcs)','liter'=>'Liter','gallon'=>'Gallon','bottle'=>'Bottle','box'=>'Box','pack'=>'Pack','roll'=>'Roll','set'=>'Set','pair'=>'Pair','can'=>'Can','kg'=>'Kilogram (kg)','ream'=>'Ream','cartridge'=>'Cartridge']; ?>
                <select name="unit">
                  <?php if (!isset($unitOpts[$curUnit])): ?><option value="<?= esc($curUnit) ?>" selected><?= esc($curUnit) ?></option><?php endif; ?>
                  <?php foreach ($unitOpts as $uv => $ul): ?><option value="<?= $uv ?>" <?= $curUnit === $uv ? 'selected' : '' ?>><?= $ul ?></option><?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>
            <div class="fg">
              <label>Location</label>
              <select name="location">
                <option value="">— Select a Building —</option>
                <?php $curLoc = (string) ($t['location'] ?? ''); $bldList = \App\Models\FireExtinguisherModel::BUILDINGS; ?>
                <?php if ($curLoc !== '' && !in_array($curLoc, $bldList, true)): ?>
                  <option value="<?= esc($curLoc) ?>" selected><?= esc($curLoc) ?></option>
                <?php endif; ?>
                <?php foreach ($bldList as $bld): ?>
                  <option value="<?= esc($bld) ?>" <?= $curLoc === $bld ? 'selected' : '' ?>><?= esc($bld) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="fg">
              <label>Custodian</label>
              <select name="custodian">
                <option value="">— Unassigned —</option>
                <?php foreach ($personnelList as $person): ?>
                  <option value="<?= esc($person['full_name']) ?>" <?= ($t['custodian'] ?? '') === $person['full_name'] ? 'selected' : '' ?>><?= esc($person['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="fg">
              <label>Condition</label>
              <select name="condition_status">
                <?php foreach (array_merge(['Excellent', 'Good', 'Fair', 'Poor'], array_keys(\App\Models\ModuleStatusModel::added('condition'))) as $cond): ?>
                  <option value="<?= esc($cond) ?>" <?= $t['condition_status'] === $cond ? 'selected' : '' ?>><?= esc($cond) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-actions">
            <button type="button" onclick="document.getElementById('editModal<?= $t['id'] ?>').style.display='none'">Cancel</button>
            <button type="submit" class="btn-maroon">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<!-- TOOL DETAIL MODAL — view-only popup showing usage count and full
     borrow history, same layout pattern as Vehicle Management's detail
     popup (maroon header, .detail-grid / .detail-row, .history-table). -->
<div class="modal" id="toolDetailModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="tdTitle">Tool Detail</h3>
      <div class="modal-header-actions">
        <button type="button" class="modal-close-btn" onclick="closeToolDetail()" aria-label="Close"><i class="bi bi-x-lg"></i></button>
      </div>
    </div>
    <div class="modal-body" id="tdBody"></div>
  </div>
</div>

<script>
window.FU_SELF_REFRESH = true; // this page refreshes its own data (layout live-refresh skips it)

let toolDetails = <?= $tool_details_json ?? '{}' ?>;
const currentToolsCategory = <?= json_encode($isConsumablePage ? 'Consumable' : ($showCategoryTabs ? $title : '')) ?>;

function esc(s) {
  const d = document.createElement('div');
  d.textContent = String(s ?? '');
  return d.innerHTML;
}

function openToolDetail(id) {
  const t = toolDetails[id];
  if (!t) return;

  document.getElementById('tdTitle').textContent = t.name;

  const historyRows = t.history.length
    ? t.history.map(h => {
        const qtyCell = h.returnedQuantity != null && h.returnedQuantity !== h.quantity
          ? `${esc(h.quantity)} ${esc(h.unit)} (${esc(h.returnedQuantity)} returned)`
          : `${esc(h.quantity)} ${esc(h.unit)}`;
        return `<tr><td>${esc(h.borrowed)}</td><td>${esc(h.borrower)}</td><td>${esc(h.department)}</td><td>${esc(h.due)}</td><td>${esc(h.returned)}</td><td>${qtyCell}</td><td>${esc(h.status)}</td></tr>`;
      }).join('')
    : `<tr><td colspan="7">No borrow history recorded yet.</td></tr>`;

  document.getElementById('tdBody').innerHTML = `
    <div class="detail-section">
      <div class="detail-section-title">Tool Details</div>
      <div class="detail-grid">
        <div class="detail-row"><span>Code</span><strong>${esc(t.code)}</strong></div>
        <div class="detail-row"><span>Category</span><strong>${esc(t.category)}</strong></div>
        <div class="detail-row"><span>Location</span><strong>${esc(t.location)}</strong></div>
        <div class="detail-row"><span>Custodian</span><strong>${esc(t.custodian)}</strong></div>
        <div class="detail-row"><span>Condition</span><strong>${esc(t.condition)}</strong></div>
        <div class="detail-row"><span>Availability</span><strong>${esc(t.availability)}</strong></div>
        ${t.unitType ? `<div class="detail-row"><span>Type of Stock</span><strong>${esc(t.unitType)}</strong></div>
        <div class="detail-row"><span>Stock Left</span><strong>${esc(t.stockQty)} ${esc(t.unitType)}</strong></div>` : ''}
      </div>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Usage</div>
      <div class="detail-grid">
        <div class="detail-row"><span>Times Borrowed</span><strong>${esc(t.timesBorrowed)}</strong></div>
      </div>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Borrow History</div>
      <div class="history-table-wrap">
        <table class="history-table">
          <thead><tr><th>Date Borrowed</th><th>Borrower</th><th>Department</th><th>Due Back</th><th>Date Returned</th><th>Quantity</th><th>Status</th></tr></thead>
          <tbody>${historyRows}</tbody>
        </table>
      </div>
    </div>`;

  document.getElementById('toolDetailModal').style.display = 'flex';
  document.body.style.overflow = 'hidden';
}

function closeToolDetail() {
  document.getElementById('toolDetailModal').style.display = 'none';
  document.body.style.overflow = '';
}

let toolsRefillLogEntries = <?= $refill_log_json ?? '[]' ?>;

function renderToolsRefillLog() {
  const body = document.getElementById('toolsRefillLogBody');
  if (!body) return;

  if (!toolsRefillLogEntries.length) {
    body.innerHTML = `<tr><td colspan="4">No refills recorded yet.</td></tr>`;
    return;
  }

  body.innerHTML = toolsRefillLogEntries.map(entry => {
    const dt = new Date(entry.at.replace(' ', 'T'));
    const dateStr = isNaN(dt) ? entry.at : dt.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
    return `<tr>
      <td><strong>${entry.item}</strong></td>
      <td>+${entry.qty} ${entry.unit || 'pcs'}</td>
      <td>${dateStr}</td>
      <td>${entry.by}</td>
    </tr>`;
  }).join('');
}
renderToolsRefillLog();

let toolsCard = ''; // the summary card clicked, if any

function filterToolsTable() {
  const search = document.getElementById('toolsSearch').value.toLowerCase();
  const category = document.getElementById('toolsCategory').value.toLowerCase();
  const availability = document.getElementById('toolsAvailability').value.toLowerCase();
  const condition = document.getElementById('toolsCondition').value.toLowerCase();
  const cell = (row, i) => (row.children[i]?.textContent ?? '').trim().toLowerCase();
  // The Category column shows the display name ("Supplies & Materials"), the filter value is the stored one.
  const picker = document.getElementById('toolsCategory');
  const categoryLabel = category ? picker.options[picker.selectedIndex].text.trim().toLowerCase() : '';
  const isSupply = row => ['consumable', 'supplies & materials'].includes(cell(row, 2));
  const status = row => cell(row, row.children.length - 2); // Status sits just before Actions
  const is = value => row => status(row) === value;

  fuStatCards({
    rows: Array.from(document.querySelectorAll('#toolsTable tbody tr')).filter(r => r.children.length > 1),
    inScope: row => row.textContent.toLowerCase().includes(search)
      && (!category || cell(row, 2) === category || cell(row, 2) === categoryLabel)
      && (!availability || status(row) === availability)
      && (!condition || cell(row, 5) === condition),
    tests: { total: null, available: is('available'), borrowed: is('borrowed'), maintenance: is('maintenance'), disposal: is('disposal'), consumable: isSupply },
    selected: toolsCard,
    show: (row, visible) => { row.style.display = visible ? '' : 'none'; },
  });
}

// "Sort By" lives in the filter popup (#toolsSort) rather than clickable
// column headers. Sorts the actual DOM row order (not just what's
// visible), so it stays correct together with filterToolsTable()'s
// show/hide. toolsOriginalOrder is captured once so picking "Default"
// can restore it without a page reload.
let toolsOriginalOrder = null;

function applyToolsSort(value) {
  const tbody = document.querySelector('#toolsTable tbody');
  if (!tbody) return;

  if (!toolsOriginalOrder) {
    toolsOriginalOrder = Array.from(tbody.querySelectorAll('tr'));
  }

  // Called with no argument by refreshTools() to re-apply whatever sort is
  // currently active — read it back from the dropdown's own selected state.
  if (value === undefined) {
    value = document.querySelector('#toolsSortDD .dd-select-option.selected')?.dataset.value ?? '';
  }
  if (!value) {
    toolsOriginalOrder.forEach(row => tbody.appendChild(row));
    return;
  }

  const [colIndexStr, direction] = value.split('-');
  const colIndex = parseInt(colIndexStr, 10);
  const ascending = direction === 'asc';

  const rows = Array.from(tbody.querySelectorAll('tr')).filter(r => r.children.length > 1);
  rows.sort((a, b) => {
    const aText = a.children[colIndex]?.innerText.trim() ?? '';
    const bText = b.children[colIndex]?.innerText.trim() ?? '';
    const aNum = parseFloat(aText);
    const bNum = parseFloat(bText);
    const bothNumeric = !isNaN(aNum) && !isNaN(bNum) && aText !== '' && bText !== '';
    const cmp = bothNumeric ? (aNum - bNum) : aText.localeCompare(bText, undefined, { sensitivity: 'base' });
    return ascending ? cmp : -cmp;
  });

  rows.forEach(row => tbody.appendChild(row));
}

// Clicking a summary card narrows the table to that card; the search box and filters stay applied.
function filterToolsByStat(kind) {
  toolsCard = fuPickCard(toolsCard, kind || 'total', 'total');
  filterToolsTable();
}

document.querySelectorAll('.stat-card-clickable').forEach(card => {
  card.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      card.click();
    }
  });
});

function toggleToolsFilterMenu() {
  const popup = document.getElementById('toolsFilterPopup');
  if (!popup) return;
  popup.classList.toggle('visible');
}

// Consumables don't get archived when they run low — they get refilled.
let refillToolId = null;

let refillToolUnit = 'pcs';

function refillToolStock(id, name, unit) {
  refillToolId = id;
  refillToolUnit = unit || 'pcs';
  document.getElementById('refillItemName').textContent = name;
  document.getElementById('refillUnitLabel').textContent = refillToolUnit;
  document.getElementById('refillQtyInput').value = 1;
  document.getElementById('refillModal').style.display = 'flex';
}

function stepRefillQty(delta) {
  const input = document.getElementById('refillQtyInput');
  const next = (parseInt(input.value, 10) || 0) + delta;
  input.value = Math.max(1, next);
}

function confirmRefill() {
  const qty = document.getElementById('refillQtyInput').value;
  if (!qty || isNaN(qty) || Number(qty) <= 0 || refillToolId === null) return;

  const fd = new FormData();
  fd.append('quantity', qty);
  fetch(`<?= base_url('tools/refillStock/') ?>${refillToolId}`, { method: 'POST', headers: csrfHeaders(), body: fd })
    .then(() => window.location.reload());
}

document.addEventListener('click', e => {
  if (!e.target.closest('.filter-menu-wrapper')) {
    document.getElementById('toolsFilterPopup')?.classList.remove('visible');
  }
});

// Arriving from the Dashboard's stat boxes (e.g. tools?filter=borrowed).
const toolsUrlFilter = new URLSearchParams(window.location.search).get('filter');
if (toolsUrlFilter) filterToolsByStat(toolsUrlFilter);

// Polls the same data index()/categoryView() render with, as JSON with the
// table rows pre-rendered as HTML (ToolsController::refreshData() — see
// Tools/_rows.php). Skipped entirely while any modal is open (Add/Edit/
// Refill/View Details), so an in-progress form never gets swapped out
// from under the user.
let toolsRefreshing = false;
let lastToolsRowsHtml = null; // rows are only redrawn when they really changed, so tick boxes don't flicker
async function refreshTools() {
  if (document.querySelector('.ra-menu.open')) return; // an actions menu is open: don't redraw the row under it
  if (document.hidden || toolsRefreshing) return; // don't poll in the background or overlap requests
  if (Array.from(document.querySelectorAll('.modal')).some(m => m.style.display === 'flex')) return;
  if (document.querySelector('#toolsTableBody .bulk-check:checked') || document.querySelector('table.bulk-mode')) return; // rows are ticked: don't redraw the table under the user

  toolsRefreshing = true;
  try {
    const params = currentToolsCategory ? `?category=${encodeURIComponent(currentToolsCategory)}` : '';
    const res = await fetch(`<?= base_url('tools/refresh') ?>${params}`, { headers: csrfHeaders() });
    if (!res.ok) return;
    const data = await res.json();

    const toolsRowsChanged = data.rows_html !== lastToolsRowsHtml;
    if (toolsRowsChanged) {
      lastToolsRowsHtml = data.rows_html;
      document.getElementById('toolsTableBody').innerHTML = data.rows_html;
      toolsOriginalOrder = null; // old cached order now points at detached nodes
    }
    toolDetails = data.tool_details_json ? JSON.parse(data.tool_details_json) : toolDetails;

    if (data.refill_log_json) {
      toolsRefillLogEntries = JSON.parse(data.refill_log_json);
      renderToolsRefillLog();
    }

    // Re-apply whatever search/category/availability/condition filter and
    // sort the user currently has set — fresh rows would otherwise show
    // unfiltered.
    filterToolsTable(); // also recounts the summary cards
    if (toolsRowsChanged) applyToolsSort();
  } catch (e) {
    // Silent — a missed refresh just tries again next interval.
  } finally {
    toolsRefreshing = false;
  }
}
setInterval(refreshTools, 2000);
</script>

<div id="toolQrModal" class="modal">
  <div class="modal-box" style="max-width:420px;">
    <h3>Print QR Codes</h3>
    <div class="fg" style="margin-bottom:12px;"><label>Bond paper</label>
      <select id="toolQrPaper">
        <option value="letter">Short bond — 8.5 × 11 in</option>
        <option value="a4">A4 — 210 × 297 mm</option>
        <option value="long">Long bond — 8.5 × 13 in</option>
      </select>
    </div>
    <div class="fg" style="margin-bottom:12px;"><label>QR codes on one sheet</label>
      <select id="toolQrPer" onchange="updateToolQrInfo()">
        <option value="6">6 (large)</option><option value="8">8</option><option value="12" selected>12</option><option value="15">15</option>
        <option value="20">20</option><option value="24">24</option><option value="30">30</option><option value="35">35</option><option value="48">48 (small)</option>
      </select>
    </div>
    <p id="toolQrInfo" class="text-muted" style="font-size:13px;margin:0 0 14px;"></p>
    <div style="display:flex;gap:8px;justify-content:flex-end;">
      <button type="button" class="btn-cancel" onclick="document.getElementById('toolQrModal').style.display='none'">Cancel</button>
      <button type="button" class="btn-submit" onclick="makeToolQrPdf()"><i class="bi bi-file-earmark-pdf"></i> Create PDF</button>
    </div>
    <p class="text-muted" style="font-size:12px;margin:12px 0 0;">Each QR code holds the item's asset code — the same code the mobile app reads when borrowing or returning. The PDF opens in a new tab so you can check, save and print it, then stick each code on its item.</p>
  </div>
</div>

<script src="<?= base_url('Assets/js/qrcode.min.js') ?>"></script>
<script>
const toolQrItems = <?= json_encode(array_values(array_map(fn($t) => ['code' => $t['asset_code'], 'name' => $t['asset_name']], array_filter($toolList, fn($t) => !empty($t['asset_code']))))) ?>;
function toolQrDataUrl(text, size) {
  const holder = document.createElement('div');
  new QRCode(holder, { text, width: size, height: size, correctLevel: QRCode.CorrectLevel.M });
  const canvas = holder.querySelector('canvas');
  return canvas ? canvas.toDataURL('image/png') : holder.querySelector('img').src;
}
function updateToolQrInfo() {
  const per = Number(document.getElementById('toolQrPer').value);
  const n = toolQrItems.length;
  const pages = Math.max(1, Math.ceil(n / per));
  document.getElementById('toolQrInfo').textContent = n
    ? n + ' item' + (n === 1 ? '' : 's') + (currentToolsCategory ? ' in this category' : '') + ' → ' + pages + ' sheet' + (pages === 1 ? '' : 's') + ' at ' + per + ' per sheet.'
    : 'No items with an asset code on this page.';
}
function openToolQrModal() { updateToolQrInfo(); document.getElementById('toolQrModal').style.display = 'flex'; }
// Builds the PDF on the server (university header + N QR codes to a sheet) and opens it in a new tab.
function makeToolQrPdf() {
  if (!toolQrItems.length) return;
  const images = {};
  toolQrItems.forEach(t => { images[t.code] = toolQrDataUrl(t.code, 300); });
  const form = document.createElement('form');
  form.method = 'post';
  form.action = '<?= base_url('tools/qr-pdf') ?>';
  form.target = '_blank';
  const add = (name, value) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = name; i.value = value; form.appendChild(i); };
  add('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
  add('paper', document.getElementById('toolQrPaper').value);
  add('per', document.getElementById('toolQrPer').value);
  add('category', currentToolsCategory || '');
  add('back', '<?= esc(current_url(), 'js') ?>');
  add('images', JSON.stringify(images));
  document.body.appendChild(form);
  form.submit();
  form.remove();
  document.getElementById('toolQrModal').style.display = 'none';
}
</script>

<datalist id="toolUnitOptions">
  <option value="pcs">
  <option value="rolls">
  <option value="bottles">
  <option value="box">
  <option value="liter">
  <option value="pack">
</datalist>

<!-- ADD MODAL -->
<div class="modal" id="addModal">
  <div class="modal-box modal-box-wide">
    <h3>Add New Tool</h3>
    <form action="<?= base_url('tools/add') ?>" method="post">
      <?= csrf_field() ?>
      <p class="required-note">Fields marked <span class="required-mark">*</span> are required.</p>
      <div class="form-grid2">
        <div class="fg">
          <label>Tool Name <span class="required-mark">*</span></label>
          <input type="text" name="asset_name" placeholder="e.g. Cordless drill" required>
        </div>
        <div class="fg">
          <label>Tool Code</label>
          <input type="text" name="asset_code" placeholder="e.g. TL-0042">
        </div>
        <div class="fg">
          <label>Category</label>
          <select name="category" onchange="document.getElementById('addUnitField').style.display = this.value === 'Consumable' ? 'flex' : 'none'">
            <option value="">— Select Category —</option>
            <option value="Power Tools">Power Tools</option>
            <option value="Consumable">Supplies &amp; Materials</option>
            <option value="Sports Equipment">Sports Equipment</option>
            <option value="IT Equipment">IT Equipment</option>
            <option value="Media Studio">Media Studio</option>
            <option value="Janitorial">Janitorial</option>
            <option value="Tools">Tools</option>
          </select>
        </div>
        <div class="fg" id="addUnitField" style="display:none">
          <label>Unit / Type of Stock</label>
          <select name="unit">
            <?php foreach (['pcs'=>'Pieces (pcs)','liter'=>'Liter','gallon'=>'Gallon','bottle'=>'Bottle','box'=>'Box','pack'=>'Pack','roll'=>'Roll','set'=>'Set','pair'=>'Pair','can'=>'Can','kg'=>'Kilogram (kg)','ream'=>'Ream','cartridge'=>'Cartridge'] as $uv => $ul): ?><option value="<?= $uv ?>"><?= $ul ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="fg">
          <label>Location</label>
          <select name="location">
            <option value="">— Select a Building —</option>
            <?php foreach (\App\Models\FireExtinguisherModel::BUILDINGS as $bld): ?>
              <option value="<?= esc($bld) ?>"><?= esc($bld) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="fg">
          <label>Custodian</label>
          <select name="custodian">
            <option value="">— Unassigned —</option>
            <?php foreach ($personnelList as $person): ?>
              <option value="<?= esc($person['full_name']) ?>"><?= esc($person['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="fg">
          <label>Condition</label>
          <select name="condition_status">
            <option>Excellent</option>
            <option>Good</option>
            <option>Fair</option>
            <option>Poor</option>
            <?= \App\Models\ModuleStatusModel::options('condition') ?>
          </select>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addModal').style.display='none'">Cancel</button>
        <button type="submit" class="btn-maroon">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- REFILL MODAL -->
<div class="modal" id="refillModal">
  <div class="modal-box">
    <div class="refill-header">
      <h3>Restock</h3>
    </div>
    <p class="refill-subtitle">Refill "<span id="refillItemName"></span>"</p>
    <div class="refill-stepper">
      <button type="button" onclick="stepRefillQty(-1)" aria-label="Decrease quantity">&minus;</button>
      <input type="number" id="refillQtyInput" value="1" min="1">
      <button type="button" onclick="stepRefillQty(1)" aria-label="Increase quantity">+</button>
      <span id="refillUnitLabel"></span>
    </div>
    <div class="modal-actions">
      <button type="button" onclick="document.getElementById('refillModal').style.display='none'">Cancel</button>
      <button type="button" class="btn-approve" onclick="confirmRefill()">Confirm Refill</button>
    </div>
  </div>
</div>

<?= $this->endSection() ?>