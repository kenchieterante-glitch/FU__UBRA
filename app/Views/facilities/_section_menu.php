<?php
// "Section" dropdown in the toolbar of the Facilities Monitoring pages (replaces the old sidebar submenu).
// Looks and behaves like the one in Personnel Management.
$sectionRole = strtolower((string) session()->get('role'));
$sectionPath = trim(uri_string(), '/');
$sections    = ['facilities/status' => 'Overview'];
if ($sectionRole === 'facilities') {
    $sections['facilities/work-orders'] = 'Repair Requests'; // not offered to the administrator, as before
}
$sections += [
    'facilities/aircon'    => 'Aircon Care',
    'facilities/waste'     => 'Waste Watch',
    'facilities/buildings' => 'Building Check',
];
?>
<?php if ($sectionRole !== 'janitorial'): /* the janitorial account only has Waste Watch, so there is nothing to switch to */ ?>
<?php $sectionNow = 'Section: ' . ($sections[$sectionPath] ?? $title ?? ''); ?>
<label class="toolbar-category" for="facilitiesCategory" title="<?= esc($sectionNow, 'attr') ?>">
  <i class="bi bi-grid" aria-hidden="true"></i>
  <select id="facilitiesCategory" aria-label="Section" onchange="if (this.value) window.location.href = this.value">
    <?php if (!isset($sections[$sectionPath])): ?>
      <option value="" selected><?= esc($title ?? 'Choose a section') ?></option>
    <?php endif; ?>
    <?php foreach ($sections as $path => $label): ?>
      <option value="<?= esc(base_url($path), 'attr') ?>" <?= $path === $sectionPath ? 'selected' : '' ?>><?= esc($label) ?></option>
    <?php endforeach; ?>
  </select>
</label>
<?php endif; ?>
