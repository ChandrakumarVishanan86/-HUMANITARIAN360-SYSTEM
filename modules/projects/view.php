<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require __DIR__ . '/../../includes/view_helpers.php';
require_perm('projects', 'view');
$id = (int) ($_GET['id'] ?? 0);
$p = load_row_or_404('projects', $id);
$raised = (float) fetch_val("SELECT COALESCE(SUM(d.amount),0) FROM donations d JOIN campaigns c ON c.id = d.campaign_id WHERE c.project_id = ? AND d.status = 'received'", [$id]);
$vols = (int) fetch_val("SELECT COUNT(DISTINCT volunteer_id) FROM volunteer_assignments WHERE project_id = ? AND status IN ('assigned','active')", [$id]);
$bens = (int) fetch_val('SELECT COUNT(DISTINCT beneficiary_id) FROM assistance WHERE project_id = ?', [$id]);
$pct = $p['budget'] > 0 ? round($p['spent'] / $p['budget'] * 100) : 0;
page_start(['title' => $p['name'], 'active' => 'projects', 'subtitle' => $p['code'] . ' · ' . ($p['region_name'] ?: 'No location'),
    'crumbs' => [['Projects', 'modules/projects/index.php'], [$p['name']]],
    'actions' => '<a class="btn btn-light" href="' . e(url('modules/reports/index.php?report=projects')) . '"><i class="bi bi-file-earmark-bar-graph"></i> Project report</a><a class="btn btn-light" href="' . e(url('modules/projects/index.php')) . '"><i class="bi bi-arrow-left"></i> Back</a>']);
?>
<div class="row g-3 mb-3 stagger">
  <?= stat_mini('Budget', e(money($p['budget'])), 'blue', 'wallet2') ?>
  <?= stat_mini('Spent (' . $pct . '%)', e(money($p['spent'])), $pct > 100 ? 'red' : 'amber', 'receipt') ?>
  <?= stat_mini('Beneficiaries served', (string) $bens, 'teal', 'people') ?>
  <?= stat_mini('Linked campaign funds', e(money($raised)), 'green', 'cash-coin') ?>
</div>
<div class="row g-3 mb-3" data-tabs>
  <div class="col-lg-4"><div class="panel">
    <div class="d-flex justify-content-between mb-2"><h2 class="h6 m-0">Overview</h2><?= badge_html($p['status']) ?></div>
    <div class="mb-3"><div class="small text-muted mb-1">Progress</div><?= progress_html((int) $p['progress']) ?></div>
    <?= kv(['Manager' => $p['manager_name'], 'Location' => $p['region_name'], 'Start' => fmt_date($p['start_date']), 'End' => fmt_date($p['end_date']), 'Volunteers' => (string) $vols]) ?>
    <hr><h3 class="h6">Description</h3><p class="text-muted"><?= nl2br(e($p['description'] ?: 'No description provided.')) ?></p>
    <h3 class="h6">Objectives</h3><p class="text-muted mb-0"><?= nl2br(e($p['objectives'] ?: 'No objectives recorded.')) ?></p>
  </div></div>
  <div class="col-lg-8">
    <div class="tabs-h"><button class="on" data-tab="t-prog">Progress updates</button><button data-tab="t-vol">Volunteers</button><button data-tab="t-ben">Beneficiary assistance</button><button data-tab="t-stock">Stock allocated</button></div>
    <div class="tab-pane-h on" id="t-prog"><?php render_crud('project_updates', ['parent' => ['field' => 'project_id', 'id' => $id], 'add_label' => 'Post update', 'empty_title' => 'No updates yet', 'empty_text' => 'Post a progress update to keep stakeholders informed.', 'compact' => true, 'per_page' => 8]); ?></div>
    <div class="tab-pane-h" id="t-vol"><?php render_crud('volunteer_assignments', ['parent' => ['field' => 'project_id', 'id' => $id], 'add_label' => 'Assign volunteer', 'prefill' => ['status' => 'assigned'], 'compact' => true, 'per_page' => 8]); ?></div>
    <div class="tab-pane-h" id="t-ben"><?php render_crud('assistance', ['parent' => ['field' => 'project_id', 'id' => $id], 'add_label' => 'Record assistance', 'compact' => true, 'per_page' => 8]); ?></div>
    <div class="tab-pane-h" id="t-stock"><?php if (can('inventory')) { render_crud('stock_movements', ['parent' => ['field' => 'project_id', 'id' => $id], 'add_label' => 'Allocate stock', 'prefill' => ['movement_type' => 'allocation'], 'compact' => true, 'per_page' => 8]); } else { echo '<div class="panel empty-state">Inventory access required.</div>'; } ?></div>
  </div>
</div>
<?php page_end(['js/crud.js']);
