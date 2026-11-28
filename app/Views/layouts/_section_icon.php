<?php
// The grid-icon dropdown that replaces a sidebar submenu. Expects $id, $sections (value => label),
// $current (the value of the page being shown) and $title (shown when the page is not in the list).
$now = 'Section: ' . ($sections[$current] ?? $title ?? '');
?>
<?php if (count($sections) > 1): /* an account with a single page has nothing to switch to */ ?>
<label class="toolbar-category" for="<?= esc($id, 'attr') ?>" title="<?= esc($now, 'attr') ?>">
  <i class="bi bi-grid" aria-hidden="true"></i>
  <select id="<?= esc($id, 'attr') ?>" aria-label="Section" onchange="if (this.value) window.location.href = this.value">
    <?php if (!isset($sections[$current])): ?>
      <option value="" selected><?= esc($title ?? 'Choose a section') ?></option>
    <?php endif; ?>
    <?php foreach ($sections as $path => $label): ?>
      <option value="<?= esc(base_url($path), 'attr') ?>" <?= $path === $current ? 'selected' : '' ?>><?= esc($label) ?></option>
    <?php endforeach; ?>
  </select>
</label>
<?php endif; ?>
