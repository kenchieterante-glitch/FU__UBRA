<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
  $settings = $settings ?? [];
  $users = $users ?? [];
  $logs = $logs ?? [];
  $sys_info = $sys_info ?? [];
  $canManageArchive = $canManageArchive ?? false;
  $retentionByDept = $retentionByDept ?? [];
  $expiredByDept = $expiredByDept ?? [];
?>
<link rel="stylesheet" href="<?= base_url('Assets/css/settings.css') . '?v=' . @filemtime(FCPATH.'Assets/css/settings.css') ?>">

<div class="stg-wrapper">

    <!-- ── PAGE HEADER ──────────────────────────────────────────── -->
    <header class="stg-hero">
        <div class="stg-hero-text">
            <h1 class="stg-hero-title">Settings</h1>
            <p class="stg-hero-sub">Manage how UBRA looks, who can use it, and what it connects to.</p>
        </div>
        <div class="stg-status" role="status">
            <span class="stg-pill ok"><span class="dot"></span> All systems operational</span>
            <span class="stg-pill"><i class="bi bi-hdd-stack"></i> Server <strong><?= esc($sys_info['server'] ?? '—') ?></strong></span>
            <span class="stg-pill"><i class="bi bi-database"></i> Database <strong><?= esc($sys_info['database'] ?? '—') ?></strong></span>
            <span class="stg-pill"><i class="bi bi-tag"></i> <strong>v<?= esc(ltrim((string) ($sys_info['version'] ?? '—'), 'v')) ?></strong></span>
        </div>
    </header>

    <!-- ── LAYOUT: NAV + CONTENT + SIDEBAR ──────────────────────── -->
    <div class="stg-body">

        <!-- Left nav -->
        <nav class="stg-nav" aria-label="Settings sections">
            <div class="stg-search">
                <i class="bi bi-search"></i>
                <input type="search" id="stgSearch" placeholder="Search settings" autocomplete="off" aria-label="Search settings">
            </div>
            <?php
            $navGroups = [
                'Preferences'    => [['general', 'bi-sliders', 'General'], ['statuses', 'bi-tags-fill', 'Statuses'], ['pms', 'bi-calendar2-check', 'PMS']],
                'Access'         => [['users', 'bi-people-fill', 'Users'], ['roles', 'bi-shield-lock-fill', 'Roles'], ['permissions', 'bi-key-fill', 'Permissions']],
                'Communication'  => [['email', 'bi-envelope-fill', 'Email'], ['notifications', 'bi-bell-fill', 'Notifications']],
                'Integrations'   => [['mis', 'bi-arrow-repeat', 'FU MIS Sync'], ['google', 'bi-calendar3', 'Google Calendar'], ['gps', 'bi-broadcast', 'GPS API'], ['ai', 'bi-robot', 'AI Configuration']],
                'Security & Data'=> [['security', 'bi-shield-fill-check', 'Security'], ['audit', 'bi-journal-text', 'Audit Logs'], ['archive', 'bi-archive-fill', 'Archive & Retention']],
            ];
            foreach ($navGroups as $groupName => $items):
                $visible = array_filter($items, fn($i) => !($i[0] === 'archive' && !$canManageArchive) && !($i[0] === 'mis' && !$canSyncMis));
                if (!$visible) continue;
            ?>
            <div class="stg-nav-group" data-group>
                <div class="stg-nav-label"><?= esc($groupName) ?></div>
                <?php foreach ($visible as [$id, $icon, $label]): ?>
                <button type="button" class="stg-nav-btn" data-tab="<?= $id ?>" data-label="<?= esc($label) ?>" data-icon="<?= $icon ?>" onclick="switchTab('<?= $id ?>')">
                    <span class="stg-nav-ico"><i class="bi <?= $icon ?>"></i></span>
                    <span><?= esc($label) ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
            <div class="stg-nav-empty" id="stgNavEmpty" style="display:none">No settings match your search.</div>
        </nav>

        <!-- Tab content -->
        <div class="stg-content">
            <div class="stg-content-head">
                <span class="stg-content-ico"><i class="bi bi-sliders" id="stgHeadIcon"></i></span>
                <div>
                    <h2 class="stg-content-title" id="stgHeadTitle">General</h2>
                    <p class="stg-content-desc" id="stgHeadDesc"></p>
                </div>
            </div>

            <!-- ── GENERAL ────────────────────────────────────────── -->
            <div id="tab-general" class="tab-pane active">
                <div class="tab-title">General Configuration</div>

                <div class="toggle-list" style="margin-bottom:1.4rem;">
                    <div class="toggle-row">
                        <div class="toggle-info">
                            <div class="toggle-label"><i class="bi bi-moon-stars-fill"></i> Dark Mode</div>
                            <div class="toggle-sub">Switch the whole system to a dark color scheme. Saved on this device only.</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox" data-theme-toggle>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="toggle-row">
                        <div class="toggle-info">
                            <div class="toggle-label"><i class="bi bi-volume-up-fill"></i> Voice Reminders</div>
                            <div class="toggle-sub">Reads urgent (critical) alerts aloud and repeats every 30 minutes until they are dealt with. Works on the Notifications page only. Saved on this device only.</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox" id="voiceSetting">
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                <form method="post" action="<?= base_url('settings/saveGeneral') ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>System Name</label>
                            <input type="text" name="system_name"
                                value="<?= esc($settings['system_name'] ?? '') ?>"
                                placeholder="UBRA Operational Portal">
                        </div>
                        <div class="form-group">
                            <label>University Name</label>
                            <input type="text" name="university"
                                value="<?= esc($settings['university'] ?? '') ?>"
                                placeholder="Foundation University">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Records per page</label>
                        <select name="records_per_page">
                            <?php foreach (\App\Controllers\SettingsController::RECORDS_PER_PAGE_CHOICES as $n): ?>
                                <option value="<?= $n ?>" <?= (string) ($settings['records_per_page'] ?? '10') === $n ? 'selected' : '' ?>><?= $n ?> records</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="field-hint">How many rows each list shows before the next page. It applies to every list in the system.</div>
                    </div>
                    <div class="form-group">
                        <label>Google Calendar API Key</label>
                        <input type="text" name="api_key"
                            value="<?= esc($settings['api_key'] ?? '') ?>"
                            placeholder="Enter your Google Calendar API key">
                        <div class="field-hint">Used for the Google Calendar sync. Mr. UBRA's key is set separately under AI Configuration — GPS doesn't need one, devices POST directly to this system.</div>
                    </div>
                    <button type="submit" class="btn-save">
                        Save Changes
                    </button>
                </form>
            </div>

            <?= view('settings/_pms', ['pms_tasks' => $pms_tasks, 'pms_logs' => $pms_logs, 'forecast' => $forecast]) ?>

            <!-- ── STATUSES ───────────────────────────────────────── -->
            <div id="tab-statuses" class="tab-pane">
                <?php
                // Every status in the system: what it means, whether a person or the system sets it, and what it depends on.
                $statusGroups = [
                    'Notifications' => [
                        ['Active', 'The alert still needs action.', 'System (when the alert is raised)', 'Which alert types are switched on in Settings > Notifications; the role decides which alerts a person sees.'],
                        ['Inactive', 'The alert has been verified or otherwise dealt with.', 'Person (Verify)', '—'],
                    ],
                    'Equipment' => [
                        ['Available', 'In stock and can be borrowed.', 'System (after a return)', '—'],
                        ['Borrowed', 'Out with a borrower and not yet returned.', 'System (when borrowed)', '—'],
                        ['Consumed', 'A supply item that was used up.', 'System (when issued)', 'The item\'s stock level.'],
                        ['Maintenance', 'Being repaired or serviced.', 'Person', '—'],
                        ['Disposal', 'Marked for disposal.', 'Person', '—'],
                        ['Overdue', 'Borrowed and past its return date.', 'System, worked out from the return date', 'The return date of the borrowing.'],
                    ],
                    'Vehicles' => [
                        ['GPS: Online, Offline', 'Whether the tracker is reporting.', 'System, from the GPS server', 'GPS API settings and the vehicle\'s GPS Device ID.'],
                    ],
                    'Trip tickets' => [
                        ['Submitted, Reviewed, Approved', 'Request and approval steps.', 'Person', '—'],
                        ['In Transit, Completed', 'The trip has started or finished.', 'Guard, at the gate check-in and check-out', '—'],
                        ['Rejected, Cancelled', 'The trip will not happen.', 'Person', '—'],
                    ],
                    'Work orders' => [
                        ['Pending, In Progress, Completed', 'Progress of a repair request.', 'Person', '—'],
                    ],
                    'Fire extinguishers' => [
                        ['Overdue', 'Past its next inspection date.', 'System, worked out from the date', 'The unit\'s next inspection date.'],
                    ],
                    'Archived records' => [
                        ['Archived', 'Moved to the archive; it stays there until restored.', 'Person', '—'],
                        ['Past retention', 'Archived for longer than the retention period.', 'System, worked out from the archive date', 'Archive &amp; Retention months in this page.'],
                    ],
                ];
                ?>
                <p style="margin:0 0 14px;color:var(--text);font-size:13px;max-width:680px;">A reference for every status in the system. The administrator can add, edit and delete the statuses of each module below. <strong>Set by</strong> shows whether a person or the system changes it, and <strong>Depends on</strong> shows the setting or record it follows.</p>

                <?php
                // Modules whose statuses the administrator manages. A "locked" built-in is set by the system: edit only.
                $modules = \App\Models\ModuleStatusModel::MODULES;
                $setBy = [
                    'waste|Logged' => ['System (after Weigh &amp; Log)', 'Today\'s weigh-in.'], 'waste|Pending' => ['System', 'Today\'s weigh-in.'], 'waste|Overdue' => ['System', 'The last weigh-in date.'],
                    'personnel|Active' => ['Person; people added by the FU MIS sync start as Active', 'The FU MIS sync (adds new people only).'],
                    'vehicle|Available' => ['Person, and trip tickets (when a trip ends)', 'Trip tickets.'], 'vehicle|In Use' => ['Person, and trip tickets (when a trip is approved)', 'Trip tickets.'],
                ];
                ?>
                <?php foreach ($modules as $mod => $spec):
                    $list = [];
                    $removed = [];
                    foreach ($status_builtins[$mod] as $key => $b) {
                        if ($b['deleted']) { $removed[$key] = $b['label']; continue; }
                        [$by, $dep] = $setBy["$mod|$key"] ?? ['Person', '—'];
                        $list[] = ['id' => 0, 'key' => $key, 'label' => $b['label'], 'meaning' => $b['meaning'], 'color' => '', 'by' => $by, 'dep' => $dep, 'locked' => $b['locked']];
                    }
                    foreach ($module_statuses[$mod] as $s) $list[] = ['id' => (int) $s['id'], 'key' => '', 'label' => $s['label'], 'meaning' => (string) $s['meaning'], 'color' => $s['color'], 'by' => 'Person', 'dep' => '—', 'locked' => false];
                    $word = $mod === 'condition' ? 'Condition' : 'Status';
                ?>
                <div style="margin:0 0 6px;font-weight:700;font-size:13px;color:var(--maroon-text);"><?= esc($spec['name']) ?></div>
                <div class="table-scroll" style="margin-bottom:8px;">
                    <table class="stg-table" style="width:100%;" data-no-page data-no-bulk>
                        <thead><tr><th style="width:24%;"><?= $word ?></th><th style="width:30%;">Meaning</th><th style="width:20%;">Set by</th><th>Depends on</th><?php if ($canManageStatuses): ?><th style="width:90px;">Action</th><?php endif; ?></tr></thead>
                        <tbody>
                            <?php foreach ($list as $w): ?>
                            <tr>
                                <td><?= $w['color'] ? '<span class="tt-badge ms-' . esc($w['color'], 'attr') . '">' . esc($w['label']) . '</span>' : '<strong>' . esc($w['label']) . '</strong>' ?></td>
                                <td><?= esc($w['meaning'] ?: '—') ?></td>
                                <td><?= $w['by'] ?></td>
                                <td><?= $w['dep'] ?></td>
                                <?php if ($canManageStatuses): ?>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="btn-maroon-sm" onclick="openStatusEdit(this)" data-module="<?= $mod ?>" data-id="<?= $w['id'] ?>" data-key="<?= esc($w['key'], 'attr') ?>" data-label="<?= esc($w['label'], 'attr') ?>" data-meaning="<?= esc($w['meaning'], 'attr') ?>" data-color="<?= esc($w['color'], 'attr') ?>">Edit</button>
                                        <?php if ($w['locked']): ?>
                                        <button type="button" class="btn-maroon-sm" disabled style="opacity:.45;cursor:not-allowed;" title="The system sets this status itself, so it can be renamed but not deleted.">Delete</button>
                                        <?php elseif ($w['id']): ?>
                                        <form action="<?= base_url('settings/statuses/remove/' . $w['id']) ?>" method="post" style="margin:0;" onsubmit="return confirm('Delete the status <?= esc($w['label']) ?>? This cannot be undone. Records using it go back to <?= esc($spec['default'] ?? 'the automatic status') ?>.')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-maroon-sm">Delete</button>
                                        </form>
                                        <?php else: ?>
                                        <form action="<?= base_url('settings/statuses/builtin') ?>" method="post" style="margin:0;" onsubmit="return confirm('Delete the status <?= esc($w['label']) ?>? It is removed from the choices. Records already using it keep it, and you can restore it here.')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="module" value="<?= $mod ?>">
                                            <input type="hidden" name="builtin_key" value="<?= esc($w['key'], 'attr') ?>">
                                            <button type="submit" class="btn-maroon-sm">Delete</button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($canManageStatuses): ?>
                <?php if ($removed): ?>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 8px;font-size:12px;color:var(--text);">
                    Deleted:
                    <?php foreach ($removed as $key => $label): ?>
                    <form action="<?= base_url('settings/statuses/builtin') ?>" method="post" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="module" value="<?= $mod ?>">
                        <input type="hidden" name="builtin_key" value="<?= esc($key, 'attr') ?>">
                        <input type="hidden" name="restore" value="1">
                        <button type="submit" class="btn-maroon-sm">Restore <?= esc($label) ?></button>
                    </form>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <form action="<?= base_url('settings/statuses/add') ?>" method="post" class="ms-add">
                    <?= csrf_field() ?>
                    <input type="hidden" name="module" value="<?= $mod ?>">
                    <label><?= $word ?> name<input type="text" name="label" maxlength="30" minlength="2" required></label>
                    <label>Meaning<input type="text" name="meaning" maxlength="160" placeholder="Optional" class="ms-wide"></label>
                    <label>Colour<select name="color">
                        <?php foreach (\App\Models\ModuleStatusModel::COLORS as $key => $name): ?><option value="<?= $key ?>"><?= $name ?></option><?php endforeach; ?>
                    </select></label>
                    <button type="submit" class="btn-maroon-sm">+ Add <?= $word ?></button>
                </form>
                <?php endif; ?>
                <?php endforeach; ?>

                <?php foreach ($statusGroups as $groupName => $rows): ?>
                <div style="margin:0 0 6px;font-weight:700;font-size:13px;color:var(--maroon-text);"><?= esc($groupName) ?> <span style="font-weight:400;">(automatic or approval steps)</span></div>
                <div class="table-scroll" style="margin-bottom:16px;">
                    <table class="stg-table" style="width:100%;" data-no-page data-no-bulk>
                        <thead><tr><th style="width:24%;">Status</th><th style="width:30%;">Meaning</th><th style="width:20%;">Set by</th><th>Depends on</th></tr></thead>
                        <tbody>
                            <?php foreach ($rows as [$st, $meaning, $by, $dep]): ?>
                            <tr><td><strong><?= esc($st) ?></strong></td><td><?= esc($meaning) ?></td><td><?= esc($by) ?></td><td><?= $dep === '—' ? '—' : $dep ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>

                <div style="margin:4px 0 6px;font-weight:700;font-size:13px;color:var(--maroon-text);">Settings that change what is shown</div>
                <ul style="margin:0 0 6px 18px;font-size:13px;line-height:1.7;">
                    <li><strong>Notifications &rarr; alert type switches</strong> decide which kinds of alerts appear in the Notification Center.</li>
                    <li><strong>GPS API</strong> decides whether a vehicle can show Online or Offline.</li>
                    <li><strong>Archive &amp; Retention</strong> decides when an archived record becomes past retention.</li>
                    <li><strong>General &rarr; Records per page</strong> decides how many rows each list shows.</li>
                    <li><strong>Notifications &rarr; days before replacement</strong> decides how early safety equipment alerts are raised.</li>
                </ul>
            </div>

            <!-- ── USERS ───────────────────────────────────────────── -->
            <div id="tab-users" class="tab-pane">
                <div class="tab-title-row">
                    <div class="tab-title">User Management</div>
                    <button class="btn-add-user" onclick="openAddUserModal()">
                        <i class="bi bi-person-plus-fill"></i> Add User
                    </button>
                </div>
                <table class="stg-table">
                    <thead>
                        <tr><th>Employee ID</th><th>Email</th><th>Role</th><th>Created</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" class="empty-row">No users found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <span class="user-avatar"><?= strtoupper(substr((string) (($u['email'] ?? '') !== '' ? $u['email'] : ($u['emp_id'] ?? '?')), 0, 1)) ?></span>
                                        <strong><?= esc($u['emp_id']) ?></strong>
                                    </div>
                                </td>
                                <td><?= esc($u['email'] ?? '—') ?></td>
                                <td><span class="role-badge"><?= esc($u['role'] ?? 'Staff') ?></span></td>
                                <td><?= isset($u['created_at']) ? date('M j, Y', strtotime($u['created_at'])) : '—' ?></td>
                                <td>
                                    <?php $userId = $u['department_id'] ?? null; ?>
                                    <?php if ($userId): ?>
                                        <form method="post"
                                            action="<?= base_url('settings/deleteUser/' . $userId) ?>"
                                            onsubmit="return confirm('Delete user <?= esc($u['emp_id'] ?? $u['username']) ?>?')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-delete"
                                                <?= $userId == session()->get('user_id') ? 'disabled title="Cannot delete yourself"' : '' ?>>
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="time-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ── ROLES ───────────────────────────────────────────── -->
            <div id="tab-roles" class="tab-pane">
                <div class="tab-title">Role Management</div>
                <p class="tab-desc">System roles and their access levels. Assign roles to users in the Users tab.</p>
                <?php
                $roles = [
                    ['name'=>'System Administrator','access'=>'Full system access — all modules, settings, user management','color'=>'role-admin'],
                    ['name'=>'B&G Head / Facilities Head','access'=>'Dashboard, all modules, reports, approvals, digital signatures','color'=>'role-head'],
                    ['name'=>'Maintenance Technician','access'=>'Maintenance module, asset inspection, task completion logging','color'=>'role-tech'],
                    ['name'=>'Motorpool Driver','access'=>'Vehicle assignments, pre-trip inspection checklist','color'=>'role-driver'],
                    ['name'=>'Janitorial Staff','access'=>'Daily task checklists, work evaluation view','color'=>'role-jan'],
                    ['name'=>'Borrower (Faculty/Staff)','access'=>'Asset borrowing, borrow history','color'=>'role-borrower'],
                ];
                foreach ($roles as $r):
                ?>
                <div class="role-card">
                    <div class="role-name-wrap">
                        <span class="role-dot <?= $r['color'] ?>"></span>
                        <strong><?= $r['name'] ?></strong>
                    </div>
                    <div class="role-access"><?= $r['access'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- ── PERMISSIONS ─────────────────────────────────────── -->
            <div id="tab-permissions" class="tab-pane">
                <div class="tab-title">Category Permissions</div>
                <p class="tab-desc">Which roles can access each module. Read-only reference — enforced at controller level.</p>
                <?php
                $perms = [
                    ['module'=>'Dashboard',       'roles'=>['Admin','B&G Head','All Roles']],
                    ['module'=>'Asset Management','roles'=>['Admin','B&G Head','Borrower']],
                    ['module'=>'Vehicle Mgmt',    'roles'=>['Admin','B&G Head','Driver']],
                    ['module'=>'GPS Tracker',     'roles'=>['Admin','B&G Head']],
                    ['module'=>'Maintenance',     'roles'=>['Admin','B&G Head','Technician']],
                    ['module'=>'Janitorial',      'roles'=>['Admin','B&G Head','Janitorial Staff']],
                    ['module'=>'Notifications',   'roles'=>['Admin','B&G Head','All Roles']],
                    ['module'=>'Reports',         'roles'=>['Admin','B&G Head']],
                    ['module'=>'Settings',        'roles'=>['Admin']],
                ];
                foreach ($perms as $p):
                ?>
                <div class="perm-row">
                    <div class="perm-module"><?= $p['module'] ?></div>
                    <div class="perm-roles">
                        <?php foreach ($p['roles'] as $r): ?>
                            <span class="perm-chip"><?= $r ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- ── EMAIL SETTINGS ──────────────────────────────────── -->
            <div id="tab-email" class="tab-pane">
                <div class="tab-title">Email Settings (PHPMailer + Gmail SMTP)</div>
                <form method="post" action="<?= base_url('settings/saveEmail') ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>SMTP Host</label>
                            <input type="text" name="smtp_host" value="<?= esc($settings['smtp_host'] ?? '') ?>" placeholder="smtp.gmail.com">
                        </div>
                        <div class="form-group">
                            <label>SMTP Port</label>
                            <input type="number" name="smtp_port" value="<?= esc($settings['smtp_port'] ?? '') ?>" placeholder="587">
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Gmail Address (SMTP Username)</label>
                            <input type="email" name="smtp_user" value="<?= esc($settings['smtp_user'] ?? '') ?>" placeholder="youremail@gmail.com">
                        </div>
                        <div class="form-group">
                            <label>App Password</label>
                            <input type="password" name="smtp_pass" placeholder="Leave blank to keep current">
                            <div class="field-hint">Use a Gmail App Password, not your regular Gmail password.</div>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>From Email</label>
                            <input type="email" name="smtp_from" value="<?= esc($settings['smtp_from'] ?? '') ?>" placeholder="noreply@foundation.edu.ph">
                        </div>
                        <div class="form-group">
                            <label>From Name</label>
                            <input type="text" name="smtp_name" value="<?= esc($settings['smtp_name'] ?? '') ?>" placeholder="UBRA System">
                        </div>
                    </div>
                    <button type="submit" class="btn-save">
                        <i class="bi bi-floppy-fill"></i> Save Email Settings
                    </button>
                </form>
            </div>

            <!-- ── NOTIFICATION SETTINGS ───────────────────────────── -->
            <div id="tab-notifications" class="tab-pane">
                <div class="tab-title">Notification Settings</div>
                <form method="post" action="<?= base_url('settings/saveNotifications') ?>">
                    <?= csrf_field() ?>
                    <div class="toggle-list">
                        <?php
                        $toggles = [
                            ['key'=>'notif_replacement','label'=>'Replacement Alerts',       'sub'=>'Fire extinguishers, smoke detectors and other safety equipment that is expired or near its replacement date'],
                            ['key'=>'notif_maintenance','label'=>'Maintenance Alerts',      'sub'=>'Aircon cleaning, fire extinguisher expiry, motor pool work orders and vehicle service'],
                            ['key'=>'notif_vehicle',    'label'=>'Vehicle Alerts',           'sub'=>'Vehicle inspection and expiry, trip ticket requests and assignments, travel reminders'],
                            ['key'=>'notif_janitorial', 'label'=>'Janitorial Alerts',        'sub'=>'Cleaning assignments and schedules, low supplies stock'],
                            ['key'=>'notif_asset',      'label'=>'Borrowed Equipment Alerts','sub'=>'Equipment and sports gear that is borrowed, due soon or overdue'],
                        ];
                        foreach ($toggles as $t):
                            $on = ($settings[$t['key']] ?? '1') === '1';
                        ?>
                        <div class="toggle-row">
                            <div class="toggle-info">
                                <div class="toggle-label"><?= $t['label'] ?></div>
                                <div class="toggle-sub"><?= $t['sub'] ?></div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="<?= $t['key'] ?>" value="1" <?= $on ? 'checked' : '' ?>>
                                <span class="slider"></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-group" style="margin-top:1.2rem;max-width:360px;">
                        <label>Warn me this many days before replacement</label>
                        <input type="number" name="replace_alert_days" value="<?= esc($settings['replace_alert_days'] ?? '30') ?>" min="1" max="365" required>
                        <div class="field-hint">Used for safety equipment replacement dates and fire extinguisher inspection or refill dates.</div>
                    </div>
                    <button type="submit" class="btn-save">
                        <i class="bi bi-floppy-fill"></i> Save Notification Settings
                    </button>
                </form>
            </div>

            <!-- ── GOOGLE CALENDAR ─────────────────────────────────── -->
            <div id="tab-google" class="tab-pane">
                <div class="tab-title">Google Calendar Integration</div>
                <div class="integration-card">
                    <div class="int-icon"><i class="bi bi-calendar3" style="color:var(--info)"></i></div>
                    <div class="int-body">
                        <div class="int-name">Google Calendar API</div>
                        <div class="int-status connected"><i class="bi bi-circle-fill"></i> Connected</div>
                        <div class="int-desc">Maintenance events and cleaning cycles automatically sync to the shared B&G Google Calendar. Events update in real time when schedules change.</div>
                    </div>
                </div>
                <form method="post" action="<?= base_url('settings/saveGeneral') ?>">
                    <?= csrf_field() ?>
                    <div class="form-group" style="max-width:480px;margin-top:1.2rem;">
                        <label>Google Calendar API Key / OAuth Client ID</label>
                        <input type="text" name="api_key" value="<?= esc($settings['api_key'] ?? '') ?>" placeholder="Enter your Google Calendar API key">
                        <div class="field-hint">Set up at <strong>console.cloud.google.com</strong> → APIs & Services → Credentials.</div>
                    </div>
                    <button type="submit" class="btn-save">
                        Save Changes
                    </button>
                </form>
                <div class="int-note">
                    <i class="bi bi-info-circle"></i>
                    Confirmed with B&G staff that Google Calendar is already used for scheduling. UBRA builds on this habit by automatically syncing all events.
                </div>
            </div>

            <?php if ($canSyncMis): ?>
            <!-- ── FU MIS SYNC ─────────────────────────────────────── -->
            <div id="tab-mis" class="tab-pane">
                <div class="tab-title">FU MIS Sync</div>
                <div class="integration-card">
                    <div class="int-icon"><i class="bi bi-people-fill" style="color:var(--maroon)"></i></div>
                    <div class="int-body">
                        <div class="int-name">Personnel from the FU MIS</div>
                        <div class="int-status" id="misSyncStatus" style="color:<?= !empty($misSync['fresh']) ? '#2e7d32' : '#b26a00' ?>"><i class="bi <?= !empty($misSync['fresh']) ? 'bi-check-circle-fill' : 'bi-exclamation-circle' ?>"></i> <span id="misSyncText"><?= esc($misSync['text']) ?></span></div>
                        <div class="int-desc">Adds new employees and updates names, positions and departments in Personnel Management. Nobody is archived by a sync.</div>
                    </div>
                </div>
                <form action="<?= site_url('personnel/sync-mis') ?>" method="post" onsubmit="syncWithMis(this); return false;" style="margin-top:1rem;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-maroon-sm"><i class="bi bi-arrow-repeat"></i> Sync with FU MIS</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- ── GPS API ─────────────────────────────────────────── -->
            <div id="tab-gps" class="tab-pane">
                <div class="tab-title">GPS API Configuration</div>
                <div class="integration-card">
                    <div class="int-icon"><i class="bi bi-broadcast" style="color:var(--success)"></i></div>
                    <div class="int-body">
                        <div class="int-name">GPS Connection</div>
                        <div class="int-status connected"><i class="bi bi-circle-fill"></i> Connected</div>
                        <div class="int-desc">Real-time vehicle GPS tracking. Devices POST to <code><?= base_url('gps/logPing') ?></code> on each ping.</div>
                    </div>
                </div>
                <div class="int-note" style="margin-top:1rem;">
                    <i class="bi bi-info-circle"></i>
                    GPS devices must be fitted on official vehicles and configured to POST to the endpoint above. Signal data is stored in <code>gps_logs</code> and displayed on the GPS Tracker page. No API key is needed here — devices push directly to this system rather than this system calling out to one.
                </div>
                <div class="code-block">
                    <div class="code-label">GPS Device POST Endpoint</div>
                    <code><?= base_url('gps/logPing') ?></code><br>
                    <code>POST fields: vehicle_id, latitude, longitude, speed, signal, last_location, device_id</code>
                </div>
            </div>

            <!-- ── AI CONFIGURATION ────────────────────────────────── -->
            <div id="tab-ai" class="tab-pane">
                <div class="tab-title">AI Configuration (Mr. UBRA)</div>
                <div class="integration-card">
                    <div class="int-icon ubra-ai-icon">U</div>
                    <div class="int-body">
                        <div class="int-name">Mr. UBRA — Intelligent Operations Assistant</div>
                        <div class="int-status connected"><i class="bi bi-circle-fill"></i> Active</div>
                        <div class="int-desc">Mr. UBRA provides AI-powered operational insights, smart scheduling suggestions, dispatch recommendations, and automated report summaries across all modules.</div>
                    </div>
                </div>
                <form method="post" action="<?= base_url('settings/saveAI') ?>">
                    <?= csrf_field() ?>
                    <div class="form-group" style="max-width:480px;margin-top:1.2rem;">
                        <label>AI API Key</label>
                        <input type="text" name="ai_api_key" value="<?= esc($settings['ai_api_key'] ?? '') ?>" placeholder="sk-ant-... or gsk_... or sk-or-... or AIzaSy...">
                        <div class="field-hint">Powers Mr. UBRA's responses. Provider is auto-detected from the key: <strong>Anthropic</strong> (console.anthropic.com, starts with <code>sk-ant-</code>, paid), <strong>Groq</strong> (console.groq.com, starts with <code>gsk_</code>, free tier), <strong>OpenRouter</strong> (openrouter.ai/keys, starts with <code>sk-or-</code>, has free models), or <strong>Gemini</strong> (aistudio.google.com/apikey, starts with <code>AIzaSy</code>, free tier). Kept separate from the Google Calendar key on the General tab.</div>
                    </div>
                    <button type="submit" class="btn-save">
                        Save Changes
                    </button>
                </form>
                <div class="int-note" style="margin-top:1rem;">
                    <i class="bi bi-robot"></i>
                    Mr. UBRA supports Anthropic Claude, Groq, OpenRouter, or Gemini. The AI sidebar panel appears on Dashboard, Personnel, Calendar, Notifications, Reports, GPS Tracker, and Vehicle Management.
                </div>
            </div>

            <!-- ── SECURITY ────────────────────────────────────────── -->
            <div id="tab-security" class="tab-pane">
                <div class="tab-title">Security Configuration</div>
                <div class="security-grid">
                    <?php
                    $secItems = [
                        ['icon'=>'bi-lock-fill',        'label'=>'Password Hashing',    'value'=>'bcrypt via password_hash()',   'status'=>'active'],
                        ['icon'=>'bi-shield-fill-check', 'label'=>'Session Security',   'value'=>'30-minute timeout, IP-bound', 'status'=>'active'],
                        ['icon'=>'bi-database-fill-lock','label'=>'SQL Injection',      'value'=>'PDO prepared statements',     'status'=>'active'],
                        ['icon'=>'bi-filetype-html',     'label'=>'XSS Prevention',     'value'=>'server-side input sanitization','status'=>'active'],
                        ['icon'=>'bi-person-lock',       'label'=>'Role-Based Access',  'value'=>'controller-level enforcement','status'=>'active'],
                        ['icon'=>'bi-pencil-fill',     'label'=>'Append-Only Records','value'=>'approved records are locked', 'status'=>'active'],
                        ['icon'=>'bi-pen-fill',          'label'=>'Digital Signatures', 'value'=>'Canvas + hash + timestamp',   'status'=>'active'],
                        ['icon'=>'bi-journal-check',     'label'=>'Activity Logging',   'value'=>'user + IP + timestamp',       'status'=>'active'],
                        ['icon'=>'bi-image',             'label'=>'Media Upload Validation','value'=>'MIME-type checked server-side','status'=>'active'],
                        ['icon'=>'bi-lock-fill',         'label'=>'HTTPS / TLS',        'value'=>'All traffic encrypted',       'status'=>'active'],
                    ];
                    foreach ($secItems as $s):
                    ?>
                    <div class="sec-item">
                        <i class="bi <?= $s['icon'] ?> sec-icon"></i>
                        <div class="sec-body">
                            <div class="sec-label"><?= $s['label'] ?></div>
                            <div class="sec-value"><?= $s['value'] ?></div>
                        </div>
                        <span class="sec-status <?= $s['status'] ?>"><i class="bi bi-check-circle-fill"></i></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ── ARCHIVE & RETENTION ────────────────────────────── -->
            <?php if ($canManageArchive): ?>
            <div id="tab-archive" class="tab-pane">
                <div class="tab-title">Archive &amp; Retention</div>
                <p style="margin:0 0 14px;color:var(--text);font-size:13px;max-width:560px;">Archived records stay in the archive; nothing is deleted. After the number of months set for each department, an archived record is marked <strong>past retention</strong> so it can be reviewed. It can still be restored at any time.</p>
                <form method="post" action="<?= base_url('records/retention') ?>" id="retForm" style="max-width:560px;">
                    <?= csrf_field() ?>
                    <?php foreach ($retentionByDept as $dept => $months): $slug2 = \App\Libraries\DepartmentScope::CATEGORIES[$dept]['slug']; $due = (int) ($expiredByDept[$dept] ?? 0); ?>
                    <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid rgba(0,0,0,.08);">
                        <label for="ret_<?= esc($slug2) ?>" style="flex:1;font-weight:600;margin:0;"><?= esc($dept) ?></label>
                        <input type="number" id="ret_<?= esc($slug2) ?>" name="months[<?= esc($slug2) ?>]" min="1" max="120" value="<?= (int) $months ?>" style="width:76px;padding:6px 8px;border:1px solid rgba(0,0,0,.2);border-radius:8px;text-align:center;font-weight:600;">
                        <span style="font-size:13px;color:var(--text);width:62px;">month(s)</span>
                        <span style="font-size:11px;font-weight:600;padding:3px 10px;border-radius:999px;white-space:nowrap;<?= $due > 0 ? 'background:#fdecea;color:#c62828;' : 'background:#e8f5e9;color:#2e7d32;' ?>"><?= $due > 0 ? $due . ' past retention' : 'None past retention' ?></span>
                    </div>
                    <?php endforeach; ?>
                </form>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:16px;">
                    <button type="submit" form="retForm" class="btn-save"><i class="bi bi-check2-circle"></i> Save retention</button>
                </div>
                <p style="margin:10px 0 0;font-size:12px;color:var(--text);">Archive and restore records from the Reports page.</p>
            </div>
            <?php endif; ?>

            <!-- ── AUDIT LOGS ──────────────────────────────────────── -->
            <div id="tab-audit" class="tab-pane">
                <div class="tab-title">Audit Log</div>
                <div class="table-scroll">
                    <table class="stg-table">
                        <thead>
                            <tr><th>Category</th><th>Activity</th><th>Date &amp; Time</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr><td colspan="3" class="empty-row">No activity logged yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><span class="log-action"><?= esc($log['module'] ?? '—') ?></span></td>
                                    <td class="log-desc"><?= esc($log['action'] ?? '—') ?></td>
                                    <td>
                                        <?php if (!empty($log['logged_at'])): ?>
                                            <?= date('M j, Y', strtotime($log['logged_at'])) ?>
                                            <span class="time-muted"><?= date('h:i A', strtotime($log['logged_at'])) ?></span>
                                        <?php else: ?>
                                            <span class="time-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div><!-- end stg-content -->

    </div><!-- end stg-body -->
</div>

<!-- ── ADD USER MODAL ──────────────────────────────────────────── -->
<?php if ($canManageStatuses): ?>
<div id="editStatusModal" class="modal-overlay" style="display:none;">
    <div class="modal-box modal-sm">
        <div class="modal-header">
            <h3><i class="bi bi-tags-fill"></i> Edit Status</h3>
            <button type="button" class="modal-close" onclick="closeStatusEdit()"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="post" action="<?= base_url('settings/statuses/update') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="module" id="editStatusModule">
            <input type="hidden" name="id" id="editStatusId">
            <input type="hidden" name="builtin_key" id="editStatusKey">
            <div class="modal-body">
                <div class="form-group">
                    <label>Status name <span class="req">*</span></label>
                    <input type="text" name="label" id="editStatusLabel" minlength="2" maxlength="30" required>
                </div>
                <div class="form-group">
                    <label>Meaning</label>
                    <input type="text" name="meaning" id="editStatusMeaning" maxlength="160">
                </div>
                <div class="form-group" id="editStatusColorRow">
                    <label>Colour</label>
                    <select name="color" id="editStatusColor">
                        <?php foreach (\App\Models\ModuleStatusModel::COLORS as $key => $name): ?><option value="<?= $key ?>"><?= $name ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;">
                    <button type="button" class="btn-cancel" onclick="closeStatusEdit()">Cancel</button>
                    <button type="submit" class="btn-maroon-sm">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div id="addUserModal" class="modal-overlay" style="display:none;">
    <div class="modal-box modal-sm">
        <div class="modal-header">
            <h3><i class="bi bi-person-plus-fill"></i> Add New User</h3>
            <button class="modal-close" onclick="closeAddUserModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="post" action="<?= base_url('settings/addUser') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label>Employee ID <span class="req">*</span></label>
                    <input type="text" name="emp_id" id="addUserEmpId" placeholder="e.g. 204127" required>
                    <small id="addUserMisHint" class="mis-lookup-hint" aria-live="polite">Type the FU ID number to fill in the name from FU MIS.</small>
                </div>
                <div class="form-group">
                    <label>Full Name <span class="req">*</span></label>
                    <input type="text" name="full_name" id="addUserFullName" placeholder="e.g. Juan Dela Cruz" required>
                </div>
                <div class="form-group">
                    <label>Email <span class="req">*</span></label>
                    <input type="email" name="email" id="addUserEmail" placeholder="e.g. juan.delacruz@foundationu.com" required>
                    <small id="addUserEmailHint" class="mis-lookup-hint" aria-live="polite"></small>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" required>
                        <option value="" disabled selected>Select a role</option>
                        <?php foreach (\App\Controllers\SettingsController::ROLE_OPTIONS as $roleValue => $roleLabel): ?>
                        <option value="<?= esc($roleValue, 'attr') ?>"><?= esc($roleLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Password <span class="opt">(optional)</span></label>
                    <input type="password" name="password" placeholder="Leave blank to use their FU password" autocomplete="new-password">
                    <small class="mis-lookup-hint">Leave this blank and the person signs in with their FU password. Only set one for accounts that can't use FU MIS (minimum 8 characters).</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeAddUserModal()">Cancel</button>
                <button type="submit" class="btn-save"><i class="bi bi-person-plus-fill"></i> Create User</button>
            </div>
        </form>
    </div>
</div>

<script>
// Voice reminders switch (read by the Notifications page)
(function () {
    const box = document.getElementById('voiceSetting');
    if (!box) return;
    try { box.checked = localStorage.getItem('fu_voice') === '1'; } catch (e) {}
    box.addEventListener('change', () => {
        try { localStorage.setItem('fu_voice', box.checked ? '1' : '0'); } catch (e) {}
        if ('speechSynthesis' in window) {
            speechSynthesis.cancel();
            if (box.checked) speechSynthesis.speak(new SpeechSynthesisUtterance('Voice reminders are on.'));
        }
    });
})();
// ── Tab switching ──────────────────────────────────────────────
const STG_META = {
    general:       ['General', 'Appearance, voice reminders and the names shown across the system.'],
    users:         ['Users', 'Everyone who can sign in, and the role each person has.'],
    roles:         ['Roles', 'System roles and their access levels. Assign roles to users in the Users section.'],
    permissions:   ['Permissions', 'Which roles can open each module. Read-only reference; enforced by the system.'],
    email:         ['Email', 'Outgoing mail through Gmail SMTP (PHPMailer).'],
    notifications: ['Notifications', 'Choose which kinds of alerts appear in the Notification Center.'],
    google:        ['Google Calendar', 'Sync maintenance events and cleaning cycles to the shared calendar.'],
    gps:           ['GPS API', 'Connection settings for the vehicle trackers.'],
    ai:            ['AI Configuration', 'Settings for Mr. UBRA, the operations assistant.'],
    security:      ['Security', 'How accounts, sessions and records are protected.'],
    audit:         ['Audit Logs', 'A trail of what happened in the system and when.'],
    archive:       ['Archive & Retention', 'Archived records stay in the archive. This sets when they are marked past retention.'],
    mis:           ['FU MIS Sync', 'Bring the personnel list up to date with the university records.'],
    pms:           ['Preventive Maintenance (PMS)', 'Recurring maintenance tasks, when they are due and what has been done.'],
    statuses:      ['Statuses', 'What each status means, who sets it, and which settings it depends on.'],
};
function switchTab(id) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.stg-nav-btn').forEach(b => b.classList.remove('active'));
    const pane = document.getElementById('tab-' + id);
    if (pane) pane.classList.add('active');
    const btn = document.querySelector(`.stg-nav-btn[data-tab="${id}"]`);
    if (btn) {
        btn.classList.add('active');
        document.getElementById('stgHeadIcon').className = 'bi ' + btn.dataset.icon;
    }
    const m = STG_META[id] || [btn ? btn.dataset.label : '', ''];
    document.getElementById('stgHeadTitle').textContent = m[0];
    document.getElementById('stgHeadDesc').textContent = m[1];
    history.replaceState(null, '', '#' + id);
}

// ── Search the settings list ─────────────────────────────────────
document.getElementById('stgSearch')?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('.stg-nav-group').forEach(g => {
        let any = 0;
        g.querySelectorAll('.stg-nav-btn').forEach(b => {
            const hit = !q || b.dataset.label.toLowerCase().includes(q) || (STG_META[b.dataset.tab] || ['', ''])[1].toLowerCase().includes(q);
            b.style.display = hit ? '' : 'none';
            if (hit) any++;
        });
        g.style.display = any ? '' : 'none';
        shown += any;
    });
    document.getElementById('stgNavEmpty').style.display = shown ? 'none' : '';
});

// Restore tab from URL hash
const hash = location.hash.replace('#','');
if (hash) switchTab(hash);
else       switchTab('general');

// ── FU MIS sync: runs in the background and shows the answer here ──
async function syncWithMis(form) {
    const btn = form.querySelector('button');
    const label = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Syncing...';
    try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (data.ok && data.syncText) {
            document.getElementById('misSyncText').textContent = data.syncText;
            const st = document.getElementById('misSyncStatus');
            st.style.color = data.syncFresh ? '#2e7d32' : '#b26a00';
            st.querySelector('i').className = 'bi ' + (data.syncFresh ? 'bi-check-circle-fill' : 'bi-exclamation-circle');
        }
        uiToast(data.message || 'FU MIS sync failed.', !data.ok);
    } catch (e) {
        uiToast('Could not sync. Check your connection and try again.', true);
    }
    btn.disabled = false;
    btn.innerHTML = label;
}

// ── Modal helpers ──────────────────────────────────────────────
function openStatusEdit(btn) {
    const d = btn.dataset;
    document.getElementById('editStatusModule').value = d.module;
    document.getElementById('editStatusId').value = d.id;
    document.getElementById('editStatusKey').value = d.key;
    document.getElementById('editStatusLabel').value = d.label;
    document.getElementById('editStatusMeaning').value = d.meaning;
    document.getElementById('editStatusColor').value = d.color || 'blue';
    document.getElementById('editStatusColorRow').style.display = d.key ? 'none' : ''; // built-in colours are fixed
    document.getElementById('editStatusModal').style.display = 'flex';
}
function closeStatusEdit() { document.getElementById('editStatusModal').style.display = 'none'; }
function openAddUserModal()  { document.getElementById('addUserModal').style.display = 'flex'; }

// Add User: look the employee ID up in FU MIS and fill in the full name.
(function () {
  const idInput    = document.getElementById('addUserEmpId');
  const nameInput  = document.getElementById('addUserFullName');
  const emailInput = document.getElementById('addUserEmail');
  const hint       = document.getElementById('addUserMisHint');
  const emailHint  = document.getElementById('addUserEmailHint');
  if (!idInput || !nameInput || !hint) return;

  // FU addresses follow first names joined + "." + last name @foundationu.com
  // (e.g. maisietherese.tigmo@foundationu.com). FU MIS has no email field, so
  // this is only a suggestion; the admin should confirm it.
  const FU_EMAIL_DOMAIN = 'foundationu.com';
  let suggestedEmail = '';
  const emailPart = text => String(text || '')
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')       // Añar -> Anar
    .toLowerCase()
    .replace(/\b(jr|sr|ii|iii|iv)\b\.?/g, '')              // drop name suffixes
    .replace(/[^a-z]/g, '');                                // spaces, dots, hyphens
  function suggestEmail(emp) {
    if (!emailInput) return;
    const first = emailPart(emp.first_name), last = emailPart(emp.last_name);
    if (!first || !last) return;
    // Only replace an address the admin hasn't typed themselves.
    if (emailInput.value.trim() !== '' && emailInput.value.trim() !== suggestedEmail) return;
    suggestedEmail = first + '.' + last + '@' + FU_EMAIL_DOMAIN;
    emailInput.value = suggestedEmail;
    emailHint.className = 'mis-lookup-hint';
    emailHint.textContent = 'Suggested from the name. Please confirm this is their actual FU email.';
  }
  if (emailInput) {
    emailInput.addEventListener('input', () => { if (emailInput.value.trim() !== suggestedEmail) emailHint.textContent = ''; });
  }

  let lastLookedUp = '';
  const setHint = (text, tone) => { hint.textContent = text; hint.className = 'mis-lookup-hint' + (tone ? ' is-' + tone : ''); };

  async function lookUp() {
    const id = idInput.value.trim();
    if (id === '' || id === lastLookedUp) return;
    lastLookedUp = id;

    setHint('Checking FU MIS...');
    try {
      const res  = await fetch('<?= base_url('personnel/mis-lookup') ?>?employee_id=' + encodeURIComponent(id));
      const data = await res.json();
      if (id !== idInput.value.trim()) return; // the ID changed while waiting
      if (!res.ok) {
        setHint((data.error || 'FU MIS lookup failed.') + ' You can type the name manually.', 'error');
        return;
      }
      const emp = data.employee;
      nameInput.value = emp.full_name;
      suggestEmail(emp);
      setHint('Found in FU MIS: ' + [emp.position, emp.department_name].filter(Boolean).join(', ') + '.', 'ok');
    } catch (e) {
      setHint('Could not reach FU MIS. You can type the name manually.', 'error');
    }
  }

  idInput.addEventListener('blur', lookUp);
  idInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); lookUp(); } });
  idInput.addEventListener('input', () => { if (idInput.value.trim() !== lastLookedUp) setHint('Type the FU ID number to fill in the name from FU MIS.'); });
})();
function closeAddUserModal() { document.getElementById('addUserModal').style.display = 'none'; }

document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.style.display = 'none'; });
});

setTimeout(() => {
    document.querySelectorAll('.flash').forEach(el => el.style.opacity = '0');
}, 4000);
</script>

<?= $this->endSection() ?>