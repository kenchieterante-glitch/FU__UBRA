<?php
// Icon dropdown in the toolbar of the Equipment Management pages (replaces the old sidebar submenu).
// Looks and behaves like the ones in Personnel Management and Facilities Monitoring.
$sections    = \App\Libraries\ToolsScope::menuFor((string) session()->get('role'));
$sectionPath = trim(uri_string(), '/');
$sectionNow  = 'Section: ' . ($sections[$sectionPath] ?? $title ?? '');
?>
<?php if (count($sections) > 1): /* an account with a single page has nothing to switch to */ ?>
<label class="toolbar-category" for="equipmentSection" title="<?= esc($sectionNow, 'attr') ?>">
  <i class="bi bi-grid" aria-hidden="true"></i>
  <select id="equipmentSection" aria-label="Section" onchange="if (this.value) window.location.href = this.value">
    <?php if (!isset($sections[$sectionPath])): ?>
      <option value="" selected><?= esc($title ?? 'Choose a section') ?></option>
    <?php endif; ?>
    <?php foreach ($sections as $path => $label): ?>
      <option value="<?= esc(base_url($path), 'attr') ?>" <?= $path === $sectionPath ? 'selected' : '' ?>><?= esc($label) ?></option>
    <?php endforeach; ?>
  </select>
</label>
<?php endif; ?>
