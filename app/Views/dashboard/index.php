<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
  $kpis = $kpis ?? [];
  $activity = $activity ?? [];
  $pending_tools_json = $pending_tools_json ?? '[]';
  $pending_workorders_json = $pending_workorders_json ?? '[]';
  $active_borrowings_json = $active_borrowings_json ?? '[]';
  $vehicles_inuse_json = $vehicles_inuse_json ?? '[]';
  $maintenance_due_json = $maintenance_due_json ?? '[]';
  $waste_todo_json = $waste_todo_json ?? '[]';
  $buildings_not_covered_json = $buildings_not_covered_json ?? '[]';
  $floors_not_covered_json = $floors_not_covered_json ?? '[]';
  $dept_sections = $dept_sections ?? [];
  $trip_summary = $trip_summary ?? [];
  $figureLinks = static function (array $figures): void {
      foreach ($figures as $f) {
          echo '<a class="dash-figure" href="' . esc(site_url($f['url'])) . '"><strong data-sum="' . esc($f['key'], 'attr') . '">'
              . esc((string) $f['value']) . '</strong><span>' . esc($f['label']) . '</span></a>';
      }
  };
?>

<div class="groundworks-shell">
  <div class="groundworks-header">
    <h1>Unified Buildings Resources Administration</h1>
    <p class="subtle">Monitoring dashboard for the Head of the Department — status at a glance, no data entry.</p>
  </div>

  <section class="stat-cards" aria-label="Key performance indicators">
    <?php foreach ($kpis as $kpi): ?>
      <?php $tone = esc($kpi['tone'] ?? 'tone-maroon', 'attr'); ?>
      <?php if (!empty($kpi['expand'])): ?>
        <div class="stat-card stat-card-clickable" onclick="togglePendingPanel()" role="button" tabindex="0" data-label="<?= esc($kpi['label'], 'attr') ?>">
          <span class="stat-icon <?= $tone ?>"><i class="bi <?= esc($kpi['icon'] ?? 'bi-bar-chart-fill', 'attr') ?>"></i></span>
          <h3><?= esc($kpi['label']) ?></h3>
          <div class="value"><?= esc($kpi['value']) ?></div>
        </div>
      <?php else: ?>
        <div class="stat-card stat-card-clickable" onclick="toggleKpiBanner(this)" role="button" tabindex="0"
             data-label="<?= esc($kpi['label'], 'attr') ?>"
             data-meta="<?= esc($kpi['meta'] ?? '', 'attr') ?>"
             data-sub="<?= esc($kpi['sub'] ?? '', 'attr') ?>"
             data-url="<?= esc(site_url($kpi['url'] ?? '#')) ?>"
             data-list-key="<?= esc($kpi['listKey'] ?? '', 'attr') ?>">
          <span class="stat-icon <?= $tone ?>"><i class="bi <?= esc($kpi['icon'] ?? 'bi-bar-chart-fill', 'attr') ?>"></i></span>
          <h3><?= esc($kpi['label']) ?></h3>
          <div class="value"><?= esc($kpi['value']) ?></div>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </section>


  <!-- Pending Requests detail — shows both halves of the count (borrowed
       tools + open work orders) right here, since they live on two
       different pages and a single click can't route to both. -->
  <section class="panel-card pending-panel" id="pendingPanel" style="display:none" aria-label="Pending requests detail">
    <div class="panel-head">
      <h2>Open Items</h2>
      <p>Everything currently waiting on approval or resolution.</p>
    </div>
    <div class="pending-columns">
      <div class="pending-column">
        <h3><i class="bi bi-hand-index-thumb-fill"></i> Borrowed Tools</h3>
        <div id="pendingToolsList" class="pending-list"></div>
        <a class="overview-link" href="<?= esc(site_url('tools?filter=borrowed')) ?>">View in Equipment Management →</a>
      </div>
      <div class="pending-column">
        <h3><i class="bi bi-wrench-adjustable"></i> Open Work Orders</h3>
        <div id="pendingWorkOrdersList" class="pending-list"></div>
        <a class="overview-link" href="<?= esc(site_url('safety?filter=duework')) ?>">View in Safety and Security →</a>
      </div>
    </div>
  </section>

  <!-- Generic KPI detail banner — same click-to-reveal-then-route behavior
       as the Pending Requests card above, kept consistent across every
       stat card instead of some cards navigating away instantly. -->
  <section class="panel-card pending-panel" id="kpiBanner" style="display:none" aria-label="Status detail">
    <div class="panel-head">
      <h2 id="kpiBannerTitle"></h2>
      <p id="kpiBannerSub"></p>
    </div>
    <div class="pending-column">
      <p id="kpiBannerMeta"></p>
      <div id="kpiBannerList" class="pending-list"></div>
      <a id="kpiBannerLink" class="overview-link" href="#">View details →</a>
    </div>
  </section>

  <section class="dept-sections" aria-label="Departments">
    <?php foreach ($dept_sections as $d): ?>
      <div class="panel-card dept-card">
        <a class="dept-card-head" href="<?= esc(site_url($d['url'])) ?>"><i class="bi <?= esc($d['icon'], 'attr') ?>"></i> <?= esc($d['title']) ?></a>
        <div class="dash-figures"><?php $figureLinks($d['figures'] ?? []); ?></div>
      </div>
    <?php endforeach; ?>
  </section>

  <div class="dash-bottom">
    <section class="panel-card trips-panel" aria-label="Trip tickets">
      <div class="panel-head">
        <h2>Trip Tickets</h2>
        <a class="overview-link" href="<?= esc(site_url('travel')) ?>">View all →</a>
      </div>
      <div class="dash-figures"><?php $figureLinks($trip_summary); ?></div>
    </section>

    <section class="panel-card activity-panel" aria-label="Recent activity">
      <div class="panel-head">
        <h2>Recent Activity</h2>
        <p>Latest operational updates.</p>
      </div>
      <div class="activity-list" id="activityList">
        <?php foreach ($activity as $item): ?>
          <div class="activity-item">
            <div class="activity-time"><?= esc($item['time']) ?></div>
            <span class="activity-tag"><?= esc($item['tag']) ?></span>
            <div class="activity-text"><?= esc($item['text']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</div>

<script>
window.FU_SELF_REFRESH = true; // this page refreshes its own data (layout live-refresh skips it)

  let pendingTools = <?= $pending_tools_json ?>;
  let pendingWorkOrders = <?= $pending_workorders_json ?>;

  // Real itemized data behind each non-Pending KPI banner, keyed to match
  // each card's data-list-key attribute (see Dashboard::index()).
  const kpiDetailLists = {
    activeBorrowingsList: <?= $active_borrowings_json ?>,
    vehiclesInUseList: <?= $vehicles_inuse_json ?>,
    maintenanceDueList: <?= $maintenance_due_json ?>,
    wasteTodoList: <?= $waste_todo_json ?>,
    buildingsNotCoveredList: <?= $buildings_not_covered_json ?>,
    floorsNotCoveredList: <?= $floors_not_covered_json ?>,
  };
  let dashboardActivity = <?= $activity_json ?? '[]' ?>;
  let dashboardFigures = <?= $figures_json ?? '{}' ?>;

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = String(s ?? '');
    return d.innerHTML;
  }

  function togglePendingPanel() {
    const panel = document.getElementById('pendingPanel');
    const opening = panel.style.display === 'none';
    document.getElementById('kpiBanner').style.display = 'none';
    panel.style.display = opening ? 'block' : 'none';
    if (opening) {
      renderPendingLists();
    }
  }

  // Every non-expanding KPI card opens this same banner instead of
  // navigating away immediately — consistent with the Pending Requests
  // card's expand-then-route behavior. Clicking the same card again closes it.
  function toggleKpiBanner(card) {
    const panel = document.getElementById('kpiBanner');
    const alreadyOpenForThisCard = panel.style.display !== 'none' && panel.dataset.forLabel === card.dataset.label;

    document.getElementById('pendingPanel').style.display = 'none';

    if (alreadyOpenForThisCard) {
      panel.style.display = 'none';
      panel.dataset.forLabel = '';
      return;
    }

    document.getElementById('kpiBannerTitle').textContent = card.dataset.label;
    document.getElementById('kpiBannerSub').textContent = card.dataset.sub || '';
    document.getElementById('kpiBannerMeta').textContent = card.dataset.meta || '';

    const items = kpiDetailLists[card.dataset.listKey] || [];
    document.getElementById('kpiBannerList').innerHTML = items.length
      ? items.map(item => `
        <div class="pending-item">
          <strong>${esc(item.title)}</strong>
          <span>${esc(item.subtitle)}</span>
        </div>`).join('')
      : `<div class="no-data">Nothing here right now.</div>`;

    const link = document.getElementById('kpiBannerLink');
    link.href = card.dataset.url;
    link.textContent = 'View in ' + card.dataset.label + ' →';

    panel.dataset.forLabel = card.dataset.label;
    panel.style.display = 'block';
  }

  function renderPendingLists() {
    document.getElementById('pendingToolsList').innerHTML = pendingTools.length
      ? pendingTools.map(t => `
        <div class="pending-item">
          <strong>${esc(t.name)}</strong>
          <span>${esc(t.borrower)} · due ${esc(t.due || '—')}</span>
        </div>`).join('')
      : '<div class="no-data">No tools currently borrowed.</div>';

    document.getElementById('pendingWorkOrdersList').innerHTML = pendingWorkOrders.length
      ? pendingWorkOrders.map(w => `
        <div class="pending-item">
          <strong>${esc(w.id)} — ${esc(w.issue)}</strong>
          <span>${esc(w.loc)} · ${esc(w.priority)} priority</span>
        </div>`).join('')
      : '<div class="no-data">No open work orders.</div>';
  }

  document.querySelectorAll('.stat-card[role="button"]').forEach(card => {
    card.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        card.click();
      }
    });
  });

  function renderActivity() {
    const list = document.getElementById('activityList');
    if (!list) return;
    list.innerHTML = dashboardActivity.map(item => `
      <div class="activity-item">
        <div class="activity-time">${esc(item.time)}</div>
        <span class="activity-tag">${esc(item.tag)}</span>
        <div class="activity-text">${esc(item.text)}</div>
      </div>`).join('');
    fitActivity();
  }

  // Shows only the entries that fit completely in the Recent Activity tile.
  function fitActivity() {
    const list = document.getElementById('activityList');
    if (!list) return;
    const items = Array.from(list.querySelectorAll('.activity-item'));
    items.forEach(item => { item.style.display = ''; });
    if (window.matchMedia('(max-width: 1099px)').matches) { // stacked layout: a short fixed list
      items.slice(6).forEach(item => { item.style.display = 'none'; });
      return;
    }
    const bottom = list.getBoundingClientRect().bottom;
    items.filter((item, i) => i > 0 && item.getBoundingClientRect().bottom > bottom + 1)
      .forEach(item => { item.style.display = 'none'; });
  }
  fitActivity();
  window.addEventListener('resize', fitActivity);

  function renderFigures() {
    document.querySelectorAll('[data-sum]').forEach(el => {
      if (dashboardFigures[el.dataset.sum] !== undefined) el.textContent = dashboardFigures[el.dataset.sum];
    });
  }

  // Polls the same data Dashboard::index() renders with, as plain JSON
  // (Dashboard::refreshData()), and updates every card/panel in place —
  // no full page reload needed to see a borrow, trip, or cleaning task
  // someone else just changed.
  async function refreshDashboard() {
    try {
      const res = await fetch('<?= base_url('dashboard/refresh') ?>', { headers: csrfHeaders() });
      if (!res.ok) return;
      const data = await res.json();

      // KPI cards — update the value and (for the ones with a detail
      // banner) the data attributes the banner reads from, matched by
      // label since that's stable across a refresh.
      (data.kpis || []).forEach(kpi => {
        const card = document.querySelector(`.stat-card[data-label="${CSS.escape(kpi.label)}"]`);
        if (!card) return;
        const valueEl = card.querySelector('.value');
        if (valueEl) valueEl.textContent = kpi.value;
        if (kpi.meta !== undefined) card.dataset.meta = kpi.meta;
        if (kpi.sub !== undefined) card.dataset.sub = kpi.sub;
      });

      pendingTools = data.pending_tools_json ? JSON.parse(data.pending_tools_json) : pendingTools;
      pendingWorkOrders = data.pending_workorders_json ? JSON.parse(data.pending_workorders_json) : pendingWorkOrders;
      Object.assign(kpiDetailLists, {
        activeBorrowingsList: data.active_borrowings_json ? JSON.parse(data.active_borrowings_json) : kpiDetailLists.activeBorrowingsList,
        vehiclesInUseList: data.vehicles_inuse_json ? JSON.parse(data.vehicles_inuse_json) : kpiDetailLists.vehiclesInUseList,
        maintenanceDueList: data.maintenance_due_json ? JSON.parse(data.maintenance_due_json) : kpiDetailLists.maintenanceDueList,
        wasteTodoList: data.waste_todo_json ? JSON.parse(data.waste_todo_json) : kpiDetailLists.wasteTodoList,
        buildingsNotCoveredList: data.buildings_not_covered_json ? JSON.parse(data.buildings_not_covered_json) : kpiDetailLists.buildingsNotCoveredList,
        floorsNotCoveredList: data.floors_not_covered_json ? JSON.parse(data.floors_not_covered_json) : kpiDetailLists.floorsNotCoveredList,
      });
      dashboardActivity = data.activity_json ? JSON.parse(data.activity_json) : dashboardActivity;
      dashboardFigures = data.figures_json ? JSON.parse(data.figures_json) : dashboardFigures;

      renderActivity();
      renderFigures();

      // Only re-render an open detail panel — leave closed ones alone so
      // nothing pops open on its own mid-refresh.
      const pendingPanel = document.getElementById('pendingPanel');
      if (pendingPanel && pendingPanel.style.display !== 'none') renderPendingLists();

      const kpiBanner = document.getElementById('kpiBanner');
      if (kpiBanner && kpiBanner.style.display !== 'none' && kpiBanner.dataset.forLabel) {
        const openCard = document.querySelector(`.stat-card[data-label="${CSS.escape(kpiBanner.dataset.forLabel)}"]`);
        if (openCard) toggleKpiBannerRefreshOnly(openCard);
      }
    } catch (e) {
      // Silent — a missed refresh just tries again next interval.
    }
  }

  // Re-fills an already-open banner with fresh data without touching its
  // open/closed state (toggleKpiBanner() itself would close it if called
  // on the same card twice).
  function toggleKpiBannerRefreshOnly(card) {
    document.getElementById('kpiBannerSub').textContent = card.dataset.sub || '';
    document.getElementById('kpiBannerMeta').textContent = card.dataset.meta || '';
    const items = kpiDetailLists[card.dataset.listKey] || [];
    document.getElementById('kpiBannerList').innerHTML = items.length
      ? items.map(item => `
        <div class="pending-item">
          <strong>${esc(item.title)}</strong>
          <span>${esc(item.subtitle)}</span>
        </div>`).join('')
      : `<div class="no-data">Nothing here right now.</div>`;
  }

  setInterval(refreshDashboard, 20000);
</script>

<?= $this->endSection() ?>