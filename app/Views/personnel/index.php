<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$title = $title ?? 'Personnel Management';
$departments = $departments ?? [];
$personnel = $personnel ?? [];
$positionOptions = ['Guard', 'Driver', 'Janitor', 'Maintenance', 'Carpenter', 'Construction Worker', 'Security', 'Office Staff', 'Administrator'];
if (!empty($personnel)) {
  foreach ($personnel as $person) {
    if (!empty($person['position'])) {
      $positionOptions[] = $person['position'];
    }
  }
}
$positionOptions = array_values(array_unique(array_filter($positionOptions)));
$jobOrders = $jobOrders ?? [];
$groups = $groups ?? [];
$presetGroup = $presetGroup ?? '';
$presetType = $presetType ?? '';
$positionFilter = [];
foreach ($personnel as $person) {
  if (!empty($person['position'])) $positionFilter[] = trim((string) $person['position']);
}
$positionFilter = array_values(array_unique($positionFilter));
natcasesort($positionFilter);
$taskLabel = 'Description';
$taskEmpty = 'No description';
?>

<div class="page-header">
  <div>
    <h1><?= esc($title) ?><?= !empty($tradeLabel) ? ' · ' . esc($tradeLabel) : '' ?></h1>
    <p class="page-subtitle">Manage university personnel, assignments, and operational responsibilities.</p>
  </div>
</div>

<?php
$personnelStatCards = [
  ['tone' => 'tone-maroon',  'icon' => 'bi-people-fill',      'label' => 'Total Personnel', 'value' => (int) ($total_personnel_count ?? 0), 'key' => 'total'],
  ['tone' => 'tone-neutral', 'icon' => 'bi-file-earmark-text','label' => 'Job Order',       'value' => (int) ($job_order_count ?? 0),       'key' => 'joborder'],
  ['tone' => 'tone-green',   'icon' => 'bi-check-circle-fill','label' => 'Active',          'value' => (int) ($active_count ?? 0),          'key' => 'Active'],
  ['tone' => 'tone-gold',    'icon' => 'bi-dash-circle-fill', 'label' => 'Inactive',        'value' => (int) ($inactive_count ?? 0),        'key' => 'Inactive'],
];
?>
<!-- Four cards; the numbers follow the search and filters below, and clicking one narrows the list to it. -->
<div class="stat-cards" id="personnelStatCards">
  <?php foreach ($personnelStatCards as $card): ?>
    <div class="stat-card stat-card-clickable" data-card="<?= esc($card['key'], 'attr') ?>" onclick="filterPersonnelByStat('<?= esc($card['key'], 'attr') ?>')" role="button" tabindex="0">
      <span class="stat-icon <?= esc($card['tone'], 'attr') ?>"><i class="bi <?= esc($card['icon'], 'attr') ?>"></i></span>
      <h3><?= esc($card['label']) ?></h3>
      <div class="value"><?= esc((string) $card['value']) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="table-card">
  <div class="table-toolbar">
  <div class="toolbar-left">
    <?php
      // Section icon, as on the other pages. Each choice opens this same list with that group already filtered.
      $categoryMenu = \App\Libraries\PersonnelScope::menuFor((string) session()->get('role'));
      $currentPath  = trim(uri_string(), '/');
    ?>
    <label class="toolbar-category" for="personnelCategory" title="Section">
      <i class="bi bi-grid" aria-hidden="true"></i>
      <select id="personnelCategory" aria-label="Section" onchange="if (this.value) window.location.href = this.value">
        <?php if (!isset($categoryMenu[$currentPath])): ?>
          <option value="" selected><?= esc($title) ?></option>
        <?php endif; ?>
        <?php foreach ($categoryMenu as $path => $item): ?>
          <?php if ($item['sub']) continue; /* trades are filtered under Maintenance, not listed here */ ?>
          <option value="<?= esc(base_url($path), 'attr') ?>" <?= $path === $currentPath ? 'selected' : '' ?>><?= $item['sub'] ? '&nbsp;&nbsp;&nbsp;&nbsp;&ndash; ' : '' ?><?= esc($item['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="toolbar-search">
      <input type="text" id="personnelSearch" class="search-box" placeholder="Search personnel..." oninput="filterPersonnelTable()">
      <i class="bi bi-search search-icon"></i>
    </div>
  </div>
  <div class="toolbar-right">
    <div class="filter-menu-wrapper">
      <button type="button" class="filter-btn" onclick="togglePersonnelFilterMenu()" aria-label="Open filters">
        <i class="bi bi-funnel"></i>
      </button>
      <div class="filter-popup" id="personnelFilterPopup">
        <div class="filter-popup-title">Filter</div>
        <?php if (count($groups) > 1): ?>
        <div class="filter-row">
          <label for="personnelGroup">Group</label>
          <select id="personnelGroup" onchange="filterPersonnelTable()">
            <option value="">All Groups</option>
            <?php foreach ($groups as $key => $label): ?>
              <option value="<?= esc($key, 'attr') ?>" <?= $key === $presetGroup ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="filter-row">
          <label for="personnelDepartment">Unit</label>
          <select id="personnelDepartment" onchange="filterPersonnelTable()">
            <option value="">All Units</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= esc($d['name']) ?>"><?= esc($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-row">
          <label for="personnelPosition">Position</label>
          <select id="personnelPosition" onchange="filterPersonnelTable()">
            <option value="">All Positions</option>
            <?php foreach ($positionFilter as $pos): ?>
              <option value="<?= esc($pos) ?>"><?= esc($pos) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-row">
          <label for="personnelType">Type</label>
          <select id="personnelType" onchange="filterPersonnelTable()">
            <option value="">All Types</option>
            <option value="regular">Regular</option>
            <option value="joborder" <?= $presetType === 'joborder' ? 'selected' : '' ?>>Job Order</option>
          </select>
        </div>
        <div class="filter-row">
          <label for="personnelStatus">Status</label>
          <select id="personnelStatus" onchange="filterPersonnelTable()">
            <option value="">All Statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
            <?= \App\Models\ModuleStatusModel::options('personnel') ?>
          </select>
        </div>
        <div class="filter-row">
          <label id="personnelSortLabel">Sort By</label>
          <!-- Custom-styled dropdown, not a plain native <select> — the OS's
               own select rendering (grey "currently selected" bar repeated
               at the top of the list) read as unpolished. Same open/close
               interaction as the filter popup itself, just one level in. -->
          <div class="dd-select" id="personnelSortDD" data-onchange="applyPersonnelSort">
            <button type="button" class="dd-select-trigger" onclick="toggleDDSelect('personnelSortDD')" aria-haspopup="listbox" aria-expanded="false">
              <span class="dd-select-value">Default</span>
              <i class="bi bi-chevron-down"></i>
            </button>
            <div class="dd-select-menu" role="listbox">
              <div class="dd-select-option selected" data-value="" role="option">Default</div>
              <div class="dd-select-option" data-value="created-desc" role="option">Newest First</div>
              <div class="dd-select-option" data-value="created-asc" role="option">Oldest First</div>
              <div class="dd-select-option" data-value="0-asc" role="option">Name (A&ndash;Z)</div>
              <div class="dd-select-option" data-value="0-desc" role="option">Name (Z&ndash;A)</div>
              <div class="dd-select-option" data-value="2-asc" role="option">Unit (A&ndash;Z)</div>
              <div class="dd-select-option" data-value="2-desc" role="option">Unit (Z&ndash;A)</div>
              <div class="dd-select-option" data-value="3-asc" role="option">Position (A&ndash;Z)</div>
              <div class="dd-select-option" data-value="3-desc" role="option">Position (Z&ndash;A)</div>
              <div class="dd-select-option" data-value="4-asc" role="option">Status (A&ndash;Z)</div>
              <div class="dd-select-option" data-value="4-desc" role="option">Status (Z&ndash;A)</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="personnel-table-scroll personnel-list-scroll">
<table id="personnelTable" class="data-table" data-bulk-no-remove>
  <thead>
    <tr>
      <th>Name</th>
      <th>Employee ID</th>
      <th>Unit</th>
      <th>Position</th>
      <th>Status</th>
      <th>Type</th>
      <th><?= esc($taskLabel) ?></th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!empty($personnel)): ?>
      <?php foreach ($personnel as $p): ?>
        <?php
          $departmentName = '';
          foreach ($departments as $d) {
            if ((int) $d['id'] === (int) ($p['department_id'] ?? 0)) {
              $departmentName = (string) $d['name'];
              break;
            }
          }
          $statusValue = $p['status'] ?? 'Active';
          $statusClass = (strtolower((string) $statusValue) === 'active') ? 'active' : 'pending';
          $isJobOrder = ($p['employment_type'] ?? 'Regular') === 'JobOrder';

          // Same position-keyword grouping as the dedicated Drivers/Janitors/
          // etc. routes (PersonnelController), just computed per row so the
          // Total Personnel overview's own stat cards can filter in place
          // instead of navigating to those separate pages.
          // One shared rule (PersonnelScope::categoryOf) so these stat-card filters,
          // the category tabs and the role access never disagree.
          $category = \App\Libraries\PersonnelScope::categoryOf($p['position'] ?? null) ?? '';
        ?>
        <tr class="personnel-row" onclick="openPersonnelDetail(<?= (int) $p['id'] ?>)"
            data-search="<?= esc(strtolower((string) ($p['full_name'] ?? '') . ' ' . ($p['emp_id'] ?? '') . ' ' . ($p['email'] ?? '') . ' ' . ($p['assigned_task'] ?? '') . ' ' . $departmentName)) ?>"
            data-department="<?= esc(strtolower($departmentName)) ?>"
            data-position="<?= esc(strtolower(trim((string) ($p['position'] ?? ''))), 'attr') ?>"
            data-status="<?= esc(strtolower((string) ($statusValue ?? '')) ) ?>"
            data-category="<?= esc($category, 'attr') ?>"
            data-joborder="<?= $isJobOrder ? '1' : '0' ?>"
            data-created="<?= esc($p['created_at'] ?? '') ?>">
          <td><?= esc($p['full_name']) ?><br><small><?= esc($p['email']) ?></small></td>
          <td><?= esc($p['emp_id']) ?></td>
          <td><?= esc($departmentName) ?></td>
          <td><?= esc($p['position'] ?? '') ?></td>
          <td><span class="status-badge status-<?= esc($statusClass) ?>"><?= esc($statusValue) ?></span></td>
          <td><span class="status-badge <?= $isJobOrder ? 'status-pending' : 'status-active' ?>"><?= $isJobOrder ? 'Job Order' : 'Regular' ?></span></td>
          <td><?= esc(($p['assigned_task'] ?? '') ?: $taskEmpty) ?></td>
          <td>
            <div class="action-buttons" onclick="event.stopPropagation()">
              <?php if (!$isJobOrder): ?>
                <button class="icon-btn" onclick="document.getElementById('assignJoModal<?= $p['id'] ?>').style.display='flex'" title="Assign to Job Order" aria-label="Assign <?= esc($p['full_name']) ?> to a Job Order"><i class="bi bi-file-earmark-text"></i></button>
              <?php endif; ?>
              <form method="post" action="<?= base_url('personnel/delete/'.$p['id']) ?>" onsubmit="return confirm('Archive this personnel record?')" style="display:contents;">
                <?= csrf_field() ?>
                <button type="submit" class="icon-btn delete" title="Archive" aria-label="Archive <?= esc($p['full_name']) ?>"><i class="bi bi-archive-fill"></i></button>
              </form>
            </div>
          </td>
        </tr>

        <!-- EDIT MODAL — same wide popup styling as the Personnel Detail
             view, so editing looks like a continuation of that view instead
             of a different, smaller UI. -->
        <div class="modal personnel-edit-modal" id="editModal<?= $p['id'] ?>">
          <div class="modal-box">
            <div class="modal-header">
              <h3>Edit Personnel</h3>
              <button type="button" class="modal-close-btn" onclick="document.getElementById('editModal<?= $p['id'] ?>').style.display='none'" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
              <form action="<?= site_url('personnel/edit/'.$p['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="detail-section">
                  <div class="detail-section-title">Personnel Details</div>
                  <div class="detail-grid">
                    <div class="edit-field">
                      <label>Employee ID <span class="required-mark">*</span></label>
                      <input type="text" name="emp_id" value="<?= esc($p['emp_id']) ?>" required>
                    </div>
                    <div class="edit-field">
                      <label>Full Name <span class="required-mark">*</span></label>
                      <input type="text" name="full_name" value="<?= esc($p['full_name']) ?>" required>
                    </div>
                    <div class="edit-field">
                      <label>Email</label>
                      <input type="email" name="email" value="<?= esc($p['email']) ?>">
                    </div>
                    <div class="edit-field">
                      <label>Contact Number</label>
                      <input type="tel" name="contact_number" value="<?= esc($p['contact_number'] ?? '') ?>" placeholder="e.g. 0917 123 4567">
                      <?php if (strtolower((string) session()->get('role')) === 'administrator'): ?>
                      <button type="button" class="btn-secondary" style="margin-top:6px;" onclick="sendTestSms(<?= (int) $p['id'] ?>, this)"><i class="bi bi-chat-dots"></i> Send test SMS (save the number first)</button>
                      <?php endif; ?>
                      <?php if (strtolower((string) session()->get('role')) === 'administrator'): ?>
                      <button type="button" class="btn-secondary" style="margin-top:6px;" onclick="sendTestTelegram(<?= (int) $p['id'] ?>, this)"><i class="bi bi-telegram"></i> Send test Telegram <?= !empty($p['telegram_chat_id']) ? '(linked)' : '(not linked yet)' ?></button>
                      <?php endif; ?>
                    </div>
                    <div class="edit-field">
                      <label>Unit</label>
                      <select name="department_id">
                        <?php foreach ($departments as $d): ?>
                          <option value="<?= $d['id'] ?>" <?= $d['id']==$p['department_id']?'selected':'' ?>><?= esc($d['name']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="edit-field">
                      <label>Position</label>
                      <select name="position">
                        <option value="">Select Position</option>
                        <?php foreach ($positionOptions as $positionOption): ?>
                          <option value="<?= esc($positionOption) ?>" <?= strtolower(trim((string) $p['position'])) === strtolower(trim((string) $positionOption)) ? 'selected' : '' ?>><?= esc($positionOption) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="edit-field">
                      <label>Status</label>
                      <select name="status">
                        <option <?= $p['status']=='Active'?'selected':'' ?>>Active</option>
                        <option <?= $p['status']=='Inactive'?'selected':'' ?>>Inactive</option>
                        <?= \App\Models\ModuleStatusModel::options('personnel', $p['status']) ?>
                      </select>
                    </div>
                    <div class="edit-field edit-field-full">
                      <label><?= esc($taskLabel) ?></label>
                      <input type="text" name="assigned_task" value="<?= esc($p['assigned_task']) ?>">
                    </div>
                  </div>
                </div>
                <div class="modal-actions">
                  <button type="button" onclick="document.getElementById('editModal<?= $p['id'] ?>').style.display='none'">Cancel</button>
                  <button type="submit" class="btn-maroon">Save Changes</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <?php if (!$isJobOrder): ?>
        <!-- ASSIGN TO JOB ORDER MODAL -->
        <div class="modal" id="assignJoModal<?= $p['id'] ?>">
          <div class="modal-box">
            <h3>Assign <?= esc($p['full_name']) ?> to a Job Order</h3>
            <?php if (empty($jobOrders)): ?>
              <p>No Job Orders exist yet. <a href="<?= base_url('personnel/job-orders') ?>">Create one first</a>.</p>
              <div class="modal-actions">
                <button type="button" onclick="document.getElementById('assignJoModal<?= $p['id'] ?>').style.display='none'">Close</button>
              </div>
            <?php else: ?>
            <form action="<?= site_url('personnel/assign-job-order/' . $p['id']) ?>" method="post">
              <?= csrf_field() ?>
              <label>Job Order <span class="required-mark">*</span></label>
              <select name="job_order_id" required>
                <option value="">Select Job Order</option>
                <?php foreach ($jobOrders as $jo): ?>
                  <option value="<?= $jo['id'] ?>"><?= esc($jo['job_order_number']) ?> &mdash; <?= esc($jo['job_order_title']) ?></option>
                <?php endforeach; ?>
              </select>
              <label>Position</label>
              <input type="text" name="position" placeholder="Leave blank to use the Job Order's position">
              <label>Assignment Location</label>
              <input type="text" name="assignment_location" placeholder="Leave blank to use the Job Order's location">
              <label>Assignment Start Date</label>
              <input type="date" name="assignment_start_date" value="<?= date('Y-m-d') ?>">
              <label>Assignment End Date</label>
              <input type="date" name="assignment_end_date">
              <label>Contract Number</label>
              <input type="text" name="contract_number" placeholder="Optional">
              <label style="display:flex;align-items:center;gap:8px;margin-top:8px;">
                <input type="checkbox" name="override_expired" value="1" style="width:auto;"> Assign even if the Job Order has expired
              </label>
              <div class="modal-actions">
                <button type="button" onclick="document.getElementById('assignJoModal<?= $p['id'] ?>').style.display='none'">Cancel</button>
                <button type="submit" class="btn-maroon">Assign</button>
              </div>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="8">No personnel records yet.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>
</div>

<!-- PERSONNEL DETAIL MODAL — view-only: assignment, documents, and history
     in one popup, closed with the × only (no edit/save here). -->
<div class="modal" id="personnelDetailModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="pdTitle">Personnel Detail</h3>
      <div class="modal-header-actions">
        <button type="button" class="modal-close-btn" onclick="openEditFromDetail()" aria-label="Edit"><i class="bi bi-pencil-fill"></i></button>
        <button type="button" class="modal-close-btn" onclick="closePersonnelDetail()" aria-label="Close"><i class="bi bi-x-lg"></i></button>
      </div>
    </div>
    <div class="modal-body" id="pdBody"></div>
  </div>
</div>

<script>
function esc(s) {
  const d = document.createElement('div');
  d.textContent = String(s ?? '');
  return d.innerHTML;
}

let currentDetailPersonId = null;

function openPersonnelDetail(id) {
  currentDetailPersonId = id;
  const modal = document.getElementById('personnelDetailModal');
  const body = document.getElementById('pdBody');
  document.getElementById('pdTitle').textContent = 'Loading...';
  body.innerHTML = `<div class="no-data">Loading personnel detail...</div>`;
  modal.style.display = 'flex';
  // The popup already scrolls internally (.modal-body) if it needs to —
  // without this, the page behind it stays scrollable too, showing a
  // second, confusing scrollbar at the edge of the browser window.
  document.body.style.overflow = 'hidden';

  fetch(`<?= base_url('personnel/detail/') ?>${id}`)
    .then(r => r.json())
    .then(p => renderPersonnelDetail(p))
    .catch(() => {
      body.innerHTML = `<div class="no-data">Could not load personnel detail. Please try again.</div>`;
    });
}

function closePersonnelDetail() {
  document.getElementById('personnelDetailModal').style.display = 'none';
  document.body.style.overflow = '';
}

// The Edit form itself still lives in each row's own #editModal<id> — the
// popup just closes itself and opens that same modal instead of duplicating
// the form.
function openEditFromDetail() {
  if (currentDetailPersonId === null) return;
  closePersonnelDetail();
  const editModal = document.getElementById('editModal' + currentDetailPersonId);
  if (editModal) editModal.style.display = 'flex';
}

function renderPersonnelDetail(p) {
  document.getElementById('pdTitle').textContent = p.name;

  const assignment = p.activeAssignment
    ? `<div class="detail-row"><span>Job Order</span><strong>${esc(p.activeAssignment.jobOrder)}</strong></div>
       <div class="detail-row"><span>Location</span><strong>${esc(p.activeAssignment.location)}</strong></div>
       <div class="detail-row"><span>Supervisor</span><strong>${esc(p.activeAssignment.supervisor)}</strong></div>
       <div class="detail-row"><span>Period</span><strong>${esc(p.activeAssignment.period)}</strong></div>`
    : `<div class="detail-row"><span>Job Order</span><strong>Not currently assigned</strong></div>`;

  const historyRows = p.assignmentHistory.length
    ? p.assignmentHistory.map(h => `<tr><td>${esc(h.jobOrder)}</td><td>${esc(h.location)}</td><td>${esc(h.period)}</td><td>${esc(h.status)}</td></tr>`).join('')
    : `<tr><td colspan="4">No past assignments recorded yet.</td></tr>`;

  const docRows = p.documents.length
    ? p.documents.map(d => `<tr><td>${esc(d.type)}</td><td>${esc(d.expiry)}</td><td>${esc(d.status)}</td></tr>`).join('')
    : `<tr><td colspan="3">No documents on file yet.</td></tr>`;

  document.getElementById('pdBody').innerHTML = `
    <div class="detail-section">
      <div class="detail-section-title">Personnel Details</div>
      <div class="detail-grid">
        <div class="detail-row"><span>Employee ID</span><strong>${esc(p.empId)}</strong></div>
        <div class="detail-row"><span>Unit</span><strong>${esc(p.department)}</strong></div>
        <div class="detail-row"><span>Position</span><strong>${esc(p.position)}</strong></div>
        <div class="detail-row"><span>Status</span><strong>${esc(p.status)}</strong></div>
        <div class="detail-row"><span>Type</span><strong>${esc(p.employmentType)}</strong></div>
        <div class="detail-row"><span>Email</span><strong>${esc(p.email)}</strong></div>
        <div class="detail-row"><span>Contact Number</span><strong>${esc(p.contactNumber)}</strong></div>
        <div class="detail-row"><span>Description</span><strong>${esc(p.assignedTask)}</strong></div>
      </div>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Current Assignment</div>
      ${assignment}
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Assignment History</div>
      <div class="history-table-wrap">
        <table class="history-table">
          <thead><tr><th>Job Order</th><th>Location</th><th>Period</th><th>Status</th></tr></thead>
          <tbody>${historyRows}</tbody>
        </table>
      </div>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">Documents — ${esc(p.documentCompleteness)}</div>
      <div class="history-table-wrap">
        <table class="history-table">
          <thead><tr><th>Type</th><th>Expiry</th><th>Status</th></tr></thead>
          <tbody>${docRows}</tbody>
        </table>
      </div>
    </div>`;
}


let personnelCard = ''; // the summary card clicked, if any

function filterPersonnelTable() {
  const val = id => (document.getElementById(id)?.value || '').toLowerCase().trim();
  const searchValue = val('personnelSearch'), unit = val('personnelDepartment'), position = val('personnelPosition'),
        group = val('personnelGroup'), type = val('personnelType'), statusValue = val('personnelStatus');
  const status = key => row => (row.dataset.status || '').trim() === key;

  fuStatCards({
    rows: document.querySelectorAll('#personnelTable tbody tr[data-search]'),
    inScope: row => (!searchValue || (row.dataset.search || '').toLowerCase().includes(searchValue))
      && (!unit || (row.dataset.department || '').toLowerCase().trim() === unit)
      && (!position || (row.dataset.position || '') === position)
      && (!group || row.dataset.category === group)
      && (!type || (type === 'joborder') === (row.dataset.joborder === '1'))
      && (!statusValue || (row.dataset.status || '').trim() === statusValue),
    tests: { total: null, joborder: row => row.dataset.joborder === '1', Active: status('active'), Inactive: status('inactive') },
    selected: personnelCard,
    show: (row, visible) => { row.style.display = visible ? '' : 'none'; },
  });
}
document.addEventListener('DOMContentLoaded', filterPersonnelTable); // applies a group / type chosen by the address

let personnelOriginalOrder = null;

function applyPersonnelSort(value) {
  const tbody = document.querySelector('#personnelTable tbody');
  if (!tbody) return;

  if (!personnelOriginalOrder) {
    personnelOriginalOrder = Array.from(tbody.querySelectorAll('tr[data-search]'));
  }

  if (value === undefined) {
    value = document.querySelector('#personnelSortDD .dd-select-option.selected')?.dataset.value ?? '';
  }
  if (!value) {
    personnelOriginalOrder.forEach(row => tbody.appendChild(row));
    return;
  }

  const rows = Array.from(tbody.querySelectorAll('tr[data-search]'));

  // "Newest/Oldest First" sorts by the record's actual created_at
  // (data-created — an ISO datetime, not shown as its own table column),
  // not by visible column text like every other option here.
  if (value === 'created-desc' || value === 'created-asc') {
    const ascending = value === 'created-asc';
    rows.sort((a, b) => {
      const aTime = Date.parse(a.dataset.created || 0) || 0;
      const bTime = Date.parse(b.dataset.created || 0) || 0;
      return ascending ? aTime - bTime : bTime - aTime;
    });
    rows.forEach(row => tbody.appendChild(row));
    return;
  }

  const [colIndexStr, direction] = value.split('-');
  const colIndex = parseInt(colIndexStr, 10);
  const ascending = direction === 'asc';

  rows.sort((a, b) => {
    const aText = a.children[colIndex]?.innerText.trim() ?? '';
    const bText = b.children[colIndex]?.innerText.trim() ?? '';
    const cmp = aText.localeCompare(bText, undefined, { sensitivity: 'base' });
    return ascending ? cmp : -cmp;
  });

  rows.forEach(row => tbody.appendChild(row));
}

// Clicking a summary card narrows the table to that card; the search box and filters stay applied.
function filterPersonnelByStat(kind) {
  personnelCard = fuPickCard(personnelCard, kind, 'total');
  filterPersonnelTable();
}

function togglePersonnelFilterMenu() {
  const popup = document.getElementById('personnelFilterPopup');
  popup.classList.toggle('visible');
}

document.addEventListener('click', e => {
  const wrapper = document.querySelector('.filter-menu-wrapper');
  const popup = document.getElementById('personnelFilterPopup');
  if (!wrapper.contains(e.target)) {
    popup.classList.remove('visible');
  }
});

// Sends one test text to the person's saved number (administrator only) through the Android SMS gateway.
async function sendTestSms(id, btn) {
  const original = btn.innerHTML;
  btn.disabled = true; btn.innerHTML = 'Sending...';
  try {
    const res = await fetch('<?= base_url('personnel/test-sms') ?>/' + id, { method: 'POST', headers: csrfHeaders() });
    const data = await res.json();
    alert(data.message || 'Done.');
  } catch (e) {
    alert('Could not send. Check your connection and try again.');
  } finally {
    btn.disabled = false; btn.innerHTML = original;
  }
}

// Sends one test Telegram message (administrator only). Links any new "/start <employee id>" chats first.
async function sendTestTelegram(id, btn) {
  const original = btn.innerHTML;
  btn.disabled = true; btn.innerHTML = 'Sending...';
  try {
    const res = await fetch('<?= base_url('personnel/test-telegram') ?>/' + id, { method: 'POST', headers: csrfHeaders() });
    const data = await res.json();
    alert(data.message || 'Done.');
    if (data.ok) location.reload();
  } catch (e) {
    alert('Could not send. Check your internet connection and try again.');
  } finally {
    btn.disabled = false; btn.innerHTML = original;
  }
}
</script>

<?= $this->endSection() ?>

