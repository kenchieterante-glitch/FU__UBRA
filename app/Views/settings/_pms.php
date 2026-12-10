<?php
$isAdmin = strtolower((string) session()->get('role')) === 'administrator';
$units = \App\Controllers\PmsController::UNITS;
$day = fn($d) => $d ? date('M d, Y', strtotime($d)) : '—';
$today = date('Y-m-d');
?>
<div id="tab-pms" class="tab-pane">
    <p style="margin:0 0 14px;color:var(--text);font-size:13px;max-width:680px;">Recurring maintenance tasks. A notification is raised before each one is due; press <strong>Mark Done</strong> and the next date is set for you.</p>

    <?php if ($forecast): ?>
    <div style="margin:0 0 6px;font-weight:700;font-size:13px;color:var(--maroon-text);"><i class="bi bi-robot"></i> Prediction &amp; Analysis — replaceable equipment</div>
    <div class="pms-boxes">
        <div><strong><?= (int) $forecast['expired'] ?></strong><span>Expired now</span></div>
        <div><strong><?= (int) $forecast['within_30_days'] ?></strong><span>Expiring in 30 days</span></div>
        <div><strong><?= (int) $forecast['within_90_days'] ?></strong><span>Expiring in 90 days</span></div>
        <div><strong><?= (int) $forecast['within_12_months'] ?></strong><span>Expiring in 12 months</span></div>
    </div>
    <p style="margin:0 0 4px;font-size:13px;"><strong>Coming months:</strong>
        <?= esc(implode(' · ', array_map(fn($m, $n) => date('M Y', strtotime($m . '-01')) . ': ' . $n, array_keys($forecast['upcoming_by_month']), $forecast['upcoming_by_month']))) ?></p>
    <?php if ($forecast['recommendations']): ?>
    <ul style="margin:6px 0 10px 18px;font-size:13px;line-height:1.7;">
        <?php foreach ($forecast['recommendations'] as $tip): ?><li><?= esc($tip) ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <button type="button" class="btn-maroon-sm" id="pmsAnalyze" onclick="analyzePms(this)"><i class="bi bi-robot"></i> Analyze with Mr. UBRA</button>
    <div id="pmsAnalysis" class="pms-analysis" style="display:none;"></div>
    <div style="height:18px;"></div>
    <?php endif; ?>
    <?php if ($isAdmin): ?>
    <form action="<?= base_url('settings/pms/save') ?>" method="post" class="ms-add">
        <?= csrf_field() ?>
        <label>Task<input type="text" name="title" maxlength="100" required placeholder="e.g. Check fire extinguishers"></label>
        <label>Where / Equipment<input type="text" name="area" maxlength="150" placeholder="Optional"></label>
        <label>Every<input type="number" name="every_count" value="1" min="1" max="99" required style="width:70px;"></label>
        <label>&nbsp;<select name="every_unit"><?php foreach ($units as $k => $n): ?><option value="<?= $k ?>"<?= $k === 'month' ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label>
        <label>Next due<input type="date" name="next_due" required></label>
        <label>Remind (days before)<input type="number" name="remind_days" value="7" min="0" max="365" style="width:90px;"></label>
        <label>Assigned to<input type="text" name="assigned_to" maxlength="120" placeholder="Optional"></label>
        <button type="submit" class="btn-maroon-sm">+ Add Task</button>
    </form>
    <?php endif; ?>

    <div class="table-scroll" style="margin-bottom:18px;">
        <table class="stg-table" style="width:100%;" data-no-bulk>
            <thead><tr><th>Task</th><th>Where</th><th>Repeats</th><th>Next Due</th><th>Assigned To</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($pms_tasks as $t): $late = $t['next_due'] < $today; ?>
                <tr>
                    <td><strong><?= esc($t['title']) ?></strong></td>
                    <td><?= esc($t['area'] ?: '—') ?></td>
                    <td>Every <?= (int) $t['every_count'] ?> <?= esc($t['every_unit']) ?><?= $t['every_count'] > 1 ? 's' : '' ?></td>
                    <td><?= $day($t['next_due']) ?><?= $late ? ' <strong style="color:#c62828">(overdue)</strong>' : '' ?></td>
                    <td><?= esc($t['assigned_to'] ?: '—') ?></td>
                    <td>
                        <div class="action-buttons">
                            <button type="button" class="btn-maroon-sm" onclick="openPmsDone(<?= (int) $t['id'] ?>, this)" data-title="<?= esc($t['title'], 'attr') ?>">Mark Done</button>
                            <?php if ($isAdmin): ?>
                            <button type="button" class="btn-maroon-sm" onclick="openPmsEdit(this)" data-task="<?= esc(json_encode($t), 'attr') ?>">Edit</button>
                            <form action="<?= base_url('settings/pms/delete/' . (int) $t['id']) ?>" method="post" style="margin:0;" onsubmit="return confirm('Delete this task? Its history is kept.')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-maroon-sm">Delete</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$pms_tasks): ?><tr><td colspan="6">No tasks yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <div style="margin:0 0 6px;font-weight:700;font-size:13px;color:var(--maroon-text);">History</div>
    <div class="table-scroll">
        <table class="stg-table" style="width:100%;" data-no-bulk>
            <thead><tr><th>Date Done</th><th>Task</th><th>Where</th><th>Was Due</th><th>Done By</th><th>Notes</th></tr></thead>
            <tbody>
                <?php foreach ($pms_logs as $l): ?>
                <tr><td><?= $day($l['done_on']) ?></td><td><?= esc($l['title']) ?></td><td><?= esc($l['area'] ?: '—') ?></td><td><?= $day($l['due_on']) ?></td><td><?= esc($l['done_by'] ?? '—') ?></td><td><?= esc($l['notes'] ?: '—') ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$pms_logs): ?><tr><td colspan="6">Nothing marked done yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="pmsDoneModal" class="modal-overlay" style="display:none;">
    <div class="modal-box modal-sm">
        <div class="modal-header"><h3>Mark Done</h3><button type="button" class="modal-close" onclick="this.closest('.modal-overlay').style.display='none'"><i class="bi bi-x-lg"></i></button></div>
        <form method="post" id="pmsDoneForm">
            <?= csrf_field() ?>
            <div class="modal-body">
                <p id="pmsDoneName" style="margin:0 0 10px;font-weight:700;"></p>
                <div class="form-group"><label>Date done <span class="req">*</span></label><input type="date" name="done_on" value="<?= $today ?>" max="<?= $today ?>" required></div>
                <div class="form-group"><label>Notes</label><input type="text" name="notes" maxlength="255" placeholder="Optional"></div>
                <div style="display:flex;justify-content:flex-end;"><button type="submit" class="btn-maroon-sm">Save</button></div>
            </div>
        </form>
    </div>
</div>

<?php if ($isAdmin): ?>
<div id="pmsEditModal" class="modal-overlay" style="display:none;">
    <div class="modal-box modal-sm">
        <div class="modal-header"><h3>Edit Task</h3><button type="button" class="modal-close" onclick="this.closest('.modal-overlay').style.display='none'"><i class="bi bi-x-lg"></i></button></div>
        <form method="post" action="<?= base_url('settings/pms/save') ?>" id="pmsEditForm">
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-body">
                <div class="form-group"><label>Task <span class="req">*</span></label><input type="text" name="title" maxlength="100" required></div>
                <div class="form-group"><label>Where / Equipment</label><input type="text" name="area" maxlength="150"></div>
                <div class="form-group"><label>Every</label><input type="number" name="every_count" min="1" max="99" required></div>
                <div class="form-group"><label>Unit</label><select name="every_unit"><?php foreach ($units as $k => $n): ?><option value="<?= $k ?>"><?= $n ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Next due <span class="req">*</span></label><input type="date" name="next_due" required></div>
                <div class="form-group"><label>Remind (days before)</label><input type="number" name="remind_days" min="0" max="365"></div>
                <div class="form-group"><label>Assigned to</label><input type="text" name="assigned_to" maxlength="120"></div>
                <div style="display:flex;justify-content:flex-end;"><button type="submit" class="btn-maroon-sm">Save Changes</button></div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
async function analyzePms(btn) {
    const box = document.getElementById('pmsAnalysis'), label = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-robot"></i> Mr. UBRA is analyzing…';
    try {
        const res = await fetch('<?= base_url('settings/pms/analyze') ?>', { method: 'POST', headers: csrfHeaders() });
        const data = await res.json();
        const safe = String(data.reply || data.error || 'Something went wrong.').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        box.innerHTML = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/^#{1,3} (.+)$/gm, '<strong>$1</strong>');
    } catch (e) {
        box.textContent = 'Could not reach the server. Try again.';
    }
    box.style.display = 'block';
    btn.disabled = false;
    btn.innerHTML = label;
}
function openPmsDone(id, btn) {
    document.getElementById('pmsDoneForm').action = '<?= base_url('settings/pms/done') ?>/' + id;
    document.getElementById('pmsDoneName').textContent = btn.dataset.title;
    document.getElementById('pmsDoneModal').style.display = 'flex';
}
function openPmsEdit(btn) {
    const task = JSON.parse(btn.dataset.task), form = document.getElementById('pmsEditForm');
    ['id', 'title', 'area', 'every_count', 'every_unit', 'next_due', 'remind_days', 'assigned_to'].forEach(k => { form.elements.namedItem(k).value = task[k] ?? ''; });
    document.getElementById('pmsEditModal').style.display = 'flex';
}
</script>
