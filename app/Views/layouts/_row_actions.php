<script>
// Tidies every table's Actions column: when rows offer two or more buttons, they sit behind a "three dots" menu.
// The buttons themselves are only moved into the menu, so what they do (and any confirm question) is unchanged.
(function () {
  var open = null; // { menu, toggle }

  function close() {
    if (!open) return;
    open.menu.classList.remove('open');
    open.toggle.setAttribute('aria-expanded', 'false');
    open = null;
  }

  function controlsIn(cell) {
    return Array.prototype.filter.call(cell.querySelectorAll('button, a[href]'), function (el) {
      return !el.closest('.modal, .modal-box, .sj-modal-overlay, .ra-toggle') && !el.classList.contains('ra-toggle') && el.style.display !== 'none';
    });
  }
  // Cells with fields to fill in (a drop-down, a text box) are left as they are.
  function hasFields(cell) { return !!cell.querySelector('select, textarea, input:not([type=hidden]):not([type=submit])'); }

  function wrap(cell) {
    var controls = controlsIn(cell);
    if (!controls.length || hasFields(cell)) return;
    var host = cell.querySelector('.action-buttons') || cell;

    var holder = document.createElement('span');
    holder.className = 'ra-wrap';
    var toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'ra-toggle';
    toggle.title = 'Actions';
    toggle.setAttribute('aria-label', 'Actions');
    toggle.setAttribute('aria-haspopup', 'true');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.innerHTML = '<i class="bi bi-three-dots-vertical" aria-hidden="true"></i>';
    var menu = document.createElement('span');
    menu.className = 'ra-menu';

    Array.prototype.slice.call(host.children).forEach(function (child) {
      if (!child.matches('.modal, .sj-modal-overlay')) menu.appendChild(child);
    });
    // Icon-only buttons get their name beside the icon (drawn by CSS, so table search is not affected).
    controls.forEach(function (el) {
      if (!el.textContent.trim()) el.setAttribute('data-ra-label', el.getAttribute('title') || el.getAttribute('aria-label') || 'Open');
    });

    holder.appendChild(toggle);
    holder.appendChild(menu);
    host.appendChild(holder);

    // Clicks in here must not also open the row's detail popup.
    holder.addEventListener('click', function (e) {
      e.stopPropagation();
      if (e.target.closest('.ra-toggle')) {
        var wasOpen = open && open.menu === menu;
        close();
        if (wasOpen) return;
        menu.classList.add('open');
        toggle.setAttribute('aria-expanded', 'true');
        open = { menu: menu, toggle: toggle };
        var at = toggle.getBoundingClientRect(), w = menu.offsetWidth, h = menu.offsetHeight;
        var top = at.bottom + 4 + h > window.innerHeight ? Math.max(8, at.top - h - 4) : at.bottom + 4;
        menu.style.top = top + 'px';
        menu.style.left = Math.max(8, Math.min(at.right - w, window.innerWidth - w - 8)) + 'px';
      } else if (e.target.closest('button, a')) {
        setTimeout(close, 0); // after the button has done its work
      }
    });
  }

  function tidy(table) {
    if (table.closest('.cal-wrapper, .modal, .modal-box, .modal-overlay, .sj-modal-overlay')) return;
    var heads = table.querySelectorAll('thead th');
    Array.prototype.forEach.call(heads, function (th, i) {
      if (!/^actions?$/i.test(th.textContent.trim())) return;
      var cells = [];
      Array.prototype.forEach.call(table.tBodies, function (body) {
        Array.prototype.forEach.call(body.rows, function (row) { if (row.cells.length >= heads.length && row.cells[i]) cells.push(row.cells[i]); });
      });
      // One button per row is already tidy; decide once per table so all its rows look alike.
      var crowded = table.dataset.raColumn === String(i) || cells.some(function (c) { return !hasFields(c) && controlsIn(c).length > 1; });
      if (!crowded) return;
      table.dataset.raColumn = String(i);
      cells.forEach(function (c) { if (!c.querySelector('.ra-wrap')) wrap(c); });
    });
  }

  function all() { document.querySelectorAll('table').forEach(tidy); }
  all();
  var timer = null;
  new MutationObserver(function (muts) {
    var relevant = muts.some(function (m) {
      return !(m.target.closest && m.target.closest('.ra-wrap')) && Array.prototype.some.call(m.addedNodes, function (n) {
        return n.nodeType === 1 && !n.classList.contains('ra-wrap') && (n.matches('table, tr') || n.querySelector('table, tr') || m.target.closest('td'));
      });
    });
    if (relevant) { clearTimeout(timer); timer = setTimeout(all, 60); }
  }).observe(document.body, { childList: true, subtree: true });

  document.addEventListener('click', function (e) { if (open && !e.target.closest('.ra-wrap')) close(); }, true);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  window.addEventListener('scroll', close, true);
  window.addEventListener('resize', close);
})();
</script>
