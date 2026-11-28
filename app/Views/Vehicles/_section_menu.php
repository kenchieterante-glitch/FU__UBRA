<?php
// Icon dropdown in the toolbar of the Vehicle Management pages (replaces the old sidebar submenu).
// Looks and behaves like the ones in Personnel, Facilities and Equipment Management.
$sections = [
    'vehicles/dashboard' => 'Overview',
    'vehicles'           => 'Vehicle List',
    'gps'                => 'GPS Tracker',
    'travel'             => 'Trip Tickets',
];
$sectionPath = trim(uri_string(), '/');
$sectionNow  = 'Section: ' . ($sections[$sectionPath] ?? $title ?? '');
?>
<?php if (strtolower((string) session()->get('role')) !== 'assets'): /* Assets has its own sidebar menu for these pages */ ?>
<label class="toolbar-category" for="vehicleSection" title="<?= esc($sectionNow, 'attr') ?>">
  <i class="bi bi-grid" aria-hidden="true"></i>
  <select id="vehicleSection" aria-label="Section" onchange="if (this.value) window.location.href = this.value">
    <?php if (!isset($sections[$sectionPath])): ?>
      <option value="" selected><?= esc($title ?? 'Choose a section') ?></option>
    <?php endif; ?>
    <?php foreach ($sections as $path => $label): ?>
      <option value="<?= esc(base_url($path), 'attr') ?>" <?= $path === $sectionPath ? 'selected' : '' ?>><?= esc($label) ?></option>
    <?php endforeach; ?>
  </select>
</label>
<?php endif; ?>
