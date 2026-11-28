// Summary cards that follow the page's search box and filters.
//
// Every card counts the rows that match the search and filters. Clicking a card
// narrows the list to that card's rows without changing the other numbers.
//
// fuStatCards({
//   rows:     rows of the list,
//   inScope:  row => true when it matches the search box and filters,
//   tests:    { cardKey: row => bool, or null for "everything" },  // cards are [data-card="cardKey"]
//   selected: key of the clicked card, or '',
//   show:     (row, visible) => {}
// })
window.fuStatCards = function ({ rows, inScope, tests, selected, show }) {
  const all = Array.from(rows);
  const scoped = new Set(all.filter(inScope));
  Object.entries(tests).forEach(([key, test]) => {
    document.querySelectorAll('[data-card="' + key + '"]').forEach(card => {
      const value = card.querySelector('.value');
      if (value) value.textContent = test ? Array.from(scoped).filter(test).length : scoped.size;
      card.classList.toggle('is-active', key === selected);
    });
  });
  const picked = selected ? tests[selected] : null;
  all.forEach(row => show(row, scoped.has(row) && (!picked || picked(row))));
};

// Clicking a card picks it; clicking it again, or the total card, shows everything.
window.fuPickCard = function (current, key, totalKey) {
  return key === totalKey || key === current ? '' : key;
};

// Cards whose lists are calculated on the server (department pages).
//
// data:    { cardKey: { columns: [...], rows: [[text, ...], ...] } }
// filters: { q: 'search text', fields: [{ value, column: /heading/i }] }
//          A field only applies to cards whose list has a matching column.
// format:  optional { cardKey: (match) => text } for cards like "3 / 8"; match(key) = that list's matching rows.
// With nothing filtered, every card shows the number the page was loaded with.
window.fuLinkedCards = function (data, filters, format = {}) {
  const q = (filters.q || '').trim().toLowerCase();
  const fields = (filters.fields || []).filter(f => f.value);
  const match = key => {
    const list = data[key];
    if (!list) return [];
    return list.rows.filter(row => (!q || row.join(' ').toLowerCase().includes(q)) && fields.every(f => {
      const at = list.columns.map((c, i) => (f.column.test(c) ? i : -1)).filter(i => i >= 0);
      return !at.length || at.some(i => String(row[i]).toLowerCase() === f.value.toLowerCase());
    }));
  };
  Object.keys(data).forEach(key => {
    document.querySelectorAll('[data-card="' + key + '"] .value').forEach(el => {
      if (el.dataset.original === undefined) el.dataset.original = el.textContent;
      el.textContent = !q && !fields.length ? el.dataset.original : (format[key] ? format[key](match) : match(key).length);
    });
  });
};

// Cards that follow the search / filter toolbar table-tools.js adds above each tab's table.
window.fuFollowTableTools = function (data) {
  document.addEventListener('tt-filter', e => {
    const f = e.detail;
    if (f.panel.id === 'statInline' || f.panel.classList.contains('status-table')) return; // a card's own opened list
    const exact = name => new RegExp('^' + String(name).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$', 'i');
    fuLinkedCards(data, { q: f.q, fields: [
      { value: f.status, column: exact(f.statusHead) },
      { value: f.building, column: /^building$/i },
      { value: f.floor, column: /^floor$/i },
    ] });
  });
};

// Overview pages: keeps the section icon left of the open list's search box (the toolbar table-tools.js adds).
// While no open list has a search box, the icon waits in its own box (the holder element).
window.fuPlaceSectionIcon = function (holderId) {
  const holder = document.getElementById(holderId);
  if (!holder) return;
  const icon = holder.fuIcon = holder.fuIcon || holder.querySelector('.toolbar-category');
  if (!icon) { holder.style.display = 'none'; return; }
  const open = Array.from(document.querySelectorAll('.status-table')).find(t => t.style.display !== 'none');
  const search = open && open.querySelector('.tt-toolbar .toolbar-search');
  if (search) {
    let left = search.closest('.fe-toolbar-left');
    if (!left) {
      left = document.createElement('div');
      left.className = 'fe-toolbar-left';
      search.parentNode.insertBefore(left, search);
      left.appendChild(search);
    }
    left.prepend(icon);
  } else {
    holder.querySelector('.toolbar-left').appendChild(icon);
  }
  holder.style.display = search ? 'none' : '';
};

// Pages whose search bar is built later or can be hidden (tabs, card lists, map view): keeps the section
// icon left of the first visible element matching `targets`; otherwise it waits in the holder box.
window.fuFollowSectionIcon = function (holderId, targets) {
  const holder = document.getElementById(holderId);
  if (!holder) return;
  const icon = holder.querySelector('.toolbar-category');
  if (!icon) { holder.style.display = 'none'; return; }
  const place = () => {
    const target = Array.from(document.querySelectorAll(targets)).find(el => el.offsetParent !== null);
    if (target) {
      let left = target.closest('.fe-toolbar-left');
      if (!left) {
        left = document.createElement('div');
        left.className = 'fe-toolbar-left';
        target.parentNode.insertBefore(left, target);
        left.appendChild(target);
      }
      if (left.firstElementChild !== icon) left.prepend(icon); // don't move it while its list is open
    } else if (!holder.contains(icon)) {
      holder.querySelector('.toolbar-left').appendChild(icon);
    }
    holder.style.display = target ? 'none' : '';
  };
  place();
  document.addEventListener('click', () => setTimeout(place, 0));
};
