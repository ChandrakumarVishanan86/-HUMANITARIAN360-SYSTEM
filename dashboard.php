<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$u = require_login();
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
page_start([
    'title' => 'Dashboard', 'active' => 'dashboard', 'no_header' => true,
]);
$quick = [];
foreach ([['beneficiaries', 'create', 'Add beneficiary', 'person-plus', 'modules/beneficiaries/index.php?new=1'], ['donations', 'create', 'Record donation', 'cash-coin', 'modules/donations/index.php?new=1'],
    ['emergencies', 'create', 'Report emergency', 'exclamation-triangle', 'modules/emergencies/index.php?new=1'], ['inventory', 'create', 'Stock movement', 'box-seam', 'modules/inventory/movements.php?new=1']] as [$m, $a, $l, $i, $href]) {
    if (can($m, $a)) { $quick[] = '<a class="btn btn-light btn-sm" href="' . e(url($href)) . '"><i class="bi bi-' . $i . '"></i> ' . e($l) . '</a>'; }
}
?>
<section class="hero-banner">
  <canvas id="hero-canvas" aria-hidden="true"></canvas>
  <div class="hb-in">
    <div>
      <div class="hb-date"><span class="live"></span><i class="bi bi-calendar-event"></i><?= e(date('l, j F Y')) ?> · <span data-clock></span></div>
      <h1><?= e($greet) ?>, <?= e(explode(' ', (string) $u['name'])[0]) ?> <span class="wave">👋</span></h1>
      <p>Here's what's happening at <?= e(org_name()) ?>.</p>
      <div class="hb-pills" id="hb-pills"></div>
    </div>
    <div class="hb-actions"><?= implode('', array_map(fn($q) => str_replace('btn btn-light btn-sm', 'btn btn-sm', $q), $quick)) ?></div>
  </div>
</section>

<div class="panel mb-3 py-2 d-flex flex-wrap align-items-center gap-2" id="dash-range">
  <i class="bi bi-calendar3 text-muted"></i><strong class="small me-1">Date range</strong>
  <div class="btn-group btn-group-sm" role="group" aria-label="Quick ranges">
    <button class="btn btn-light" data-range="30">30 days</button><button class="btn btn-light" data-range="90">90 days</button>
    <button class="btn btn-light active" data-range="365">12 months</button><button class="btn btn-light" data-range="all">All time</button>
  </div>
  <input type="date" class="form-control form-control-sm w-auto" id="dash-from" aria-label="From date"><span class="text-muted small">to</span>
  <input type="date" class="form-control form-control-sm w-auto" id="dash-to" aria-label="To date">
  <button class="btn btn-primary btn-sm" id="dash-apply">Apply</button>
</div>

<div class="row g-3 mb-3 stagger" id="stat-row"><?php for ($i = 0; $i < 6; $i++): ?><div class="col-6 col-lg-4 col-xl-2"><div class="skel skel-card"></div></div><?php endfor; ?></div>

<div class="row g-3 mb-3" id="chart-row-1">
  <div class="col-xl-8" data-need="donations"><div class="panel"><div class="panel-head"><h3>Donations over time</h3><span class="text-muted small" id="don-sub"></span></div><div class="chart-box"><canvas id="ch-donations"></canvas></div></div></div>
  <div class="col-xl-4" data-need="donations"><div class="panel"><div class="panel-head"><h3>Donations by category</h3></div><div class="chart-box"><canvas id="ch-donation-cat"></canvas></div></div></div>
</div>
<div class="row g-3 mb-3" id="chart-row-2">
  <div class="col-lg-6 col-xl-4" data-need="beneficiaries"><div class="panel"><div class="panel-head"><h3>New beneficiaries</h3></div><div class="chart-box sm"><canvas id="ch-ben"></canvas></div></div></div>
  <div class="col-lg-6 col-xl-4" data-need="beneficiaries"><div class="panel"><div class="panel-head"><h3>Beneficiaries by region</h3></div><div class="chart-box sm"><canvas id="ch-region"></canvas></div></div></div>
  <div class="col-lg-6 col-xl-4" data-need="projects"><div class="panel"><div class="panel-head"><h3>Projects by status</h3></div><div class="chart-box sm"><canvas id="ch-proj"></canvas></div></div></div>
  <div class="col-lg-6 col-xl-4" data-need="projects"><div class="panel"><div class="panel-head"><h3>Budget vs spent</h3></div><div class="chart-box sm"><canvas id="ch-budget"></canvas></div></div></div>
  <div class="col-lg-6 col-xl-4" data-need="volunteers"><div class="panel"><div class="panel-head"><h3>Volunteer hours</h3></div><div class="chart-box sm"><canvas id="ch-vol"></canvas></div></div></div>
  <div class="col-lg-6 col-xl-4" data-need="inventory"><div class="panel"><div class="panel-head"><h3>Stock by category</h3></div><div class="chart-box sm"><canvas id="ch-inv"></canvas></div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6 col-xl-4" id="box-emerg"><div class="panel"><div class="panel-head"><h3>Active emergencies</h3><a class="small" href="<?= e(url('modules/emergencies/index.php')) ?>">View all</a></div><div class="list-plain" data-list="emergencies"><div class="skel mb-2"></div><div class="skel"></div></div></div></div>
  <div class="col-lg-6 col-xl-4" id="box-camp"><div class="panel"><div class="panel-head"><h3>Ongoing campaigns</h3><a class="small" href="<?= e(url('modules/campaigns/index.php')) ?>">View all</a></div><div class="list-plain" data-list="campaigns"><div class="skel mb-2"></div><div class="skel"></div></div></div></div>
  <div class="col-lg-6 col-xl-4" id="box-events"><div class="panel"><div class="panel-head"><h3>Upcoming events</h3><a class="small" href="<?= e(url('modules/events/index.php')) ?>">View all</a></div><div class="list-plain" data-list="events"><div class="skel mb-2"></div><div class="skel"></div></div></div></div>
  <div class="col-lg-6 col-xl-6" id="box-low"><div class="panel"><div class="panel-head"><h3>Low-stock alerts</h3><a class="small" href="<?= e(url('modules/inventory/index.php?low=1')) ?>">Inventory</a></div><div class="list-plain" data-list="low_stock"><div class="skel mb-2"></div><div class="skel"></div></div></div></div>
  <div class="col-lg-6 col-xl-6"><div class="panel"><div class="panel-head"><h3>Recent activity</h3><?php if (can('audit')): ?><a class="small" href="<?= e(url('admin/audit.php')) ?>">Audit log</a><?php endif; ?></div><div class="list-plain" data-list="activity"><div class="skel mb-2"></div><div class="skel"></div></div></div></div>
</div>
<?php page_end(['vendor/chart.umd.min.js', 'js/dashboard.js']);
