<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('Assets/css/notifications.css') . '?v=' . @filemtime(FCPATH.'Assets/css/notifications.css') ?>">

<div class="notif-wrapper">

    <!-- ── PAGE HEADER ──────────────────────────────────────────── -->
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="bi bi-bell-fill"></i> Notification Center</h1>
            <p class="page-subtitle">View and manage all intelligent reminders, alerts, and operational notifications.</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn-outline" onclick="openComposeModal()">
                <i class="bi bi-pencil-fill"></i> New Message
            </button>
            <form method="post" action="<?= base_url('notifications/markAllRead') ?>" style="display:contents;">
                <?= csrf_field() ?>
                <button type="submit" class="btn-outline">
                    <i class="bi bi-check2-all"></i> Mark All Read
                </button>
            </form>
            <?php if (strtolower((string) session()->get('role')) === 'administrator'): ?>
            <a href="<?= base_url('notifications/sms-outbox') ?>" class="btn-outline">
                <i class="bi bi-chat-text"></i> SMS Outbox
            </a>
            <?php endif; ?>
            <a href="<?= base_url('notifications/export') ?>" class="btn-outline">
                <i class="bi bi-download"></i> Export Log
            </a>
        </div>
    </div>

    <?php
$notifications = $notifications ?? [];
$unread_count = $unread_count ?? 0;
$today_count = $today_count ?? 0;
$upcoming_count = $upcoming_count ?? 0;
$draft_count = $draft_count ?? 0;
?>

    <!-- ── SUMMARY CARDS ────────────────────────────────────────── -->
    <div class="stat-cards" id="notifStatCards">
        <div class="stat-card unread stat-card-clickable" data-card="unread" onclick="filterNotifByStat('unread')" role="button" tabindex="0">
            <span class="stat-icon tone-red"><i class="bi bi-bell-fill"></i></span>
            <h3>Unread Notifications</h3>
            <div class="value"><?= $unread_count ?></div>
        </div>
        <div class="stat-card stat-card-clickable" data-card="today" onclick="filterNotifByStat('today')" role="button" tabindex="0">
            <span class="stat-icon tone-gold"><i class="bi bi-calendar-day"></i></span>
            <h3>Today's Alerts</h3>
            <div class="value"><?= $today_count ?></div>
        </div>
        <div class="stat-card stat-card-clickable" data-card="upcoming" onclick="filterNotifByStat('upcoming')" role="button" tabindex="0">
            <span class="stat-icon tone-neutral"><i class="bi bi-hourglass-split"></i></span>
            <h3>Upcoming Schedules</h3>
            <div class="value"><?= $upcoming_count ?></div>
        </div>
        <div class="stat-card draft stat-card-clickable" data-card="draft" onclick="filterNotifByStat('draft')" role="button" tabindex="0">
            <span class="stat-icon tone-maroon"><i class="bi bi-pencil-fill"></i></span>
            <h3>Draft Messages</h3>
            <div class="value"><?= $draft_count ?></div>
        </div>
    </div>

    <!-- ── BODY: LOG TABLE + RIGHT SIDEBAR ──────────────────────── -->
    <div class="notif-body">

        <!-- Notification log -->
        <div class="table-panel">
            <div class="table-toolbar">
                <div class="notif-title-block">
                    <h2 class="panel-title">Operational Alerts Log</h2>
                    <?php $critCount = count(array_filter($notifications, fn($x) => strtoupper($x['priority'] ?? '') === 'CRITICAL')); ?>
                    <div class="nq-tabs" role="tablist" id="notifQuickTabs">
                        <button type="button" class="nq-tab active" data-q="all" onclick="setNotifQuick('all')">All <span><?= count($notifications) ?></span></button>
                        <button type="button" class="nq-tab" data-q="unread" onclick="setNotifQuick('unread')">Unread <span><?= (int) $unread_count ?></span></button>
                        <button type="button" class="nq-tab" data-q="critical" onclick="setNotifQuick('critical')">Critical <span><?= (int) $critCount ?></span></button>
                    </div>
                </div>
                <div class="toolbar-right">
                    <div class="toolbar-search">
                      <input type="text" id="searchInput" class="search-box" placeholder="Search alerts…" title="Search by alert, recipient, or category" oninput="filterTable()">
                      <i class="bi bi-search search-icon"></i>
                    </div>
                    <div class="filter-menu-wrapper">
                        <button type="button" class="filter-btn" onclick="toggleNotificationsFilterMenu()" aria-label="Open filters">
                            <i class="bi bi-funnel"></i>
                        </button>
                        <div class="filter-popup" id="notificationsFilterPopup">
                            <div class="filter-popup-title">Filter</div>
                            <div class="filter-row">
                                <label for="readFilter">View</label>
                                <select id="readFilter" onchange="filterTable()">
                                    <option value="">All Notifications</option>
                                    <option value="unread">Unread Only</option>
                                    <option value="read">Read Only</option>
                                </select>
                            </div>
                            <div class="filter-row">
                                <label for="stateFilter">Status</label>
                                <select id="stateFilter" onchange="filterTable()">
                                    <option value="">All Statuses</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="filter-row">
                                <label for="catFilter">Category</label>
                                <select id="catFilter" onchange="filterTable()">
                                    <option value="">All Categories</option>
                                    <?php
                                    $catAllowed = \App\Models\NotificationModel::allowedModulesForRole((string) session()->get('role'));
                                    $byMain = [];
                                    foreach (\App\Models\NotificationModel::CATEGORY_GROUP as $catName => [$mainCat, $typeName]) {
                                        $catModule = \App\Models\NotificationModel::CATEGORY_MODULE[$catName] ?? null;
                                        if ($catAllowed !== null && $catModule !== null && !in_array($catModule, $catAllowed, true)) continue;
                                        $byMain[$mainCat][$typeName][] = $catName;
                                    }
                                    foreach ($byMain as $mainCat => $types): ?>
                                    <optgroup label="<?= esc($mainCat) ?>">
                                        <option value="group:<?= esc($mainCat) ?>">All <?= esc($mainCat) ?></option>
                                        <?php foreach ($types as $typeName => $cats): foreach ($cats as $catName): ?>
                                        <option value="<?= esc($catName) ?>"><?= esc($typeName) ?> — <?= esc($catName) ?></option>
                                        <?php endforeach; endforeach; ?>
                                    </optgroup>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-row">
                                <label for="priFilter">Priority</label>
                                <select id="priFilter" onchange="filterTable()">
                                    <option value="">All Priorities</option>
                                    <option value="CRITICAL"> Critical</option>
                                    <option value="MODERATE"> Moderate</option>
                                    <option value="ROUTINE"> Routine</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-scroll">
                <table class="notif-table" id="notifTable">
                    <thead>
                        <tr>
                            <th style="width:64px"></th>
                            <th>Notification</th>
                            <th class="nf-th-act">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($notifications)): ?>
                            <tr><td colspan="3" class="empty-row">
                                <i class="bi bi-bell-slash" style="font-size:2rem;color:var(--border);display:block;margin-bottom:.5rem"></i>
                                No notifications yet. They'll appear here as operations generate alerts.
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($notifications as $n): ?>
                            <?php
                                $status   = $n['status'] ?? 'Active';
                                $isActive = \App\Models\NotificationModel::isActiveStatus($status);
                                $isRead   = (bool) ($n['is_read'] ?? false);
                                $priority = strtoupper($n['priority'] ?? 'ROUTINE');
                                $priClass = match($priority) {
                                    'CRITICAL' => 'pri-critical',
                                    'MODERATE' => 'pri-moderate',
                                    default    => 'pri-routine',
                                };
                                $catIcon  = match($n['category'] ?? '') {
                                    'Vehicle Inspection'    => 'bi-truck',
                                    'Air-Con Cleaning'      => 'bi-wind',
                                    'Janitorial Assignment' => 'bi-brush',
                                    'Inventory Low Stock'   => 'bi-box-seam',
                                    'Tool Borrowed', 'Tool Due Soon', 'Tool Overdue' => 'bi-hand-index-thumb-fill',
                                    'Hazardous Waste Alert' => 'bi-radioactive',
                                    'Sports Equipment Borrowed', 'Sports Equipment Overdue', 'Sports Equipment Due Soon', 'Sports Equipment Needs Repair' => 'bi-trophy-fill',
                                    'Job Order Expiring Soon', 'Job Order Expired', 'Contract Expiring Soon', 'Contract Expired', 'Personnel Document Incomplete' => 'bi-person-lines-fill',
                                    'Vehicle Expiry'        => 'bi-card-checklist',
                                    'Fire Extinguisher Installed' => 'bi-fire',
                                    'Fire Extinguisher Expiring Soon' => 'bi-hourglass-split',
                                    'Safety Equipment Replacement'    => 'bi-shield-exclamation',
                                    'Preventive Maintenance Due'      => 'bi-calendar2-check',
                                    'Aircon Unit Registered'      => 'bi-snow2',
                                    'Aircon Needs Cleaning'       => 'bi-snow2',
                                    'Cleaning Scheduled'          => 'bi-brush',
                                    'Urgent Cleaning Scheduled'   => 'bi-exclamation-triangle-fill',
                                    'Trip Ticket Request'         => 'bi-ticket-perforated',
                                    'Trip Ticket Assignment'      => 'bi-truck',
                                    'Motor Pool Work Order'       => 'bi-wrench-adjustable',
                                    'Equipment Needs Repair'      => 'bi-gear-wide-connected',
                                    'Vehicle Service Due'         => 'bi-calendar-check',
                                    'Travel Reminder'             => 'bi-signpost-2',
                                    default                 => 'bi-bell-fill',
                                };
                                // Where clicking the row should take you — the module that actually
                                // owns this notification's underlying record.
                                $catRoute = match($n['category'] ?? '') {
                                    'Vehicle Inspection', 'Vehicle Expiry'                     => 'vehicles',
                                    'Inventory Low Stock'                                      => 'tools/consumable',
                                    'Tool Borrowed', 'Tool Due Soon', 'Tool Overdue'            => 'tools/borrowing',
                                    'Janitorial Assignment', 'Cleaning Scheduled',
                                    'Urgent Cleaning Scheduled'                                => 'janitorial',
                                    'Air-Con Cleaning', 'Fire Extinguisher Installed',
                                    'Fire Extinguisher Expiring Soon', 'Aircon Unit Registered',
                                    'Aircon Needs Cleaning', 'Maintenance Scheduled'            => 'safety',
                                    'Trip Ticket Request', 'Trip Ticket Assignment'             => 'travel',
                                    'Motor Pool Work Order'                                    => 'assets-dept/work-orders',
                                    'Equipment Needs Repair'                                   => 'assets-dept/vehicles',
                                    'Vehicle Service Due'                                      => 'assets-dept/vehicles',
                                    'Travel Reminder'                                          => 'travel',
                                    'Preventive Maintenance Due'                               => 'settings#pms',
                                    // the list with the Record Replacement button; the safety role only has its own copy
                                    'Safety Equipment Replacement'                             => strtolower((string) session()->get('role')) === 'safety' ? 'safety/floor-plans' : 'security-dept/fire-safety',
                                    'Sports Equipment Borrowed', 'Sports Equipment Overdue', 'Sports Equipment Due Soon',
                                    'Sports Equipment Needs Repair'                            => 'tools/sports-equipment',
                                    'Consumable Low Stock'                                     => 'facilities/janitorial',
                                    'Hazardous Waste Alert'                                    => 'facilities/waste',
                                    'Job Order Expiring Soon', 'Job Order Expired',
                                    'Contract Expiring Soon', 'Contract Expired',
                                    'Personnel Document Incomplete'                            => 'personnel',
                                    default                                                     => null,
                                };
                                // Aircon and janitorial pages now live under Facilities.
                                $roleNow = strtolower((string) session()->get('role'));
                                if (in_array($n['category'] ?? '', ['Air-Con Cleaning', 'Aircon Unit Registered', 'Aircon Needs Cleaning'], true)) $catRoute = 'facilities/aircon';
                                if ($catRoute === 'janitorial' && $roleNow !== 'janitorial') $catRoute = 'facilities/janitorial';
                                if (in_array($n['category'] ?? '', ['Vehicle Inspection', 'Vehicle Expiry', 'Trip Ticket Request', 'Trip Ticket Assignment', 'Travel Reminder'], true) && $catRoute === 'vehicles') $catRoute = 'vehicles';
                                // Department accounts open their own department's pages.
                                $roleKey = strtolower((string) session()->get('role'));
                                if ($roleKey === 'assets' && $catRoute) {
                                    $catRoute = match($n['category'] ?? '') {
                                        'Vehicle Inspection', 'Vehicle Expiry'  => 'assets-dept/vehicles',
                                        'Trip Ticket Request', 'Trip Ticket Assignment', 'Travel Reminder' => 'assets-dept/trip-tickets',
                                        default => $catRoute,
                                    };
                                }
                                if ($roleKey === 'security' && $catRoute && !in_array($catRoute, ['vehicles', 'travel'], true)) $catRoute = 'security-dept/fire-safety';
                                if ($roleKey === 'sports' && $catRoute) $catRoute = 'sports-dept/borrowing';
                                // Matches NotificationController::index()'s $today_count definition exactly.
                                $isToday = substr($n['created_at'] ?? '', 0, 10) === date('Y-m-d');
                                $isDraft = ($n['_kind'] ?? 'live') === 'draft';
                            ?>
                            <tr
                                class="notif-row <?= $isRead ? 'row-read' : 'row-unread' ?><?= ($catRoute && !$isDraft) ? ' row-clickable' : '' ?>"
                                data-id="<?= $n['id'] ?>"
                                data-cat="<?= strtolower(esc($n['category'] ?? '')) ?>"
                                data-group="<?= esc(strtolower(\App\Models\NotificationModel::CATEGORY_GROUP[$n['category'] ?? ''][0] ?? '')) ?>"
                                data-pri="<?= esc($priority) ?>"
                                data-read="<?= $isRead ? 'read' : 'unread' ?>"
                                data-today="<?= $isToday ? '1' : '0' ?>"
                                data-status="<?= $isDraft ? 'draft' : 'live' ?>"
                                data-state="<?= $isDraft ? 'draft' : ($isActive ? 'active' : 'inactive') ?>"
                                data-search="<?= strtolower(esc(($n['category'] ?? '') . ' ' . ($n['description'] ?? '') . ' ' . ($n['recipient'] ?? ''))) ?>"
                                <?php if ($catRoute && !$isDraft): ?>data-route="<?= base_url($catRoute) ?>" title="Go to <?= esc($n['category'] ?? 'related module') ?>"<?php endif; ?>
                            >
                                <td class="nf-lead">
                                    <span class="cat-dot <?= $priClass ?>">
                                        <i class="bi <?= $catIcon ?>"></i>
                                    </span>
                                </td>
                                <td class="nf-main">
                                    <?php
                                        $ts   = strtotime($n['created_at']);
                                        $diff = time() - $ts;
                                        $ago  = $diff < 60 ? 'Just now'
                                            : ($diff < 3600 ? floor($diff / 60) . ' min ago'
                                            : ($diff < 86400 ? floor($diff / 3600) . ' hr ago'
                                            : ($diff < 172800 ? 'Yesterday'
                                            : ($diff < 604800 ? floor($diff / 86400) . ' days ago' : date('M j, Y', $ts)))));
                                        $grp = \App\Models\NotificationModel::CATEGORY_GROUP[$n['category'] ?? ''] ?? null;
                                    ?>
                                    <div class="nf-top">
                                        <span class="cat-label"><?= esc($n['category'] ?? '—') ?></span>
                                        <span class="pri-badge <?= $priClass ?>"><?= $priority ?></span>
                                        <?php if (!$isDraft): ?><span class="st-badge <?= $isActive ? 'st-active' : 'st-inactive' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span><?php endif; ?>
                                        <span class="nf-time" title="<?= esc(date('M j, Y g:i A', $ts)) ?>"><?= esc($ago) ?></span>
                                    </div>
                                    <div class="desc-cell"><?= esc($n['description'] ?? '—') ?></div>
                                    <div class="nf-meta">
                                        <?php if ($grp): ?><span><i class="bi bi-diagram-3"></i> <?= esc($grp[0] . ' · ' . $grp[1]) ?></span><?php endif; ?>
                                        <?php if (!empty($n['recipient'])): ?><span><i class="bi bi-person"></i> <?= esc($n['recipient']) ?></span><?php endif; ?>
                                        <span><i class="bi bi-clock"></i> <?= esc(date('M j, Y · g:i A', $ts)) ?></span>
                                    </div>
                                </td>
                                <td class="nf-act">
                                    <?php
                                    // "Verify" now always opens the detail popup first (category,
                                    // description — building/date/expiry/installer for Fire
                                    // Extinguisher & Aircon notifications — recipient, priority) so
                                    // it can be re-checked before approving, instead of the old
                                    // one-click "instantly Done" button. $approveAs is just which
                                    // status gets recorded once Approve is actually clicked.
                                    $approveAs = match($n['category'] ?? '') {
                                        'Vehicle Inspection'    => 'verified',
                                        'Air-Con Cleaning'      => 'assigned',
                                        'Janitorial Assignment' => 'assigned',
                                        'Inventory Low Stock'   => 'ordered',
                                        'Vehicle Expiry'        => 'reviewed',
                                        'Fire Extinguisher Installed'     => 'verified',
                                        'Fire Extinguisher Expiring Soon' => 'verified',
                                        'Safety Equipment Replacement'    => 'verified',
                                        'Aircon Unit Registered'          => 'verified',
                                        'Aircon Needs Cleaning'           => 'verified',
                                        'Cleaning Scheduled'          => 'assigned',
                                        'Urgent Cleaning Scheduled'   => 'assigned',
                                        default                 => 'acknowledged',
                                    };
                                    ?>
                                    <?php if ($isDraft): ?>
                                        <div class="action-buttons">
                                            <button type="button" class="action-btn" onclick="sendDraftMsg(<?= $n['id'] ?>, this)">
                                                <i class="bi bi-send"></i> Send
                                            </button>
                                            <button type="button" class="icon-btn delete" onclick="deleteDraftMsg(<?= $n['id'] ?>, this)" title="Delete draft">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </div>
                                    <?php elseif ($isActive): ?>
                                        <button class="action-btn"
                                            onclick="openNotifDetail(<?= $n['id'] ?>, '<?= $approveAs ?>', this)"
                                            data-category="<?= esc($n['category'] ?? '—', 'attr') ?>"
                                            data-description="<?= esc($n['description'] ?? '—', 'attr') ?>"
                                            data-recipient="<?= esc($n['recipient'] ?? '—', 'attr') ?>"
                                            data-date="<?= esc(date('M j, Y g:i A', strtotime($n['created_at'])), 'attr') ?>"
                                            data-priority="<?= esc($priority, 'attr') ?>">
                                            Verify
                                        </button>
                                    <?php else: ?>
                                        <span class="action-done" title="Inactive: already dealt with"><i class="bi bi-check-circle-fill"></i></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <span id="entriesLabel">Showing 0 of 0 notifications</span>
                <div class="pagination" id="paginationButtons"></div>
            </div>
        </div>
    </div>
</div>

<!-- Notification detail popup — shown before approving, so an action never
     just silently marks "Done" without the reviewer seeing what it's for. -->
<div class="modal" id="notifDetailModal">
  <div class="modal-box notif-detail-box">
    <div class="notif-detail-header">
      <span class="notif-detail-icon"><i class="bi bi-info-circle"></i></span>
      <h3>Notification Details</h3>
    </div>
    <div class="notif-detail-row"><span>Category</span><strong id="ndCategory"></strong></div>
    <div class="notif-detail-row"><span>Details</span><strong id="ndDescription"></strong></div>
    <div class="notif-detail-row"><span>Recipient</span><strong id="ndRecipient"></strong></div>
    <div class="notif-detail-row"><span>Date &amp; Time</span><strong id="ndDate"></strong></div>
    <div class="notif-detail-row"><span>Priority</span><strong id="ndPriority"></strong></div>
    <div class="modal-actions">
      <button type="button" class="btn-secondary" onclick="closeNotifDetail()">Close</button>
      <button type="button" class="btn-approve" id="ndApproveBtn"><i class="bi bi-check-lg"></i> Approve</button>
    </div>
  </div>
</div>

<!-- Compose new message — saved as a Draft until explicitly sent from the
     Draft Messages filtered view. -->
<div class="modal" id="composeModal">
  <div class="modal-box notif-detail-box">
    <div class="notif-detail-header">
      <span class="notif-detail-icon"><i class="bi bi-pencil-fill"></i></span>
      <h3>New Message</h3>
    </div>
    <form id="composeForm">
      <label>Label</label>
      <input type="text" id="cmCategory" placeholder="e.g. General Announcement" maxlength="80">
      <label>Message <span class="required-mark">*</span></label>
      <textarea id="cmDescription" rows="4" required></textarea>
      <label>Recipient</label>
      <select id="cmRecipient">
        <option value="Operations Team">Operations Team</option>
        <?php if (!empty($supervisors)): ?>
          <optgroup label="Co-Supervisors">
            <?php foreach ($supervisors as $s): ?>
              <option value="<?= esc($s['name'], 'attr') ?>"><?= esc($s['name']) ?> — <?= esc($s['position']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
        <?php
          // Shows the phone number right in the option when one's on file
          // (Personnel Management → Contact Number) — falls back to the
          // position when it isn't, instead of leaving it blank.
          $recipientLabel = fn($p) => $p['name'] . ' — ' . ($p['contactNumber'] !== '' ? $p['contactNumber'] : $p['position']);
        ?>
        <?php if (!empty($drivers)): ?>
          <optgroup label="Drivers">
            <?php foreach ($drivers as $d): ?>
              <option value="<?= esc($d['name'], 'attr') ?>"><?= esc($recipientLabel($d)) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
        <?php if (!empty($maintenanceStaff)): ?>
          <optgroup label="Maintenance">
            <?php foreach ($maintenanceStaff as $m): ?>
              <option value="<?= esc($m['name'], 'attr') ?>"><?= esc($recipientLabel($m)) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
        <?php if (!empty($janitors)): ?>
          <optgroup label="Janitorial Staff">
            <?php foreach ($janitors as $j): ?>
              <option value="<?= esc($j['name'], 'attr') ?>"><?= esc($recipientLabel($j)) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
        <?php if (!empty($otherStaff)): ?>
          <optgroup label="Other Staff">
            <?php foreach ($otherStaff as $o): ?>
              <option value="<?= esc($o['name'], 'attr') ?>"><?= esc($recipientLabel($o)) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
        <?php if (!empty($fireInspectors)): ?>
          <optgroup label="Fire Extinguisher Inspectors">
            <?php foreach ($fireInspectors as $f): ?>
              <option value="<?= esc($f['name'], 'attr') ?>"><?= esc($f['name']) ?> — <?= esc($f['unit_id']) ?> (<?= esc($f['location']) ?>)</option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
      </select>
      <label>Priority</label>
      <select id="cmPriority">
        <option value="ROUTINE">Routine</option>
        <option value="MODERATE">Moderate</option>
        <option value="CRITICAL">Critical</option>
      </select>
      <label style="display:flex;align-items:center;gap:8px;margin-top:10px;font-weight:500;cursor:pointer;">
        <input type="checkbox" id="cmText" style="width:auto;margin:0;"> Also text this person when the message is sent
      </label>
      <div style="font-size:12px;color:var(--text);margin:4px 0 0 26px;">Works when you pick a person (not a group). Saved in the SMS Outbox; really sent once an SMS gateway is connected.</div>
      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeComposeModal()">Cancel</button>
        <button type="submit" class="btn-approve"><i class="bi bi-save2"></i> Save Draft</button>
      </div>
    </form>
  </div>
</div>

<script>
const MARK_READ_URL   = '<?= base_url('notifications/markRead/') ?>';
const ACTION_URL      = '<?= base_url('notifications/action/') ?>';
const DISMISS_URL     = '<?= base_url('notifications/dismiss/') ?>';
const SAVE_DRAFT_URL  = '<?= base_url('notifications/saveDraft') ?>';
const SEND_DRAFT_URL  = '<?= base_url('notifications/sendDraft/') ?>';
const DELETE_DRAFT_URL = '<?= base_url('notifications/deleteDraft/') ?>';

// ── Row click → jump to the module the notification is actually about.
// Clicking Verify (or anything else interactive in the row) must NOT also
// trigger this, so it only fires when the click didn't land on a button.
document.querySelectorAll('#notifTable tbody .notif-row.row-clickable').forEach(row => {
    row.addEventListener('click', (e) => {
        if (e.target.closest('button, a')) return;
        if (row.dataset.route) window.location.href = row.dataset.route;
    });
});

// ── Filter table ───────────────────────────────────────────────
let notifCard = ''; // the summary card clicked, if any

function setNotifQuick(q) {
    const read = document.getElementById('readFilter'), pri = document.getElementById('priFilter');
    if (read) read.value = (q === 'unread') ? 'unread' : '';
    if (pri)  pri.value  = (q === 'critical') ? 'CRITICAL' : '';
    document.querySelectorAll('#notifQuickTabs .nq-tab').forEach(b => b.classList.toggle('active', b.dataset.q === q));
    filterTable();
}

function syncNotifQuick() {
    const read = document.getElementById('readFilter'), pri = document.getElementById('priFilter'), cat = document.getElementById('catFilter'), q = document.getElementById('searchInput');
    let which = null;
    if (!(cat && cat.value) && !(q && q.value.trim()) && !notifCard) {
        if (!read.value && !pri.value) which = 'all';
        else if (read.value === 'unread' && !pri.value) which = 'unread';
        else if (pri.value === 'CRITICAL' && !read.value) which = 'critical';
    }
    document.querySelectorAll('#notifQuickTabs .nq-tab').forEach(b => b.classList.toggle('active', b.dataset.q === which));
}

function filterTable() {
    syncNotifQuick();
    const cat  = document.getElementById('catFilter').value.toLowerCase();
    const pri  = document.getElementById('priFilter').value;
    const read = document.getElementById('readFilter').value;
    const state = document.getElementById('stateFilter').value;
    const term = document.getElementById('searchInput').value.toLowerCase();

    const rows = Array.from(document.querySelectorAll('#notifTable tbody .notif-row'));
    const matchesPlace = row => (!cat || (cat.startsWith('group:') ? row.dataset.group === cat.slice(6) : row.dataset.cat.includes(cat)))
        && (!term || row.dataset.search.includes(term));
    const live = row => row.dataset.status !== 'draft';

    fuStatCards({
        rows,
        inScope: row => matchesPlace(row) && (!pri || row.dataset.pri === pri) && (!read || row.dataset.read === read) && (!state || row.dataset.state === state),
        tests: {
            unread: row => live(row) && row.dataset.read === 'unread',
            today: row => live(row) && row.dataset.today === '1',
            upcoming: row => live(row) && row.dataset.pri === 'ROUTINE',
            draft: row => !live(row),
        },
        selected: notifCard,
        // Drafts stay out of the log unless the Draft Messages card is picked.
        show: (row, visible) => row.classList.toggle('filtered-out', !(visible && (notifCard === 'draft' || live(row)))),
    });

    // The All / Unread / Critical tabs follow the search and category too.
    const tabRows = rows.filter(row => live(row) && matchesPlace(row));
    const tabCounts = { all: tabRows.length, unread: tabRows.filter(r => r.dataset.read === 'unread').length, critical: tabRows.filter(r => r.dataset.pri === 'CRITICAL').length };
    document.querySelectorAll('#notifQuickTabs .nq-tab').forEach(b => { b.querySelector('span').textContent = tabCounts[b.dataset.q]; });

    currentPage = 1;
    applyPagination();
}

// ── Summary cards → filter shortcuts ─────────────────────────────
// Clicking a card narrows the log to that card; the search box and filters stay applied.
function filterNotifByStat(kind) {
    notifCard = fuPickCard(notifCard, kind, '');
    filterTable();
    speakStatSummary(kind);
}

// Clicking a status box reads the group aloud (only when Voice Reminders is on in Settings).
// A click is a user gesture, so the browser always allows the sound here.
function speakStatSummary(kind) {
    let on = false;
    try { on = localStorage.getItem('fu_voice') === '1'; } catch (e) {}
    if (!on || !('speechSynthesis' in window)) return;
    const rows = Array.from(document.querySelectorAll('#notifTable tbody .notif-row:not(.filtered-out)'));
    const names = { unread: 'Unread', today: 'Today', upcoming: 'Upcoming', draft: 'Drafts' };
    const critical = rows.filter(r => r.dataset.pri === 'CRITICAL');
    let text = (names[kind] || 'Notifications') + ': ' + rows.length + ' notification' + (rows.length === 1 ? '' : 's') + '.';
    if (critical.length) {
        text += ' ' + critical.length + ' critical. ';
        text += critical.slice(0, 3).map(r => {
            const cat = (r.querySelector('.cat-label') || {}).textContent || '';
            const desc = (r.querySelector('.desc-cell') || {}).textContent || '';
            return (cat.trim() ? cat.trim() + '. ' : '') + desc.trim();
        }).join('. Next. ');
    }
    try {
        speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(String(text).replace(/\bU\.?B\.?R\.?A\.?\b/gi, 'Oobrah'));
        u.lang = 'en-US'; u.rate = 0.95;
        speechSynthesis.speak(u);
    } catch (e) {}
}

document.querySelectorAll('.stat-card-clickable').forEach(card => {
    card.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            card.click();
        }
    });
});

// ── Pagination (client-side, over already-filtered rows) ─────────
let currentPage = 1;
const NOTIF_PAGE_SIZE = window.RECORDS_PER_PAGE || 10;

function applyPagination() {
    const rows = Array.from(document.querySelectorAll('#notifTable tbody .notif-row'))
        .filter(r => !r.classList.contains('filtered-out'));
    const total = rows.length;
    const totalPages = Math.max(1, Math.ceil(total / NOTIF_PAGE_SIZE));
    if (currentPage > totalPages) currentPage = totalPages;

    rows.forEach((row, i) => {
        const page = Math.floor(i / NOTIF_PAGE_SIZE) + 1;
        row.style.display = (page === currentPage) ? '' : 'none';
    });
    document.querySelectorAll('#notifTable tbody .notif-row.filtered-out').forEach(row => {
        row.style.display = 'none';
    });

    const start = total === 0 ? 0 : (currentPage - 1) * NOTIF_PAGE_SIZE + 1;
    const end   = Math.min(currentPage * NOTIF_PAGE_SIZE, total);
    document.getElementById('entriesLabel').textContent =
        total === 0 ? 'No notifications found' : `Showing ${start}–${end} of ${total} notifications`;

    renderPagination(totalPages);
}

function renderPagination(totalPages) {
    const wrap = document.getElementById('paginationButtons');
    wrap.innerHTML = '';

    const addBtn = (label, page, opts = {}) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'pg-btn' + (opts.active ? ' active' : '');
        b.textContent = label;
        b.disabled = !!opts.disabled;
        b.onclick = () => { currentPage = page; applyPagination(); };
        wrap.appendChild(b);
    };
    const addEllipsis = () => {
        const s = document.createElement('span');
        s.className = 'pg-ellipsis';
        s.textContent = '…';
        wrap.appendChild(s);
    };

    addBtn('«', Math.max(1, currentPage - 1), { disabled: currentPage === 1 });

    const maxButtons = 5;
    let start = Math.max(1, currentPage - 2);
    let end = Math.min(totalPages, start + maxButtons - 1);
    start = Math.max(1, end - maxButtons + 1);

    if (start > 1) { addBtn('1', 1); if (start > 2) addEllipsis(); }
    for (let p = start; p <= end; p++) addBtn(String(p), p, { active: p === currentPage });
    if (end < totalPages) { if (end < totalPages - 1) addEllipsis(); addBtn(String(totalPages), totalPages); }

    addBtn('Next »', Math.min(totalPages, currentPage + 1), { disabled: currentPage === totalPages });
}

filterTable();

function toggleNotificationsFilterMenu() {
    const popup = document.getElementById('notificationsFilterPopup');
    popup.classList.toggle('visible');
}

window.addEventListener('click', function (e) {
    const wrapper = e.target.closest('.filter-menu-wrapper');
    const popup = document.getElementById('notificationsFilterPopup');
    if (!wrapper) popup.classList.remove('visible');
});

// ── Notification detail popup: Verify opens this first, Approve inside
// it is what actually calls doAction() — so nothing gets marked Done
// without the reviewer seeing what it's for.
let notifDetailCtx = null;

function openNotifDetail(id, action, btn) {
    notifDetailCtx = { id, action, btn };
    document.getElementById('ndCategory').textContent = btn.dataset.category || '—';
    document.getElementById('ndDescription').textContent = btn.dataset.description || '—';
    document.getElementById('ndRecipient').textContent = btn.dataset.recipient || '—';
    document.getElementById('ndDate').textContent = btn.dataset.date || '—';
    document.getElementById('ndPriority').textContent = btn.dataset.priority || '—';
    document.getElementById('notifDetailModal').style.display = 'flex';
}

function closeNotifDetail() {
    document.getElementById('notifDetailModal').style.display = 'none';
    notifDetailCtx = null;
}

document.getElementById('ndApproveBtn').addEventListener('click', () => {
    if (!notifDetailCtx) return;
    const { id, action, btn } = notifDetailCtx;
    closeNotifDetail();
    doAction(id, action, btn);
});

// ── Action button (Verify / Notify / Assign / Order …) ────────
function doAction(id, action, btn) {
    const originalLabel = btn.textContent;
    btn.disabled = true;
    btn.textContent = '…';

    const fd = new FormData();
    fd.append('action', action);

    fetch(ACTION_URL + id, { method: 'POST', headers: csrfHeaders(), body: fd })
        .then(r => {
            if (!r.ok) throw new Error('Request failed (' + r.status + ')');
            return r.json();
        })
        .then(res => {
            if (!res.success) throw new Error(res.message || 'Action was not confirmed by the server.');

            const row = btn.closest('tr');
            // Mark row read visually
            row.classList.remove('row-unread');
            row.classList.add('row-read');
            row.dataset.read = 'read';
            // The notification is now Inactive: update its badge and replace the button with a check mark
            row.dataset.state = 'inactive';
            const badge = row.querySelector('.st-badge');
            if (badge) { badge.classList.remove('st-active'); badge.classList.add('st-inactive'); badge.textContent = 'Inactive'; }
            btn.outerHTML = '<span class="action-done" title="Inactive: already dealt with"><i class="bi bi-check-circle-fill"></i></span>';
            decrementUnread();
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = originalLabel;
            showToast('Could not complete that action. Please try again.', true);
        });
}

// ── Row click → mark read ──────────────────────────────────────
document.querySelectorAll('.notif-row.row-unread').forEach(row => {
    row.addEventListener('click', function (e) {
        if (e.target.closest('button, a')) return;
        const id = this.dataset.id;
        fetch(MARK_READ_URL + id, { method: 'POST', headers: csrfHeaders() })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    this.classList.remove('row-unread');
                    this.classList.add('row-read');
                    this.dataset.read = 'read';
                    decrementUnread();
                }
            });
    });
});

function decrementUnread() {
    // Recount the cards and tabs; the list itself is left on the same page.
    const page = currentPage;
    filterTable();
    currentPage = page;
    applyPagination();

    // Keep the topbar bell badge (shared across every page, not just this
    // one) in sync live — no full page reload needed to see it drop.
    const bellBadge = document.getElementById('topbarBellBadge');
    if (bellBadge) {
        const next = Math.max(0, (parseInt(bellBadge.textContent) || 0) - 1);
        if (next === 0) {
            bellBadge.remove();
        } else {
            bellBadge.textContent = next > 99 ? '99+' : next;
        }
    }
}

// ── Compose / Draft Messages ────────────────────────────────────
function openComposeModal() {
    document.getElementById('composeForm').reset();
    document.getElementById('composeModal').style.display = 'flex';
}

function closeComposeModal() {
    document.getElementById('composeModal').style.display = 'none';
}

document.getElementById('composeForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const description = document.getElementById('cmDescription').value.trim();
    if (!description) {
        showToast('Please enter a message.', true);
        return;
    }
    const fd = new FormData();
    fd.append('category', document.getElementById('cmCategory').value.trim());
    fd.append('description', description);
    fd.append('recipient', document.getElementById('cmRecipient').value.trim());
    fd.append('priority', document.getElementById('cmPriority').value);
    fd.append('text_sms', document.getElementById('cmText').checked ? '1' : '0');

    fetch(SAVE_DRAFT_URL, { method: 'POST', headers: csrfHeaders(), body: fd })
        .then(r => r.json())
        .then(res => {
            if (!res.success) throw new Error(res.message || 'Could not save draft.');
            closeComposeModal();
            showToast('Draft saved.');
            setTimeout(() => window.location.reload(), 500);
        })
        .catch(err => showToast(err.message || 'Could not save that draft.', true));
});

async function sendDraftMsg(id, btn) {
    if (!(await uiConfirm('Send this message now? It will appear as a new notification.', { title: 'Send message?', okLabel: 'Send', danger: false }))) return;
    btn.disabled = true;
    fetch(SEND_DRAFT_URL + id, { method: 'POST', headers: csrfHeaders() })
        .then(r => r.json())
        .then(res => {
            if (!res.success) throw new Error(res.message || 'Could not send that message.');
            showToast(res.sms ? 'Message sent. ' + res.sms : 'Message sent.');
            setTimeout(() => window.location.reload(), res.sms ? 2500 : 500);
        })
        .catch(err => {
            btn.disabled = false;
            showToast(err.message || 'Could not send that message.', true);
        });
}

async function deleteDraftMsg(id, btn) {
    if (!(await uiConfirm('Delete this draft? This cannot be undone.'))) return;
    btn.disabled = true;
    fetch(DELETE_DRAFT_URL + id, { method: 'POST', headers: csrfHeaders() })
        .then(r => r.json())
        .then(res => {
            if (!res.success) throw new Error(res.message || 'Could not delete that draft.');
            const row = btn.closest('tr');
            row.remove();
            filterTable();
        })
        .catch(err => {
            btn.disabled = false;
            showToast(err.message || 'Could not delete that draft.', true);
        });
}

function generateWeeklySummary() { showToast('Weekly summary is being compiled…'); }

function showToast(msg, isError = false) { uiToast(msg, isError); }

setTimeout(() => {
    document.querySelectorAll('.flash').forEach(el => el.style.opacity = '0');
}, 4000);
</script>

<?= $this->endSection() ?>