<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/layout.php';
require __DIR__ . '/../../includes/crud.php';
require __DIR__ . '/../../includes/view_helpers.php';
require_perm('inventory', 'view');
$id = (int) ($_GET['id'] ?? 0);
$i = load_row_or_404('inventory_items', $id);
$levels = fetch_all('SELECT w.name, w.location, s.quantity FROM stock_levels s JOIN warehouses w ON w.id = s.warehouse_id WHERE s.item_id = ? ORDER BY s.quantity DESC', [$id]);
$low = (int) $i['is_low'] === 1;
page_start(['title' => $i['name'], 'active' => 'inventory', 'subtitle' => $i['sku'] . ' · ' . label($i['category']),
    'crumbs' => [['Inventory', 'modules/inventory/index.php'], [$i['name']]],
    'actions' => '<a class="btn btn-light" href="' . e(url('modules/inventory/index.php')) . '"><i class="bi bi-arrow-left"></i> Back</a>']);
?>
<div class="row g-3 mb-3 stagger">
  <?= stat_mini('On hand', e(number_format((int) $i['on_hand'])) . ' <small class="text-muted">' . e($i['unit']) . '</small>', $low ? 'red' : 'teal', 'boxes') ?>
  <?= stat_mini('Reorder level', e(number_format((int) $i['reorder_level'])), 'amber', 'bell') ?>
  <?= stat_mini('Unit cost', e(money($i['unit_cost'])), 'blue', 'tag') ?>
  <?= stat_mini('Stock value', e(money($i['on_hand'] * $i['unit_cost'])), 'green', 'cash-stack') ?>
</div>
<?php if ($low): ?><div class="alert alert-warning d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle-fill"></i> Stock is at or below the reorder level. Consider restocking.</div><?php endif; ?>
<div class="row g-3 mb-3"><div class="col-lg-4"><div class="panel"><h2 class="h6">Stock by warehouse</h2>
  <?php if (!$levels): ?><p class="text-muted mb-0">No stock recorded yet.</p><?php endif; ?>
  <?php foreach ($levels as $l): ?><div class="list-row"><div class="ico tone-blue"><i class="bi bi-building"></i></div><div class="flex-grow-1"><div class="t"><?= e($l['name']) ?></div><div class="s"><?= e($l['location']) ?></div></div><strong><?= number_format((int) $l['quantity']) ?></strong></div><?php endforeach; ?>
  <?php if ($i['description']): ?><hr><p class="text-muted small mb-0"><?= e($i['description']) ?></p><?php endif; ?></div></div>
  <div class="col-lg-8"><h2 class="h6 mb-2">Movement ledger</h2><?php render_crud('stock_movements', ['parent' => ['field' => 'item_id', 'id' => $id], 'add_label' => 'Record movement', 'prefill' => ['item_id' => (string) $id], 'compact' => true, 'per_page' => 10]); ?></div></div>
<?php page_end(['js/crud.js']);
