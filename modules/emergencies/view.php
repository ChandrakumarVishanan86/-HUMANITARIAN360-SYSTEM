<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require __DIR__ . '/../../includes/view_helpers.php';
require_perm('emergencies', 'view');
$id = (int) ($_GET['id'] ?? 0);
$e = load_row_or_404('emergencies', $id);
$reqs = fetch_one("SELECT COUNT(*) total, SUM(status IN ('open','in_progress')) open_n, SUM(status = 'fulfilled') done FROM emergency_requests WHERE emergency_id = ?", [$id]);
$team = (int) fetch_val('SELECT COUNT(*) FROM emergency_team WHERE emergency_id = ?', [$id]);
$aided = (int) fetch_val('SELECT COUNT(DISTINCT beneficiary_id) FROM assistance WHERE emergency_id = ?', [$id]);
page_start(['title' => $e['title'], 'active' => 'emergencies', 'subtitle' => $e['code'] . ' · ' . label($e['emergency_type']) . ' · ' . ($e['region_name'] ?: 'Unspecified region'),
    'crumbs' => [['Emergency Response', 'modules/emergencies/index.php'], [$e['title']]],
    'actions' => '<a class="btn btn-light" href="' . e(url('modules/reports/index.php?report=emergencies')) . '"><i class="bi bi-file-earmark-bar-graph"></i> Emergency report</a><a class="btn btn-light" href="' . e(url('modules/emergencies/index.php')) . '"><i class="bi bi-arrow-left"></i> Back</a>']);
?>
<div class="row g-3 mb-3 stagger">
  <?= stat_mini('People affected', e(number_format((int) $e['affected_people'])), 'red', 'people') ?>
  <?= stat_mini('Open requests', (string) (int) $reqs['open_n'] . ' / ' . (int) $reqs['total'], 'amber', 'inbox') ?>
  <?= stat_mini('Response team', (string) $team, 'blue', 'person-badge') ?>
  <?= stat_mini('Beneficiaries assisted', (string) $aided, 'green', 'heart-pulse') ?>
</div>
<div class="row g-3" data-tabs>
  <div class="col-lg-4"><div class="panel">
    <div class="d-flex gap-2 mb-3"><?= badge_html($e['priority']) ?><?= badge_html($e['status']) ?></div>
    <div class="mb-3"><div class="small text-muted mb-1">Response progress</div><?= progress_html((int) $e['progress']) ?></div>
    <?= kv(['Reported' => fmt_date($e['reported_on']), 'Region' => $e['region_name'], 'Affected area' => $e['affected_area'], 'Response lead' => $e['lead_name']]) ?>
    <hr><h3 class="h6">Description</h3><p class="text-muted mb-0"><?= nl2br(e($e['description'] ?: 'No description.')) ?></p>
  </div></div>
  <div class="col-lg-8">
    <div class="tabs-h"><button class="on" data-tab="t-req">Assistance requests</button><button data-tab="t-team">Response team</button><button data-tab="t-upd">Progress</button><button data-tab="t-vol">Volunteers</button><button data-tab="t-stock">Relief stock</button></div>
    <div class="tab-pane-h on" id="t-req"><?php render_crud('emergency_requests', ['parent' => ['field' => 'emergency_id', 'id' => $id], 'add_label' => 'Log request', 'compact' => true, 'per_page' => 8]); ?></div>
    <div class="tab-pane-h" id="t-team"><?php render_crud('emergency_team', ['parent' => ['field' => 'emergency_id', 'id' => $id], 'add_label' => 'Assign member', 'compact' => true, 'per_page' => 8, 'empty_title' => 'No team assigned']); ?></div>
    <div class="tab-pane-h" id="t-upd"><?php render_crud('emergency_updates', ['parent' => ['field' => 'emergency_id', 'id' => $id], 'add_label' => 'Post update', 'compact' => true, 'per_page' => 8]); ?></div>
    <div class="tab-pane-h" id="t-vol"><?php render_crud('volunteer_assignments', ['parent' => ['field' => 'emergency_id', 'id' => $id], 'add_label' => 'Assign volunteer', 'compact' => true, 'per_page' => 8]); ?></div>
    <div class="tab-pane-h" id="t-stock"><?php if (can('inventory')) { render_crud('stock_movements', ['parent' => ['field' => 'emergency_id', 'id' => $id], 'add_label' => 'Issue relief stock', 'prefill' => ['movement_type' => 'distribution'], 'compact' => true, 'per_page' => 8]); } else { echo '<div class="panel empty-state">Inventory access required.</div>'; } ?></div>
  </div>
</div>
<?php page_end(['js/crud.js']);
