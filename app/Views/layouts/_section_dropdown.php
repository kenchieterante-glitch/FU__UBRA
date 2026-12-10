<script>
// Draws the designed popup for every grid-icon section menu (.toolbar-category), in place of the browser's
// own drop-down list. The <select> in the page stays as the list of choices, so each page still decides what
// is offered and which one is current. Without this script the plain drop-down keeps working.
(function () {
  var ICONS = {
    'overview': 'speedometer2',
    // Facilities
    'repair requests': 'tools', 'aircon care': 'snow', 'waste watch': 'trash3', 'building check': 'building-check',
    // Equipment
    'all equipment': 'collection', 'power tools': 'lightning-charge', 'supplies & materials': 'box-seam',
    'sports equipment': 'trophy', 'borrowing': 'arrow-left-right',
    // Vehicles
    'vehicle list': 'truck', 'gps tracker': 'geo-alt', 'trip tickets': 'ticket-perforated',
    // Safety & Security
    'fire safety': 'fire', 'building information': 'buildings', 'safety inspection': 'shield-check',
    'guard monitoring': 'person-badge', 'list of keys': 'key',
    // Report Center
    'all records': 'card-list', 'archived': 'archive', 'disposal': 'trash3', 'facility checklist': 'clipboard-check',
    'equipment log': 'journal-check', 'aircon inspection log': 'snow', 'vehicle checklist': 'car-front',
    'restroom checklist': 'droplet',
    // Personnel
    'all personnel': 'people', 'drivers': 'car-front', 'janitors': 'droplet', 'carpentries shop': 'hammer',
    'maintenance': 'wrench-adjustable', 'construction workers': 'cone-striped', 'security': 'shield-lock'
  };

  var open = null; // { menu, toggle, holder }

  function close(refocus) {
    if (!open) return;
    var was = open;
    open = null;
    was.menu.remove();
    was.holder.classList.remove('is-open');
    was.toggle.setAttribute('aria-expanded', 'false');
    if (refocus) was.toggle.focus();
  }

  function make(tag, className, text) {
    var el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== undefined) el.textContent = text;
    return el;
  }

  // Built each time it opens, so it always shows the page that is current right now.
  function build(select) {
    var heading = select.getAttribute('aria-label') || 'Section';
    var menu = make('div', 'sd-menu');
    menu.setAttribute('role', 'menu');
    menu.setAttribute('aria-label', heading);
    menu.appendChild(make('div', 'sd-title', heading));

    Array.prototype.forEach.call(select.options, function (option) {
      if (!option.value) return; // the "you are here" placeholder of a page that is not in the list
      var isSub = /^[\s ]*–/.test(option.text); // Maintenance trades are written "– Plumber"
      var label = option.text.replace(/^[\s ]*–?[\s ]*/, '').trim();
      var item = make('a', 'sd-item' + (isSub ? ' sd-sub' : ''));
      item.href = option.value;
      item.setAttribute('role', 'menuitem');
      item.tabIndex = -1;
      if (!isSub) {
        var icon = make('span', 'sd-icon');
        icon.appendChild(make('i', 'bi bi-' + (ICONS[label.toLowerCase()] || 'grid')));
        icon.setAttribute('aria-hidden', 'true');
        item.appendChild(icon);
      }
      item.appendChild(make('span', 'sd-label', label));
      if (option.selected) {
        item.classList.add('is-current');
        item.setAttribute('aria-current', 'page');
        var tick = make('i', 'bi bi-check2 sd-tick');
        tick.setAttribute('aria-hidden', 'true');
        item.appendChild(tick);
        item.addEventListener('click', function (e) { e.preventDefault(); close(true); }); // already on this page
      }
      menu.appendChild(item);
    });
    return menu;
  }

  // Under the button, left edges level; above it, or pushed inwards, when the window has no room.
  function place(menu, toggle) {
    var at = toggle.getBoundingClientRect(), gap = 8;
    var below = window.innerHeight - at.bottom - gap * 2, above = at.top - gap * 2;
    var up = menu.offsetHeight > below && above > below;
    menu.style.maxHeight = Math.max(160, up ? above : below) + 'px';
    var h = menu.offsetHeight, w = menu.offsetWidth;
    var left = Math.max(gap, Math.min(at.left, window.innerWidth - w - gap));
    menu.style.top = (up ? Math.max(gap, at.top - h - gap) : at.bottom + gap) + 'px';
    menu.style.left = left + 'px';
    menu.classList.toggle('sd-up', up);
  }

  function show(holder, select, toggle, focusItem) {
    close();
    var menu = build(select);
    document.body.appendChild(menu); // outside the toolbar, so no card can cut it off
    open = { menu: menu, toggle: toggle, holder: holder };
    holder.classList.add('is-open');
    toggle.setAttribute('aria-expanded', 'true');
    place(menu, toggle);
    var items = menu.querySelectorAll('.sd-item');
    var target = focusItem === 'last' ? items[items.length - 1] : (menu.querySelector('.is-current') || items[0]);
    if (focusItem && target) target.focus();
  }

  document.querySelectorAll('.toolbar-category').forEach(function (holder) {
    var select = holder.querySelector('select');
    if (!select) return;
    var toggle = make('button', 'sd-toggle');
    toggle.type = 'button';
    toggle.setAttribute('aria-haspopup', 'menu');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', select.getAttribute('aria-label') || 'Section');
    holder.removeAttribute('for');
    holder.classList.add('sd-ready');
    holder.appendChild(toggle);

    toggle.addEventListener('click', function (e) {
      if (open && open.toggle === toggle) { close(); return; }
      show(holder, select, toggle, e.detail === 0 ? 'current' : null); // detail 0 = opened with the keyboard
    });
    toggle.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
      e.preventDefault();
      e.stopPropagation(); // or the same key press would also move down the list that just opened
      show(holder, select, toggle, e.key === 'ArrowUp' ? 'last' : 'current');
    });
  });

  document.addEventListener('pointerdown', function (e) {
    if (open && !open.menu.contains(e.target) && e.target !== open.toggle) close();
  }, true);
  document.addEventListener('keydown', function (e) {
    if (!open) return;
    if (e.key === 'Escape') { e.preventDefault(); close(true); return; }
    if (e.key === 'Tab') { close(true); return; }
    var items = Array.prototype.slice.call(open.menu.querySelectorAll('.sd-item'));
    var i = items.indexOf(document.activeElement), next = null;
    if (e.key === 'ArrowDown') next = items[(i + 1) % items.length];
    else if (e.key === 'ArrowUp') next = items[i <= 0 ? items.length - 1 : i - 1];
    else if (e.key === 'Home') next = items[0];
    else if (e.key === 'End') next = items[items.length - 1];
    else if (e.key === ' ' && i >= 0) { e.preventDefault(); items[i].click(); return; }
    if (next) { e.preventDefault(); next.focus(); }
  });
  window.addEventListener('scroll', function (e) { if (open && e.target !== open.menu) close(); }, true);
  window.addEventListener('resize', function () { close(); });
})();
</script>
